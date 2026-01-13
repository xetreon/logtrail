<?php

namespace Xetreon\LaravelLog\Support;

use Throwable;
use Xetreon\LaravelLog\Contracts\UserResolver;
use Xetreon\LaravelLog\Core\CoreHandler;

class ConfigUserResolver
{
    public static function resolve(): mixed
    {
        try {
            $resolverClass = config('logtrail.user_resolver');

            if (!is_string($resolverClass) || $resolverClass === '' || !class_exists($resolverClass)) {
                return null;
            }

            $resolver = app($resolverClass);

            if ($resolver instanceof UserResolver) {
                return $resolver->resolve();
            }

            if (is_callable([$resolver, 'resolve'])) {
                return $resolver->resolve();
            }

            return null;
        } catch (Throwable $e) {
            (new CoreHandler())->logFailure($e);
            return null;
        }
    }
}
