<?php

namespace Xetreon\LaravelLog\Reporting;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Str;
use Throwable;
use Xetreon\LaravelLog\Core\CoreHandler;
use Xetreon\LaravelLog\Formatter\LogtrailFormatter;
use Xetreon\LaravelLog\Support\ConfigUserResolver;
use Xetreon\LaravelLog\Support\RequestContext;
use Xetreon\LaravelLog\Support\Scrubber;

class ExceptionReporter
{
    private array $config;
    private LogtrailClient $client;
    private static bool $guard = false;

    public function __construct(private readonly Application $app)
    {
        $config = config('logtrail', []);
        $this->config = is_array($config) ? $config : [];
        $this->client = new LogtrailClient();
    }

    public function report(Throwable $e, array $extraContext = []): void
    {
        if (self::$guard) {
            return;
        }

        self::$guard = true;

        try {
            if (!$this->client->enabled()) {
                return;
            }

            if ($this->shouldIgnore($e)) {
                return;
            }

            $context = $this->baseContext();
            $context['exception'] = $e;
            $context['previous_exceptions'] = $this->previousChain($e);

            if (($this->config['capture_user'] ?? true) === true) {
                $user = ConfigUserResolver::resolve();
                if ($user !== null) {
                    $context['user'] = $user;
                }
            }

            if ($extraContext) {
                $context = array_replace_recursive($context, $extraContext);
            }

            $enrichRequest = ($this->config['enrich_request_context'] ?? true) === true;

            $headers = $enrichRequest ? RequestContext::headers() : [];
            $body = $enrichRequest ? RequestContext::body() : [];

            $context = Scrubber::scrub($context);

            $payload = (new LogtrailFormatter())->format(
                level: 'error',
                message: $e->getMessage(),
                context: $context,
                requestHeader: $headers,
                requestBody: $body
            );

            $this->client->send($payload);
        } catch (Throwable $inner) {
            (new CoreHandler())->logFailure($inner);
        } finally {
            self::$guard = false;
        }
    }

    private function shouldIgnore(Throwable $e): bool
    {
        try {
            $list = $this->config['ignore_exception_classes'] ?? [];
            if (!is_array($list)) {
                return false;
            }

            foreach ($list as $class) {
                if (is_string($class) && $class !== '' && $e instanceof $class) {
                    return true;
                }
            }
        } catch (Throwable $inner) {
            (new CoreHandler())->logFailure($inner);
        }

        return false;
    }

    private function baseContext(): array
    {
        try {
            $appName = config('app.name', 'laravel');
            $appEnv = config('app.env', 'production');
            $appDebug = config('app.debug', false);

            return [
                'app' => [
                    'name' => is_string($appName) ? $appName : 'laravel',
                    'env' => is_string($appEnv) ? $appEnv : 'production',
                    'debug' => $appDebug === true,
                    'laravel' => $this->app->version(),
                    'php' => PHP_VERSION,
                ],
                'runtime' => [
                    'sapi' => PHP_SAPI,
                    'pid' => function_exists('getmypid') ? getmypid() : null,
                ],
            ];
        } catch (Throwable $e) {
            (new CoreHandler())->logFailure($e);
            return [];
        }
    }

    private function previousChain(Throwable $e): array
    {
        try {
            $out = [];
            $seen = [];

            $max = $this->config['previous_exception_depth'] ?? 5;
            $max = is_numeric($max) ? (int) $max : 5;
            if ($max < 1) {
                $max = 5;
            }

            $cur = $e->getPrevious();

            for ($i = 0; $cur && $i < $max; $i++) {
                $id = spl_object_id($cur);

                if (isset($seen[$id])) {
                    $out[] = [
                        'class' => $cur::class,
                        'message' => '[cycle detected in previous exception chain]',
                        'code' => $cur->getCode(),
                        'file' => $cur->getFile(),
                        'line' => $cur->getLine(),
                    ];
                    break;
                }

                $seen[$id] = true;

                $out[] = [
                    'class' => $cur::class,
                    'message' => Str::limit($cur->getMessage(), 2000),
                    'code' => $cur->getCode(),
                    'file' => $cur->getFile(),
                    'line' => $cur->getLine(),
                ];

                $cur = $cur->getPrevious();
            }

            if ($cur && count($out) >= $max) {
                $out[] = [
                    'class' => $cur::class,
                    'message' => '[previous chain truncated]',
                    'code' => $cur->getCode(),
                    'file' => $cur->getFile(),
                    'line' => $cur->getLine(),
                ];
            }

            return $out;
        } catch (Throwable $inner) {
            (new CoreHandler())->logFailure($inner);
            return [];
        }
    }
}
