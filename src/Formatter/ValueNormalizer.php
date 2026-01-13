<?php

namespace Xetreon\LaravelLog\Formatter;

use JsonSerializable;
use Throwable;
use Xetreon\LaravelLog\Core\CoreHandler;

class ValueNormalizer
{
    private int $maxDepth;
    private int $maxItems;
    private int $maxString;

    public function __construct()
    {
        try {
            $scrub = config('logtrail.scrub', []);
            $this->maxDepth = (int) ($scrub['max_depth'] ?? 10);
            $this->maxItems = (int) ($scrub['max_items'] ?? 200);
            $this->maxString = (int) ($scrub['max_string'] ?? 8000);

            if ($this->maxDepth < 1) $this->maxDepth = 10;
            if ($this->maxItems < 1) $this->maxItems = 200;
            if ($this->maxString < 1) $this->maxString = 8000;
        } catch (Throwable $e) {
            (new CoreHandler())->logFailure($e);
            $this->maxDepth = 10;
            $this->maxItems = 200;
            $this->maxString = 8000;
        }
    }

    public function normalize(mixed $value): mixed
    {
        $seen = [];
        $items = 0;

        try {
            return $this->normalizeAny($value, 0, $seen, $items);
        } catch (Throwable $e) {
            (new CoreHandler())->logFailure($e);
            return null;
        }
    }

    public function clampString(string $s, ?int $max = null): string
    {
        $max ??= $this->maxString;

        try {
            if ($max <= 0) {
                return $s;
            }

            if (function_exists('mb_strlen') && function_exists('mb_substr')) {
                return mb_strlen($s) <= $max ? $s : mb_substr($s, 0, $max) . '…';
            }

            return strlen($s) <= $max ? $s : substr($s, 0, $max) . '…';
        } catch (Throwable $e) {
            (new CoreHandler())->logFailure($e);
            return $s;
        }
    }

    public function relativePath(string $path): string
    {
        try {
            $base = base_path();
            if ($base && str_starts_with($path, $base)) {
                return ltrim(substr($path, strlen($base)), DIRECTORY_SEPARATOR);
            }
            return $path;
        } catch (Throwable $e) {
            (new CoreHandler())->logFailure($e);
            return $path;
        }
    }

    private function normalizeAny(mixed $value, int $depth, array &$seen, int &$items): mixed
    {
        if ($depth > $this->maxDepth) return '[max_depth]';
        if ($items > $this->maxItems) return '[max_items]';

        if ($value === null || is_scalar($value)) return is_string($value) ? $this->clampString($value) : $value;

        if ($value instanceof Throwable) {
            return [
                'class' => $value::class,
                'message' => $this->clampString($value->getMessage()),
                'code' => $value->getCode(),
                'file' => $this->relativePath($value->getFile()),
                'line' => $value->getLine(),
            ];
        }

        if (is_resource($value)) {
            return '[resource:' . get_resource_type($value) . ']';
        }

        if (is_array($value)) {
            $out = [];
            foreach ($value as $k => $v) {
                $items++;
                if ($items > $this->maxItems) {
                    $out['__truncated__'] = true;
                    break;
                }
                $out[is_int($k) ? $k : $this->clampString($k, 256)]
                    = $this->normalizeAny($v, $depth + 1, $seen, $items);
            }
            return $out;
        }

        if (is_object($value)) {
            $id = spl_object_id($value);
            if (isset($seen[$id])) {
                return '[circular:' . $value::class . ']';
            }
            $seen[$id] = true;

            try {
                if ($value instanceof JsonSerializable) {
                    $items++;
                    return $this->normalizeAny($value->jsonSerialize(), $depth + 1, $seen, $items);
                }

                if (method_exists($value, 'toArray')) {
                    $items++;
                    return $this->normalizeAny($value->toArray(), $depth + 1, $seen, $items);
                }

                if (method_exists($value, '__toString')) {
                    return $this->clampString((string) $value);
                }
            } catch (Throwable $e) {
                (new CoreHandler())->logFailure($e);
            }

            return '[object:' . $value::class . ']';
        }

        return '[unserializable]';
    }
}
