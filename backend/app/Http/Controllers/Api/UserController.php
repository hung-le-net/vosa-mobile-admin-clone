<?php

namespace App\Http\Controllers\Api;

use App\DataResources\User\UserResource;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\User\UserCreateRequest;
use App\Http\Requests\User\UserSearchRequest;
use App\Http\Requests\User\UserUpdateRequest;
use App\Services\IService;
use App\Services\User\IUserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Requests\User\UserChangePasswordRequest;

class UserController extends ApiController
{
    use DefaultRestActions;

    private IUserService $userService;

    public function __construct(IUserService $service)
    {
        $this->userService = $service;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'user';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [UserController::class, 'search']);
            Route::get($root . '/{id}', [UserController::class, 'getSingleObject']);
            Route::post($root, [UserController::class, 'create']);
            Route::put($root . '/{id}', [UserController::class, 'update']);
            Route::delete($root . '/{id}', [UserController::class, 'delete']);
            Route::post($root . '/{id}/changePassword', [UserController::class, 'changePassword']);
            Route::post($root . '/send-schedule', [UserController::class, 'sendMailSchedule']);
        }
    }

    public function getService(): IService
    {
        return $this->userService;
    }

    public function getRelatedFields(string $actionName): array
    {
        return [];
    }

    public function getCurrentMetaInfo(): MetaInfo
    {
        return $this->currentMetaInfo();
    }

    public function isTranslatable(): bool
    {
        return false;
    }

    public function getDataResourceClass(): string
    {
        return UserResource::class;
    }

    public function getDataResourceExtraFields(string $actionName): array
    {
        return [];
    }

    /**
     * @param Request $request
     * @param string $actionName
     * @return Request
     */
    public function validateRequest(Request $request, string $actionName): Request
    {
        switch ($actionName) {
            case 'search':
                $vRequest = UserSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = UserCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = UserUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'getSingleObject':
                return $request;
            case 'delete':
                return $request;
            default:
                return $request;
        }
    }

    public function changePassword(Request $requests, int $userId)
    {
        $requests->validate([
            'new_password' => 'required|string|min:8|max:255',
        ]);
        $param = [
            'old_password' => $requests['old_password'] ?? '',
            'new_password' => $requests['new_password'],
        ];
        return $this->getResponseHandler()->send($this->userService->changePassword($userId, $param));
    }

    public function sendMailSchedule(Request $request)
    {
        $id = $request->id;
        $password = $request->password ?? config('app.client_default_password');

        $this->userService->sendMailSchedule($id, $password);

        return $this->getResponseHandler()->send(true);
    }

}
