<?php

namespace App\Http\Middleware;

use Closure;
use Exception;
use Illuminate\Auth\Middleware\Authenticate as Middleware;

class AuthenticateUserGuard extends Authenticate
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string[]  ...$guards
     * @return mixed
     *
     * @throws \Illuminate\Auth\AuthenticationException
     */
    public function handle($request, Closure $next, ...$guards)
    {
        $this->authenticate($request, $guards);

        $user = auth()->user();
        if ($user instanceof \App\Models\User && isset($user->enable) && !$user->enable) {
            return \App\Helpers\Responses\ApiResponse::v1()
                ->withStatusCode(\App\Helpers\Responses\HttpStatuses::HTTP_UNAUTHORIZED)
                ->fail(data: [[
                    'code' => \App\Helpers\Enums\ErrorCodes::ERR_NO_PERMISSION,
                    'message' => 'Tài khoản đã bị khóa.',
                ]]);
        }

        return $next($request);
    }

    protected function unauthenticated($request, array $guards)
    {
        throw new Exception(
            'Unauthenticated.',
            401
        );
    }
}
