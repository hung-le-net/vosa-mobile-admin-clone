<?php

namespace App\Http\Controllers\Api;

use App\Services\IService;
use Illuminate\Http\Request;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\UserRoles;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Traits\DefaultRestActions;
use App\Services\WTransportTruck\IWTransportTruckService;
use App\DataResources\WTransportTruck\WTransportTruckResource;
use App\Http\Requests\WTransportTruck\ReadDataFromExcelRequest;
use App\Http\Requests\WTransportTruck\WTransportTruckCreateRequest;
use App\Http\Requests\WTransportTruck\WTransportTruckSearchRequest;
use App\Http\Requests\WTransportTruck\WTransportTruckUpdateRequest;

class WTransportTruckController extends ApiController
{
    use DefaultRestActions;

    public function __construct(private IWTransportTruckService $WTransportTruckService)
    {
        $this->WTransportTruckService = $WTransportTruckService;
    }

    /**
     * Register default routes
     * @param string|null $role
     * @return void
     */
    public static function registerRoutes(string $role = null): void
    {
        $root = 'w-transport-truck';
        if ($role == UserRoles::USER) {
            Route::post($root . '/search', [self::class, 'search']);
            Route::get($root . '/{id}', [self::class, 'getSingleObject']);
            Route::post($root, [self::class, 'create']);
            Route::put($root . '/{id}', [self::class, 'update']);
            Route::delete($root . '/{id}', [self::class, 'delete']);
            Route::post($root . '/restore/{id}', [self::class, 'restore']);
            Route::delete($root . '/force/{id}', [self::class, 'forceDelete']);
            Route::post($root . '/read-data-from-excel-file', [self::class, 'readDataFromExcelFile']);
            Route::post($root . '/validate-data-import', [self::class, 'validateDataImport']);
            Route::post($root . '/import-from-excel', [self::class, 'importFromExcel']);
        }
    }

    public function getService(): IService
    {
        return $this->WTransportTruckService;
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
        return WTransportTruckResource::class;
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
                $vRequest = WTransportTruckSearchRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'create':
                $vRequest = WTransportTruckCreateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            case 'update':
                $vRequest = WTransportTruckUpdateRequest::createFrom($request);
                $vRequest->validate();
                return $vRequest;
            default:
                return $request;
        }
    }

    public function readDataFromExcelFile(ReadDataFromExcelRequest $request)
    {
        $file = $request->file('file');
        return $this->getResponseHandler()->send($this->WTransportTruckService->readDataFromExcelFile($file));
    }

    public function validateDataImport(Request $request)
    {
        return $this->getResponseHandler()->send($this->WTransportTruckService->validateDataImport($request));
    }

    public function importFromExcel(Request $request)
    {
        return $this->getResponseHandler()->send($this->WTransportTruckService->importFromExcel($request));
    }
}
