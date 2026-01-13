<?php

namespace Xetreon\LaravelLog\Support;

use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Throwable;
use Xetreon\LaravelLog\Contracts\UserResolver;
use Xetreon\LaravelLog\Core\CoreHandler;

class LaravelAuthUserResolver implements UserResolver
{
    public function __construct(private readonly AuthFactory $auth)
    {
    }

    public function resolve(): mixed
    {
        try {
            return $this->auth->guard()->user();
        } catch (Throwable $e) {
            (new CoreHandler())->logFailure($e);
            return null;
        }
    }
}
