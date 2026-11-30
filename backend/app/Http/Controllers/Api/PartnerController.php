<?php

namespace App\Http\Controllers\Api;

use App\DataResources\Partner\PartnerResource;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Http\Requests\Partner\PartnerCreateRequest;
use App\Http\Requests\Partner\PartnerSearchRequest;
use App\Http\Requests\Partner\PartnerUpdateRequest;
use App\Services\Partner\IPartnerService;
use App\Services\IService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class PartnerController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IPartnerService $partnerService)
    {
        $this->partnerService = $partnerService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'partner';
        // if ($role == UserRoles::USER) {
        Route::post($root . '/search', [PartnerController::class, 'search']);
        Route::get($root . '/{id}', [PartnerController::class, 'getSingleObject']);
        Route::post($root, [PartnerController::class, 'create']);
        Route::put($root . '/{id}', [PartnerController::class, 'update']);
        Route::delete($root . '/{id}', [PartnerController::class, 'delete']);
        Route::post($root . '/restore/{id}', [PartnerController::class, 'restore']);
        Route::delete($root . '/force/{id}', [PartnerController::class, 'forceDelete']);
        // }

        Route::get('partners/list-as-options', [PartnerController::class, 'getListAsOption']);
    }

    public function getService(): IService
    {
        return $this->partnerService;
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
        return PartnerResource::class;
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
                $vRequest = PartnerSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = PartnerCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = PartnerUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }

    public function getListAsOption()
    {
        $partners = $this->partnerService->getListAsOption();
        return $this->getResponseHandler()->success($partners);
    }
}
