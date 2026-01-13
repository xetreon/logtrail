<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$src = $root . '/src';

if (!is_dir($src)) {
    fwrite(STDERR, "Missing src/ directory\n");
    exit(2);
}

$rii = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($src, FilesystemIterator::SKIP_DOTS)
);

$definitions = [];
$duplicates = [];

$skipKinds = [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT];

$prevMeaningful = function (array $tokens, int $i) use ($skipKinds) {
    for ($k = $i - 1; $k >= 0; $k--) {
        $t = $tokens[$k];
        if (is_array($t)) {
            if (in_array($t[0], $skipKinds, true)) {
                continue;
            }
            return $t;
        }
        return $t;
    }
    return null;
};

foreach ($rii as $file) {
    if (!$file->isFile() || strtolower($file->getExtension()) !== 'php') {
        continue;
    }

    $path = $file->getPathname();
    $code = file_get_contents($path);
    if ($code === false) {
        continue;
    }

    $tokens = token_get_all($code);
    $namespace = '';

    $count = count($tokens);
    for ($i = 0; $i < $count; $i++) {
        $t = $tokens[$i];

        if (is_array($t) && $t[0] === T_NAMESPACE) {
            $namespace = '';
            for ($j = $i + 1; $j < $count; $j++) {
                $n = $tokens[$j];
                if (is_string($n) && ($n === ';' || $n === '{')) {
                    break;
                }
                if (is_array($n)) {
                    $namespace .= $n[1];
                } else {
                    $namespace .= $n;
                }
            }
            $namespace = trim($namespace);
            $namespace = trim($namespace, '\\');
            continue;
        }

        if (!is_array($t)) {
            continue;
        }

        if (!in_array($t[0], [T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM], true)) {
            continue;
        }

        $prev = $prevMeaningful($tokens, $i);

        if ($t[0] === T_CLASS) {
            if (is_string($prev) && $prev === '::') {
                continue;
            }
            if (is_array($prev) && $prev[0] === T_DOUBLE_COLON) {
                continue;
            }
            if (is_array($prev) && $prev[0] === T_NEW) {
                continue;
            }
        }

        for ($j = $i + 1; $j < $count; $j++) {
            $n = $tokens[$j];

            if (is_array($n) && in_array($n[0], $skipKinds, true)) {
                continue;
            }

            if (is_array($n) && $n[0] === T_STRING) {
                $name = $n[1];
                $fqcn = $namespace ? $namespace . '\\' . $name : $name;

                if (isset($definitions[$fqcn])) {
                    $duplicates[$fqcn][] = $path;
                } else {
                    $definitions[$fqcn] = $path;
                }
                break;
            }

            if (is_string($n) && $n === '{') {
                break;
            }
        }
    }
}

if ($duplicates) {
    foreach ($duplicates as $fqcn => $paths) {
        fwrite(STDERR, "Duplicate definition: {$fqcn}\n");
        fwrite(STDERR, "  First: {$definitions[$fqcn]}\n");
        foreach ($paths as $p) {
            fwrite(STDERR, "  Also : {$p}\n");
        }
    }
    exit(1);
}

fwrite(STDOUT, "OK: no duplicate class/interface/trait/enum definitions\n");
exit(0);
