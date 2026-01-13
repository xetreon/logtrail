<?php

namespace Xetreon\LaravelLog\Support;

use Throwable;
use Xetreon\LaravelLog\Core\CoreHandler;

class Scrubber
{
    public static function scrub(array $data): array
    {
        try {
            $scrub = config('logtrail.scrub', []);
            $scrub = is_array($scrub) ? $scrub : [];

            $fields = $scrub['fields'] ?? [];
            $fields = is_array($fields) ? array_map('strtolower', $fields) : [];

            $mask = $scrub['mask'] ?? '********';
            $mask = is_string($mask) ? $mask : '********';

            $maxDepth = $scrub['max_depth'] ?? 10;
            $maxItems = $scrub['max_items'] ?? 200;
            $maxString = $scrub['max_string'] ?? 8000;

            return self::scrubValue(
                $data,
                $fields,
                $mask,
                0,
                is_int($maxDepth) ? $maxDepth : (int) $maxDepth,
                is_int($maxItems) ? $maxItems : (int) $maxItems,
                is_int($maxString) ? $maxString : (int) $maxString,
            );
        } catch (Throwable $e) {
            (new CoreHandler())->logFailure($e);
            return [];
        }
    }

    public static function scrubHeaders(array $headers): array
    {
        try {
            $headers = array_change_key_case($headers, CASE_LOWER);

            $sensitive = config('logtrail.scrub.headers', [
                'authorization',
                'cookie',
                'set-cookie',
                'x-csrf-token',
                'x-xsrf-token',
                'x-api-key',
                'x-auth-token',
            ]);

            if (!is_array($sensitive)) {
                $sensitive = [];
            }

            $sensitive = array_values(array_filter(array_map(
                fn ($v) => is_string($v) ? strtolower($v) : null,
                $sensitive
            )));

            foreach ($headers as $k => $v) {
                if (!is_string($k)) {
                    continue;
                }

                if (in_array($k, $sensitive, true)) {
                    $headers[$k] = '[scrubbed]';
                    continue;
                }

                if (is_string($v) && str_starts_with(strtolower($v), 'bearer ')) {
                    $headers[$k] = 'Bearer [scrubbed]';
                }
            }

            return $headers;
        } catch (Throwable $e) {
            (new CoreHandler())->logFailure($e);
            return $headers;
        }
    }

    private static function scrubValue(mixed $value, array $fields, string $mask, int $depth, int $maxDepth, int $maxItems, int $maxString): mixed
    {
        if ($depth > $maxDepth) {
            return '[max_depth]';
        }

        if (is_string($value)) {
            return self::truncate($value, $maxString);
        }

        if (is_array($value)) {
            $out = [];
            $i = 0;

            foreach ($value as $k => $v) {
                if ($i++ >= $maxItems) {
                    $out['[truncated]'] = "[max_items:$maxItems]";
                    break;
                }

                $key = is_string($k) ? $k : (string) $k;
                $lk = strtolower($key);

                if (in_array($lk, $fields, true)) {
                    $out[$key] = $mask;
                } else {
                    $out[$key] = self::scrubValue($v, $fields, $mask, $depth + 1, $maxDepth, $maxItems, $maxString);
                }
            }

            return $out;
        }

        if (is_object($value)) {
            if ($value instanceof Throwable) {
                return [
                    'class' => $value::class,
                    'message' => self::truncate($value->getMessage(), $maxString),
                    'code' => $value->getCode(),
                    'file' => $value->getFile(),
                    'line' => $value->getLine(),
                ];
            }

            if (method_exists($value, '__toString')) {
                return self::truncate((string) $value, $maxString);
            }

            return '[object:' . $value::class . ']';
        }

        return $value;
    }

    private static function truncate(string $s, int $max): string
    {
        try {
            if ($max <= 0) {
                return $s;
            }

            if (function_exists('mb_strlen') && function_exists('mb_substr')) {
                if (mb_strlen($s) <= $max) {
                    return $s;
                }

                return mb_substr($s, 0, $max) . '…';
            }

            if (strlen($s) <= $max) {
                return $s;
            }

            return substr($s, 0, $max) . '…';
        } catch (Throwable $e) {
            (new CoreHandler())->logFailure($e);
            return $s;
        }
    }
}
