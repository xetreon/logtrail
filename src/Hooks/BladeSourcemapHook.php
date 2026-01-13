<?php

namespace Xetreon\LaravelLog\Hooks;

use Illuminate\View\Compilers\BladeCompiler;
use Throwable;
use Xetreon\LaravelLog\Core\CoreHandler;

class BladeSourcemapHook
{
    public function __construct(private readonly BladeCompiler $blade)
    {
    }

    public function register(): void
    {
        try {
            if (!config('logtrail.blade_sourcemap', true)) {
                return;
            }

            if (!method_exists($this->blade, 'precompiler')) {
                return;
            }

            $this->blade->precompiler(function (string $value): string {
                if (str_contains($value, '/* LT_LINE:')) {
                    return $value;
                }

                $lines = preg_split("/\r\n|\n|\r/", $value);
                if (!is_array($lines)) {
                    return $value;
                }

                $out = [];
                $lineNo = 1;

                foreach ($lines as $line) {
                    $out[] = $line . "\n" . '@php /* LT_LINE:' . $lineNo . ' */ @endphp';
                    $lineNo++;
                }

                return implode("\n", $out);
            });
        } catch (Throwable $e) {
            (new CoreHandler())->logFailure($e);
        }
    }

    public static function resolveOriginalView(string $compiledPath, int $compiledLine): ?array
    {
        try {
            $compiledDir = config('view.compiled', storage_path('framework/views'));

            if (!$compiledDir || !str_contains($compiledPath, $compiledDir)) {
                return null;
            }

            if (!is_file($compiledPath) || !is_readable($compiledPath)) {
                return null;
            }

            $lines = file($compiledPath, FILE_IGNORE_NEW_LINES);
            if (!$lines) {
                return null;
            }

            $originalFile = self::extractBladePath($lines) ?? $compiledPath;

            $count = count($lines);
            $start = $compiledLine - 1;
            if ($start < 0) $start = 0;
            if ($start >= $count) $start = $count - 1;

            for ($i = $start; $i >= 0; $i--) {
                if (preg_match('/LT_LINE:(\d+)/', $lines[$i], $m)) {
                    return [
                        'file' => $originalFile,
                        'line' => (int) $m[1],
                    ];
                }
            }

            return [
                'file' => $originalFile,
                'line' => $compiledLine,
            ];
        } catch (Throwable $e) {
            (new CoreHandler())->logFailure($e);
            return null;
        }
    }

    private static function extractBladePath(array $lines): ?string
    {
        try {
            foreach ($lines as $line) {
                if (preg_match('/\/\*\*PATH (.+?) ENDPATH\*\*/', $line, $m)) {
                    return $m[1];
                }
            }

            return null;
        } catch (Throwable $e) {
            (new CoreHandler())->logFailure($e);
            return null;
        }
    }
}
