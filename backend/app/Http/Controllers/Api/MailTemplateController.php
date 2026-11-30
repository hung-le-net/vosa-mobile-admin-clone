<?php

namespace App\Http\Controllers\Api;

use App\DataResources\MailTemplate\MailTemplateResource;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\MailTemplate\MailTemplateCreateRequest;
use App\Http\Requests\MailTemplate\MailTemplateSearchRequest;
use App\Http\Requests\MailTemplate\MailTemplateUpdateRequest;
use App\Services\MailTemplate\IMailTemplateService;
use App\Services\IService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class MailTemplateController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IMailTemplateService $service)
    {
        $this->service = $service;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'mail-template';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [MailTemplateController::class, 'search']);
            Route::get($root . '/{id}', [MailTemplateController::class, 'getSingleObject']);
            Route::post($root, [MailTemplateController::class, 'create']);
            Route::put($root . '/reset/{id}', [MailTemplateController::class, 'resetTemplate']);
            Route::put($root . '/{id}', [MailTemplateController::class, 'update']);
            Route::delete($root . '/{id}', [MailTemplateController::class, 'delete']);
            Route::post($root . '/restore/{id}', [MailTemplateController::class, 'restore']);
            Route::delete($root . '/force/{id}', [MailTemplateController::class, 'forceDelete']);
        }
    }

    public function getService(): IService
    {
        return $this->service;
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
        return MailTemplateResource::class;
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
                $vRequest = MailTemplateSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = MailTemplateCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = MailTemplateUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }

    public function resetTemplate(Request $request)
    {
        $id = $request->id;

        $result = $this->service->resetTemplate($id);

        return $this->getResponseHandler()->send($result);

    }
}
