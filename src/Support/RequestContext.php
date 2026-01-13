<?php

namespace Xetreon\LaravelLog\Support;

use Throwable;
use Xetreon\LaravelLog\Core\CoreHandler;

class RequestContext
{
    public static function headers(): array
    {
        try {
            if (!function_exists('request') || request() === null) {
                return [];
            }

            $headers = request()->headers->all();

            $flat = [];
            foreach ($headers as $key => $values) {
                $k = is_string($key) ? $key : (string) $key;

                if (is_array($values)) {
                    $flat[$k] = count($values) === 1 ? $values[0] : $values;
                } else {
                    $flat[$k] = $values;
                }
            }

            $flat = array_change_key_case($flat, CASE_LOWER);

            return Scrubber::scrubHeaders($flat);
        } catch (Throwable $e) {
            (new CoreHandler())->logFailure($e);
            return [];
        }
    }

    public static function body(): array
    {
        try {
            if (!function_exists('request') || request() === null) {
                return [];
            }

            return request()->all();
        } catch (Throwable $e) {
            (new CoreHandler())->logFailure($e);
            return [];
        }
    }
}
