<?php

namespace App\Http\Middleware;

use Closure;
use App\Models\User;
use App\Helpers\Enums\UserRoles;
use App\Helpers\Enums\ErrorCodes;
use Illuminate\Support\Facades\Http;
use App\Helpers\AuthorizationSubject;
use App\Helpers\Responses\HttpStatuses;
use Illuminate\Auth\AuthenticationException;
use App\Exceptions\Business\ActionFailException;
use Exception;
use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class UnAuthenticatedGuard extends Authenticate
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
        try {
            $this->authenticate($request, $guards);
            $user = auth()->user();
            $blocked = false;
            if ($user instanceof User) {
                $blocked = true;
            } elseif ($user instanceof AuthorizationSubject && !$user->isAnonymous()) {
                $blocked = true;
            }

            if ($blocked) throw new ActionFailException(ErrorCodes::ERR_INVALID_URL);
        } catch (\Exception $ex) {
            // TODO: Do nothing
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
