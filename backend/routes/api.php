<?php

use App\Helpers\Enums\UserRoles;
use App\Http\Controllers\Api\AuthenticationController;
use App\Http\Controllers\Api\BargeController;
use App\Http\Controllers\Api\BargeStatusController;
use App\Http\Controllers\Api\ClientDashboardController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DepartmentController;
use App\Http\Controllers\Api\DeviceController;
use App\Http\Controllers\Api\DeviceOperationController;
use App\Http\Controllers\Api\DevicePositionController;
use App\Http\Controllers\Api\FileController;
use App\Http\Controllers\Api\GoodCategoryController;
use App\Http\Controllers\Api\GoodController;
use App\Http\Controllers\Api\GoodQualityController;
use App\Http\Controllers\Api\GoodUndergroundWarehouseController;
use App\Http\Controllers\Api\GoodUnitController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\MailTemplateController;
use App\Http\Controllers\Api\MinningReportController;
use App\Http\Controllers\Api\PartnerController;
use App\Http\Controllers\Api\PermissionController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\ScheduleBlController;
use App\Http\Controllers\Api\SchedulePortController;
use App\Http\Controllers\Api\ServiceWeighingPlanController;
use App\Http\Controllers\Api\ServiceWeighingSlipController;
use App\Http\Controllers\Api\ShiftController;
use App\Http\Controllers\Api\StaffController;
use App\Http\Controllers\Api\TemplateController;
use App\Http\Controllers\Api\TransportScheduleController;
use App\Http\Controllers\Api\TransportScheduleDetailController;
use App\Http\Controllers\Api\TransportTruckController;
use App\Http\Controllers\Api\UndergroundWarehouseController;
use App\Http\Controllers\Api\UnitController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\VesselController;
use App\Http\Controllers\Api\VesselVoyageController;
use App\Http\Controllers\Api\VoyageBargeController;
use App\Http\Controllers\Api\VoyageBargeDetailController;
use App\Http\Controllers\Api\VoyageBargeDetailCustomerController;
use App\Http\Controllers\Api\VoyageBargeLogController;
use App\Http\Controllers\Api\WarehouseController;
use App\Http\Controllers\Api\WarehouseDashboardController;
use App\Http\Controllers\Api\WarehouseGoodController;
use App\Http\Controllers\Api\WarehouseReportController;
use App\Http\Controllers\Api\WBargeController;
use App\Http\Controllers\Api\WeighingController;
use App\Http\Controllers\Api\WeighingSlipController;
use App\Http\Controllers\Api\WTransportOrderChangeController;
use App\Http\Controllers\Api\WTransportOrderController;
use App\Http\Controllers\Api\WTransportOrderExportDetailController;
use App\Http\Controllers\Api\WTransportOrderImportDetailController;
use App\Http\Controllers\Api\WTransportOrderLogController;
use App\Http\Controllers\Api\WTransportTruckController;
use App\Http\Controllers\Api\WVesselVoyageController;
use App\Http\Controllers\Api\WWeighingSlipController;
use App\Http\Controllers\Api\WWeighingController;
use App\Http\Controllers\Api\WeighingSlipRequestController;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
 */

$registerResourceRoutes = function (string $group = UserRoles::ANONYMOUS): void {
    AuthenticationController::registerRoutes($group);
    GoodCategoryController::registerRoutes($group);
    GoodUnitController::registerRoutes($group);
    GoodController::registerRoutes($group);
    LocationController::registerRoutes($group);
    DeviceController::registerRoutes($group);
    DepartmentController::registerRoutes($group);
    FileController::registerRoutes($group);
    UnitController::registerRoutes($group);
    UserController::registerRoutes($group);
    WeighingSlipController::registerRoutes($group);
    WeighingController::registerRoutes($group);
    BargeController::registerRoutes($group);
    StaffController::registerRoutes($group);
    RoleController::registerRoutes($group);
    PermissionController::registerRoutes($group);
    VesselController::registerRoutes($group);
    PartnerController::registerRoutes($group);
    ShiftController::registerRoutes($group);
    BargeStatusController::registerRoutes($group);
    WarehouseController::registerRoutes($group);
    TransportTruckController::registerRoutes($group);
    WarehouseGoodController::registerRoutes($group);
    DevicePositionController::registerRoutes($group);
    TransportScheduleController::registerRoutes($group);
    VesselVoyageController::registerRoutes($group);
    VoyageBargeController::registerRoutes($group);
    DeviceOperationController::registerRoutes($group);
    TransportScheduleDetailController::registerRoutes($group);
    MinningReportController::registerRoutes($group);
    ScheduleBlController::registerRoutes($group);
    SchedulePortController::registerRoutes($group);
    VoyageBargeDetailController::registerRoutes($group);
    VoyageBargeDetailCustomerController::registerRoutes($group);
    ClientDashboardController::registerRoutes($group);
    DashboardController::registerRoutes($group);
    VoyageBargeLogController::registerRoutes($group);
    GoodQualityController::registerRoutes($group);
    WTransportOrderController::registerRoutes($group);
    WWeighingSlipController::registerRoutes($group);
    WTransportOrderImportDetailController::registerRoutes($group);
    MailTemplateController::registerRoutes($group);
    WVesselVoyageController::registerRoutes($group);
    WarehouseDashboardController::registerRoutes($group);
    WarehouseReportController::registerRoutes($group);
    WTransportOrderExportDetailController::registerRoutes($group);
    WTransportTruckController::registerRoutes($group);
    WTransportOrderLogController::registerRoutes($group);
    WBargeController::registerRoutes($group);
    UndergroundWarehouseController::registerRoutes($group);
    GoodUndergroundWarehouseController::registerRoutes($group);
    WTransportOrderChangeController::registerRoutes($group);
    ServiceWeighingPlanController::registerRoutes($group);
    ServiceWeighingSlipController::registerRoutes($group);
    WeighingSlipRequestController::registerRoutes($group);
};

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::group(['namespace' => 'user', 'middleware' => 'auth.user'], function () use ($registerResourceRoutes) {
    $registerResourceRoutes(UserRoles::USER);
});

Route::group(['namespace' => 'unauthenticated', 'middleware' => 'unauthenticated'], function () use ($registerResourceRoutes) {
    $registerResourceRoutes(UserRoles::ANONYMOUS);
});

Route::fallback(function () {
    abort(404);
});

Route::get('daily_report', function () {
    try {
        Artisan::call('daily_report:send --all');
        // print output
        dd(Artisan::output());
    } catch (Exception $e) {
        dd($e);
    }
});

Route::get('logs/{batch}/{date?}', function (Request $request) {
    try {
        $batch = $request->batch;
        $date = $request->date ? $request->date : Carbon::now()->toDateString();
        $dir = $batch . '/' . $batch . '-' . $date . '.log';
        $file = storage_path() . '/logs/' . $dir;
        $logFile = file($file);
        $logCollection = [];
        if (!is_array($logFile)) {
            return null;
        }
        foreach ($logFile as $line_num => $line) {
            $logCollection[$line_num] = htmlspecialchars($line);
        }
        return dd(array_reverse($logCollection));
    } catch (Exception $e) {
        Log::error('show: ' . $e->getMessage());
        return null;
    }
});

Route::get('template/download', [TemplateController::class, 'downloadTemplate']);
