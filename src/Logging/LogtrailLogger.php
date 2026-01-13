<?php

namespace Xetreon\LaravelLog\Logging;

use Illuminate\Http\Request;
use Psr\Log\AbstractLogger;
use Throwable;
use Xetreon\LaravelLog\Core\CoreHandler;
use Xetreon\LaravelLog\Formatter\LogtrailFormatter;
use Xetreon\LaravelLog\Reporting\LogtrailClient;

class LogtrailLogger extends AbstractLogger
{
    protected LogtrailClient $client;
    protected LogtrailFormatter $formatter;

    public function __construct()
    {
        try {
            $this->client = new LogtrailClient();
            $this->formatter = new LogtrailFormatter();
        } catch (Throwable $e) {
            (new CoreHandler())->logFailure($e);
        }
    }

    public function log($level, $message, array $context = []): void
    {
        $requestData = [];
        $requestHeader = [];
        $requestBody = [];

        try {
            if (app()->bound(Request::class)) {
                $request = app(Request::class);
                $route = $request->route();

                if ($route) {
                    $requestData = [
                        'method' => $request->getMethod(),
                        'action' => method_exists($route, 'getActionName') ? $route->getActionName() : null,
                        'url'    => method_exists($route, 'uri') ? $route->uri() : null,
                        'agent'  => $request->header('User-Agent'),
                        'ip'     => $request->ip(),
                    ];
                }

                $requestHeader = $request->headers->all();
                $requestBody   = $request->all();
            }
        } catch (Throwable $e) {
            (new CoreHandler())->logFailure($e);
        }

        $version = null;

        try {
            if (is_dir(base_path('.git'))) {
                $version = trim(shell_exec('git rev-parse --short HEAD 2>/dev/null'));
                if ($version === '') {
                    $version = null;
                }
            }
        } catch (Throwable $e) {
            (new CoreHandler())->logFailure($e);
        }

        try {
            $payload = $this->formatter->format(
                $level,
                $message,
                $context,
                $requestHeader,
                $requestBody
            );

            $payload['request'] = $requestData;
            $payload['version'] = $version;

            $this->client->send($payload);
        } catch (Throwable $e) {
            (new CoreHandler())->logFailure($e);
        }
    }
}
