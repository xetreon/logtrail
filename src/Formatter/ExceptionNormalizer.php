<?php

namespace Xetreon\LaravelLog\Formatter;

use Throwable;
use Xetreon\LaravelLog\Core\CoreHandler;
use Xetreon\LaravelLog\Hooks\BladeSourcemapHook;

class ExceptionNormalizer
{
    private const MAX_TRACE_FRAMES = 80;

    public function __construct(private ValueNormalizer $values)
    {
    }

    public function normalize(Throwable $e): array
    {
        try {
            $file = $e->getFile();
            $line = $e->getLine();

            if ($this->isCompiledBladeView($file)) {
                $resolved = BladeSourcemapHook::resolveOriginalView($file, $line);
                if ($resolved) {
                    $file = $resolved['file'] ?? $file;
                    $line = $resolved['line'] ?? $line;
                }
            }

            $trace = [];
            foreach ($e->getTrace() as $i => $frame) {
                if ($i >= self::MAX_TRACE_FRAMES) {
                    $trace[] = ['__truncated__' => true];
                    break;
                }

                $f = $frame['file'] ?? null;
                $l = $frame['line'] ?? null;

                if ($f && $this->isCompiledBladeView($f)) {
                    $r = BladeSourcemapHook::resolveOriginalView($f, $l);
                    $f = $r['file'] ?? $f;
                    $l = $r['line'] ?? $l;
                }

                $trace[] = array_filter([
                    'f' => $f ? $this->values->relativePath($f) : null,
                    'l' => $l,
                    'fn' => $frame['function'] ?? null,
                    'cl' => $frame['class'] ?? null,
                ]);
            }

            return [
                'class' => $e::class,
                'message' => $this->values->clampString($e->getMessage()),
                'file' => $this->values->relativePath($file),
                'line' => $line,
                'trace' => $trace,
            ];
        } catch (Throwable $inner) {
            (new CoreHandler())->logFailure($inner);
            return [
                'class' => $e::class,
                'message' => $this->values->clampString($e->getMessage()),
                'file' => $this->values->relativePath($e->getFile()),
                'line' => $e->getLine(),
                'trace' => [],
            ];
        }
    }

    private function isCompiledBladeView(string $path): bool
    {
        try {
            $dir = config('view.compiled');
            return $dir && str_contains($path, $dir) && str_ends_with($path, '.php');
        } catch (Throwable $e) {
            (new CoreHandler())->logFailure($e);
            return false;
        }
    }
}
