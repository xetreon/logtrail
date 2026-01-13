<?php

namespace Xetreon\LaravelLog\Formatter;

use Throwable;
use Xetreon\LaravelLog\Core\CoreHandler;
use Xetreon\LaravelLog\Support\Scrubber;

class LogtrailFormatter
{
    private ValueNormalizer $values;
    private ExceptionNormalizer $exceptions;

    public function __construct()
    {
        $this->values = new ValueNormalizer();
        $this->exceptions = new ExceptionNormalizer($this->values);
    }

    public function format(
        string $level,
        string $message,
        array $context = [],
        array $requestHeader = [],
        array $requestBody = [],
    ): array {
        try {
            $normalized = $this->values->normalize($context);
            $normalized = is_array($normalized) ? $normalized : [];

            if ($requestHeader) {
                $normalized['request_header'] = $this->values->normalize($requestHeader);
            }

            if ($requestBody) {
                $normalized['request_body'] = $this->values->normalize($requestBody);
            }

            $normalized = Scrubber::scrub($normalized);

            if (($context['exception'] ?? null) instanceof Throwable) {
                $normalized['exception'] = Scrubber::scrub(
                    $this->exceptions->normalize($context['exception'])
                );
            }

            return [
                'level' => $level,
                'message' => $this->values->clampString($message),
                'context' => $normalized,
                'timestamp' => now()->toIso8601String(),
            ];
        } catch (Throwable $e) {
            (new CoreHandler())->logFailure($e);

            return [
                'level' => $level,
                'message' => $this->values->clampString($message),
                'context' => [],
                'timestamp' => now()->toIso8601String(),
            ];
        }
    }
}
