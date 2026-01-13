<?php

namespace Xetreon\LaravelLog\Reporting;

use GuzzleHttp\Client;
use RuntimeException;
use Throwable;
use Xetreon\LaravelLog\Core\CoreHandler;

class LogtrailClient
{
    private array $config;
    private Client $http;

    public function __construct()
    {
        $cfg = config('logtrail', []);
        $this->config = is_array($cfg) ? $cfg : [];

        $timeout = $this->config['timeout'] ?? 2;

        $this->http = new Client([
            'timeout' => $timeout,
            'connect_timeout' => $timeout,
            'http_errors' => false,
        ]);
    }

    public function enabled(): bool
    {
        try {
            return ($this->config['enabled'] ?? true) === true;
        } catch (Throwable $e) {
            (new CoreHandler())->logFailure($e);
            return false;
        }
    }

    public function send(array $payload): void
    {
        try {
            if (!$this->enabled()) {
                return;
            }

            $endpoint = $this->config['endpoint'] ?? config('logtrail.endpoint');
            if (!is_string($endpoint) || $endpoint === '') {
                $endpoint = 'https://api.logtrail.site/api/v1/log/ingest';
            }

            $apiKey = $this->config['api_key'] ?? config('logtrail.api_key');
            if (!is_string($apiKey) || $apiKey === '') {
                return;
            }

            $apiSecret = $this->config['api_secret'] ?? config('logtrail.api_secret');
            if (!is_string($apiSecret)) {
                $apiSecret = '';
            }

            $environment = $this->config['environment'] ?? config('logtrail.environment');
            if (!is_string($environment)) {
                $environment = '';
            }

            $json = json_encode($payload);
            if (!is_string($json) || $json === '') {
                return;
            }

            $compressed = gzencode($json, 5);
            if (!is_string($compressed) || $compressed === '') {
                return;
            }

            $auth = $apiKey . ':' . $apiSecret . ':' . $environment;
            $authorization = rtrim(base64_encode($auth), '=');

            $signature = '';
            if (isset($payload['signature']) && is_string($payload['signature'])) {
                $signature = $payload['signature'];
            }

            $options = [
                'headers' => [
                    'Authorization' => 'Bearer ' . $authorization,
                    'X-Signature' => $signature,
                    'Accept' => 'application/json',
                    'Content-Encoding' => 'gzip',
                    'Content-Type' => 'application/json',
                ],
                'body' => $compressed,
            ];

            $async = ($this->config['async'] ?? config('logtrail.async', false)) === true;

            if ($async) {
                $this->http
                    ->postAsync($endpoint, $options)
                    ->otherwise(function ($reason) {
                        try {
                            if ($reason instanceof Throwable) {
                                (new CoreHandler())->logFailure($reason);
                                return;
                            }

                            if (is_string($reason) && $reason !== '') {
                                (new CoreHandler())->logFailure(new RuntimeException($reason));
                                return;
                            }

                            (new CoreHandler())->logFailure(new RuntimeException('Logtrail async send failed'));
                        } catch (Throwable $e) {
                            (new CoreHandler())->logFailure($e);
                        }
                    })
                    ->wait(false);

                return;
            }

            $this->http->post($endpoint, $options);
        } catch (Throwable $e) {
            (new CoreHandler())->logFailure($e);
        }
    }
}
