<?php

namespace App\Helpers\Enums;

use BenSampo\Enum\Enum;
use ReflectionClass;

class WeighingStaffPermissionEnum extends Enum
{
    // Barge Permissions
    const BARGE_SEARCH = 'Barge.search';
    const BARGE_GET_SINGLE_OBJECT = 'Barge.getSingleObject';

    // BargeStatus Permissions
    const BARGE_STATUS_SEARCH = 'BargeStatus.search';
    const BARGE_STATUS_GET_SINGLE_OBJECT = 'BargeStatus.getSingleObject';

    // Department Permissions
    const DEPARTMENT_SEARCH = 'Department.search';
    const DEPARTMENT_GET_SINGLE_OBJECT = 'Department.getSingleObject';

    // Device Permissions
    const DEVICE_SEARCH = 'Device.search';
    const DEVICE_GET_SINGLE_OBJECT = 'Device.getSingleObject';

    // DeviceOperation Permissions
    const DEVICE_OPERATION_SEARCH = 'DeviceOperation.search';
    const DEVICE_OPERATION_GET_SINGLE_OBJECT = 'DeviceOperation.getSingleObject';

    // DevicePosition Permissions
    const DEVICE_POSITION_SEARCH = 'DevicePosition.search';
    const DEVICE_POSITION_GET_SINGLE_OBJECT = 'DevicePosition.getSingleObject';

    // Good Permissions
    const GOOD_SEARCH = 'Good.search';
    const GOOD_GET_SINGLE_OBJECT = 'Good.getSingleObject';

    // GoodCategory Permissions
    const GOOD_CATEGORY_SEARCH = 'GoodCategory.search';
    const GOOD_CATEGORY_GET_SINGLE_OBJECT = 'GoodCategory.getSingleObject';

    // GoodUnit Permissions
    const GOOD_UNIT_SEARCH = 'GoodUnit.search';
    const GOOD_UNIT_GET_SINGLE_OBJECT = 'GoodUnit.getSingleObject';

    // InventoryCheck Permissions
    const INVENTORY_CHECK_SEARCH = 'InventoryCheck.search';
    const INVENTORY_CHECK_GET_SINGLE_OBJECT = 'InventoryCheck.getSingleObject';

    // Location Permissions
    const LOCATION_SEARCH = 'Location.search';
    const LOCATION_GET_SINGLE_OBJECT = 'Location.getSingleObject';

    // Partner Permissions
    const PARTNER_SEARCH = 'Partner.search';
    const PARTNER_GET_SINGLE_OBJECT = 'Partner.getSingleObject';

    // Permission Permissions
    const PERMISSION_SEARCH = 'Permission.search';
    const PERMISSION_GET_SINGLE_OBJECT = 'Permission.getSingleObject';

    // Role Permissions
    const ROLE_SEARCH = 'Role.search';
    const ROLE_GET_SINGLE_OBJECT = 'Role.getSingleObject';

    // Shift Permissions
    const SHIFT_SEARCH = 'Shift.search';
    const SHIFT_GET_SINGLE_OBJECT = 'Shift.getSingleObject';

    // Staff Permissions
    const STAFF_SEARCH = 'Staff.search';
    const STAFF_GET_SINGLE_OBJECT = 'Staff.getSingleObject';

    // TransportOrder Permissions
    const TRANSPORT_ORDER_SEARCH = 'TransportOrder.search';
    const TRANSPORT_ORDER_GET_SINGLE_OBJECT = 'TransportOrder.getSingleObject';

    // TransportSchedule Permissions
    const TRANSPORT_SCHEDULE_SEARCH = 'TransportSchedule.search';
    const TRANSPORT_SCHEDULE_GET_SINGLE_OBJECT = 'TransportSchedule.getSingleObject';

    // TransportScheduleDetail Permissions
    const TRANSPORT_SCHEDULE_DETAIL_SEARCH = 'TransportScheduleDetail.search';
    const TRANSPORT_SCHEDULE_DETAIL_GET_SINGLE_OBJECT = 'TransportScheduleDetail.getSingleObject';

    // TransportTruck Permissions
    const TRANSPORT_TRUCK_SEARCH = 'TransportTruck.search';
    const TRANSPORT_TRUCK_GET_SINGLE_OBJECT = 'TransportTruck.getSingleObject';

    // Unit Permissions
    const UNIT_SEARCH = 'Unit.search';
    const UNIT_GET_SINGLE_OBJECT = 'Unit.getSingleObject';

    // User Permissions
    const USER_SEARCH = 'User.search';
    const USER_GET_SINGLE_OBJECT = 'User.getSingleObject';

    // Vessel Permissions
    const VESSEL_SEARCH = 'Vessel.search';
    const VESSEL_GET_SINGLE_OBJECT = 'Vessel.getSingleObject';

    // VesselVoyage Permissions
    const VESSEL_VOYAGE_SEARCH = 'VesselVoyage.search';
    const VESSEL_VOYAGE_GET_SINGLE_OBJECT = 'VesselVoyage.getSingleObject';

    // VoyageBarge Permissions
    const VOYAGE_BARGE_SEARCH = 'VoyageBarge.search';
    const VOYAGE_BARGE_GET_SINGLE_OBJECT = 'VoyageBarge.getSingleObject';

    // Warehouse Permissions
    const WAREHOUSE_SEARCH = 'Warehouse.search';
    const WAREHOUSE_GET_SINGLE_OBJECT = 'Warehouse.getSingleObject';

    // WarehouseGood Permissions
    const WAREHOUSE_GOOD_SEARCH = 'WarehouseGood.search';
    const WAREHOUSE_GOOD_GET_SINGLE_OBJECT = 'WarehouseGood.getSingleObject';

    // Weighing Permissions
    const WEIGHING_SEARCH = 'Weighing.search';
    const WEIGHING_GET_SINGLE_OBJECT = 'Weighing.getSingleObject';

    // WeighingSlip Permissions
    const WEIGHING_SLIP_CREATE = 'WeighingSlip.create';
    const WEIGHING_SLIP_UPDATE = 'WeighingSlip.update';
    const WEIGHING_SLIP_SEARCH = 'WeighingSlip.search';
    const WEIGHING_SLIP_DELETE = 'WeighingSlip.delete';
    const WEIGHING_SLIP_GET_SINGLE_OBJECT = 'WeighingSlip.getSingleObject';
    const WEIGHING_SLIP_FORCE_DELETE = 'WeighingSlip.forceDelete';
    const WEIGHING_SLIP_RESTORE = 'WeighingSlip.restore';

    /**
     * Retrieves all constants from the enum class.
     *
     * @return array
     */
    public static function getConstants(): array
    {
        $oClass = new ReflectionClass(static::class);
        return $oClass->getConstants();
    }
}
