<?php

namespace App\Helpers\Enums;

use BenSampo\Enum\Enum;
use ReflectionClass;

class PermissionEnum extends Enum
{
    // Barge Permissions
    const BARGE_CREATE = 'Barge.create';
    const BARGE_UPDATE = 'Barge.update';
    const BARGE_SEARCH = 'Barge.search';
    const BARGE_DELETE = 'Barge.delete';
    const BARGE_GET_SINGLE_OBJECT = 'Barge.getSingleObject';
    const BARGE_FORCE_DELETE = 'Barge.forceDelete';
    const BARGE_RESTORE = 'Barge.restore';

    // BargeStatus Permissions
    const BARGE_STATUS_CREATE = 'BargeStatus.create';
    const BARGE_STATUS_UPDATE = 'BargeStatus.update';
    const BARGE_STATUS_SEARCH = 'BargeStatus.search';
    const BARGE_STATUS_DELETE = 'BargeStatus.delete';
    const BARGE_STATUS_GET_SINGLE_OBJECT = 'BargeStatus.getSingleObject';
    const BARGE_STATUS_FORCE_DELETE = 'BargeStatus.forceDelete';
    const BARGE_STATUS_RESTORE = 'BargeStatus.restore';

    // Department Permissions
    const DEPARTMENT_CREATE = 'Department.create';
    const DEPARTMENT_UPDATE = 'Department.update';
    const DEPARTMENT_SEARCH = 'Department.search';
    const DEPARTMENT_DELETE = 'Department.delete';
    const DEPARTMENT_GET_SINGLE_OBJECT = 'Department.getSingleObject';
    const DEPARTMENT_FORCE_DELETE = 'Department.forceDelete';
    const DEPARTMENT_RESTORE = 'Department.restore';

    // Device Permissions
    const DEVICE_CREATE = 'Device.create';
    const DEVICE_UPDATE = 'Device.update';
    const DEVICE_SEARCH = 'Device.search';
    const DEVICE_DELETE = 'Device.delete';
    const DEVICE_GET_SINGLE_OBJECT = 'Device.getSingleObject';
    const DEVICE_FORCE_DELETE = 'Device.forceDelete';
    const DEVICE_RESTORE = 'Device.restore';

    // DeviceOperation Permissions
    const DEVICE_OPERATION_CREATE = 'DeviceOperation.create';
    const DEVICE_OPERATION_UPDATE = 'DeviceOperation.update';
    const DEVICE_OPERATION_SEARCH = 'DeviceOperation.search';
    const DEVICE_OPERATION_DELETE = 'DeviceOperation.delete';
    const DEVICE_OPERATION_GET_SINGLE_OBJECT = 'DeviceOperation.getSingleObject';
    const DEVICE_OPERATION_FORCE_DELETE = 'DeviceOperation.forceDelete';
    const DEVICE_OPERATION_RESTORE = 'DeviceOperation.restore';

    // DevicePosition Permissions
    const DEVICE_POSITION_CREATE = 'DevicePosition.create';
    const DEVICE_POSITION_UPDATE = 'DevicePosition.update';
    const DEVICE_POSITION_SEARCH = 'DevicePosition.search';
    const DEVICE_POSITION_DELETE = 'DevicePosition.delete';
    const DEVICE_POSITION_GET_SINGLE_OBJECT = 'DevicePosition.getSingleObject';
    const DEVICE_POSITION_FORCE_DELETE = 'DevicePosition.forceDelete';
    const DEVICE_POSITION_RESTORE = 'DevicePosition.restore';

    // Good Permissions
    const GOOD_CREATE = 'Good.create';
    const GOOD_UPDATE = 'Good.update';
    const GOOD_SEARCH = 'Good.search';
    const GOOD_DELETE = 'Good.delete';
    const GOOD_GET_SINGLE_OBJECT = 'Good.getSingleObject';
    const GOOD_FORCE_DELETE = 'Good.forceDelete';
    const GOOD_RESTORE = 'Good.restore';

    // GoodCategory Permissions
    const GOOD_CATEGORY_CREATE = 'GoodCategory.create';
    const GOOD_CATEGORY_UPDATE = 'GoodCategory.update';
    const GOOD_CATEGORY_SEARCH = 'GoodCategory.search';
    const GOOD_CATEGORY_DELETE = 'GoodCategory.delete';
    const GOOD_CATEGORY_GET_SINGLE_OBJECT = 'GoodCategory.getSingleObject';
    const GOOD_CATEGORY_FORCE_DELETE = 'GoodCategory.forceDelete';
    const GOOD_CATEGORY_RESTORE = 'GoodCategory.restore';

    // GoodUnit Permissions
    const GOOD_UNIT_CREATE = 'GoodUnit.create';
    const GOOD_UNIT_UPDATE = 'GoodUnit.update';
    const GOOD_UNIT_SEARCH = 'GoodUnit.search';
    const GOOD_UNIT_DELETE = 'GoodUnit.delete';
    const GOOD_UNIT_GET_SINGLE_OBJECT = 'GoodUnit.getSingleObject';
    const GOOD_UNIT_FORCE_DELETE = 'GoodUnit.forceDelete';
    const GOOD_UNIT_RESTORE = 'GoodUnit.restore';

    // GoodQuality Permissions
    const GOOD_QUALITY_CREATE = 'GoodQuality.create';
    const GOOD_QUALITY_UPDATE = 'GoodQuality.update';
    const GOOD_QUALITY_SEARCH = 'GoodQuality.search';
    const GOOD_QUALITY_DELETE = 'GoodQuality.delete';
    const GOOD_QUALITY_GET_SINGLE_OBJECT = 'GoodQuality.getSingleObject';
    const GOOD_QUALITY_FORCE_DELETE = 'GoodQuality.forceDelete';
    const GOOD_QUALITY_RESTORE = 'GoodQuality.restore';

    // InventoryCheck Permissions
    const INVENTORY_CHECK_CREATE = 'InventoryCheck.create';
    const INVENTORY_CHECK_UPDATE = 'InventoryCheck.update';
    const INVENTORY_CHECK_SEARCH = 'InventoryCheck.search';
    const INVENTORY_CHECK_DELETE = 'InventoryCheck.delete';
    const INVENTORY_CHECK_GET_SINGLE_OBJECT = 'InventoryCheck.getSingleObject';
    const INVENTORY_CHECK_FORCE_DELETE = 'InventoryCheck.forceDelete';
    const INVENTORY_CHECK_RESTORE = 'InventoryCheck.restore';

    // Location Permissions
    const LOCATION_CREATE = 'Location.create';
    const LOCATION_UPDATE = 'Location.update';
    const LOCATION_SEARCH = 'Location.search';
    const LOCATION_DELETE = 'Location.delete';
    const LOCATION_GET_SINGLE_OBJECT = 'Location.getSingleObject';
    const LOCATION_FORCE_DELETE = 'Location.forceDelete';
    const LOCATION_RESTORE = 'Location.restore';

    // Partner Permissions
    const PARTNER_CREATE = 'Partner.create';
    const PARTNER_UPDATE = 'Partner.update';
    const PARTNER_SEARCH = 'Partner.search';
    const PARTNER_DELETE = 'Partner.delete';
    const PARTNER_GET_SINGLE_OBJECT = 'Partner.getSingleObject';
    const PARTNER_FORCE_DELETE = 'Partner.forceDelete';
    const PARTNER_RESTORE = 'Partner.restore';

    // Permission Permissions
    const PERMISSION_CREATE = 'Permission.create';
    const PERMISSION_UPDATE = 'Permission.update';
    const PERMISSION_SEARCH = 'Permission.search';
    const PERMISSION_DELETE = 'Permission.delete';
    const PERMISSION_GET_SINGLE_OBJECT = 'Permission.getSingleObject';
    const PERMISSION_FORCE_DELETE = 'Permission.forceDelete';
    const PERMISSION_RESTORE = 'Permission.restore';

    // Role Permissions
    const ROLE_CREATE = 'Role.create';
    const ROLE_UPDATE = 'Role.update';
    const ROLE_SEARCH = 'Role.search';
    const ROLE_DELETE = 'Role.delete';
    const ROLE_GET_SINGLE_OBJECT = 'Role.getSingleObject';
    const ROLE_FORCE_DELETE = 'Role.forceDelete';
    const ROLE_RESTORE = 'Role.restore';

    // Shift Permissions
    const SHIFT_CREATE = 'Shift.create';
    const SHIFT_UPDATE = 'Shift.update';
    const SHIFT_SEARCH = 'Shift.search';
    const SHIFT_DELETE = 'Shift.delete';
    const SHIFT_GET_SINGLE_OBJECT = 'Shift.getSingleObject';
    const SHIFT_FORCE_DELETE = 'Shift.forceDelete';
    const SHIFT_RESTORE = 'Shift.restore';

    // Staff Permissions
    const STAFF_CREATE = 'Staff.create';
    const STAFF_UPDATE = 'Staff.update';
    const STAFF_SEARCH = 'Staff.search';
    const STAFF_DELETE = 'Staff.delete';
    const STAFF_GET_SINGLE_OBJECT = 'Staff.getSingleObject';
    const STAFF_FORCE_DELETE = 'Staff.forceDelete';
    const STAFF_RESTORE = 'Staff.restore';

    // TransportOrder Permissions
    const TRANSPORT_ORDER_CREATE = 'TransportOrder.create';
    const TRANSPORT_ORDER_UPDATE = 'TransportOrder.update';
    const TRANSPORT_ORDER_SEARCH = 'TransportOrder.search';
    const TRANSPORT_ORDER_DELETE = 'TransportOrder.delete';
    const TRANSPORT_ORDER_GET_SINGLE_OBJECT = 'TransportOrder.getSingleObject';
    const TRANSPORT_ORDER_FORCE_DELETE = 'TransportOrder.forceDelete';
    const TRANSPORT_ORDER_RESTORE = 'TransportOrder.restore';

    // TransportSchedule Permissions
    const TRANSPORT_SCHEDULE_CREATE = 'TransportSchedule.create';
    const TRANSPORT_SCHEDULE_UPDATE = 'TransportSchedule.update';
    const TRANSPORT_SCHEDULE_SEARCH = 'TransportSchedule.search';
    const TRANSPORT_SCHEDULE_DELETE = 'TransportSchedule.delete';
    const TRANSPORT_SCHEDULE_GET_SINGLE_OBJECT = 'TransportSchedule.getSingleObject';
    const TRANSPORT_SCHEDULE_FORCE_DELETE = 'TransportSchedule.forceDelete';
    const TRANSPORT_SCHEDULE_RESTORE = 'TransportSchedule.restore';

    // TransportScheduleDetail Permissions
    const TRANSPORT_SCHEDULE_DETAIL_CREATE = 'TransportScheduleDetail.create';
    const TRANSPORT_SCHEDULE_DETAIL_UPDATE = 'TransportScheduleDetail.update';
    const TRANSPORT_SCHEDULE_DETAIL_SEARCH = 'TransportScheduleDetail.search';
    const TRANSPORT_SCHEDULE_DETAIL_DELETE = 'TransportScheduleDetail.delete';
    const TRANSPORT_SCHEDULE_DETAIL_GET_SINGLE_OBJECT = 'TransportScheduleDetail.getSingleObject';
    const TRANSPORT_SCHEDULE_DETAIL_FORCE_DELETE = 'TransportScheduleDetail.forceDelete';
    const TRANSPORT_SCHEDULE_DETAIL_RESTORE = 'TransportScheduleDetail.restore';

    // TransportTruck Permissions
    const TRANSPORT_TRUCK_CREATE = 'TransportTruck.create';
    const TRANSPORT_TRUCK_UPDATE = 'TransportTruck.update';
    const TRANSPORT_TRUCK_SEARCH = 'TransportTruck.search';
    const TRANSPORT_TRUCK_DELETE = 'TransportTruck.delete';
    const TRANSPORT_TRUCK_GET_SINGLE_OBJECT = 'TransportTruck.getSingleObject';
    const TRANSPORT_TRUCK_FORCE_DELETE = 'TransportTruck.forceDelete';
    const TRANSPORT_TRUCK_RESTORE = 'TransportTruck.restore';

    // Unit Permissions
    const UNIT_CREATE = 'Unit.create';
    const UNIT_UPDATE = 'Unit.update';
    const UNIT_SEARCH = 'Unit.search';
    const UNIT_DELETE = 'Unit.delete';
    const UNIT_GET_SINGLE_OBJECT = 'Unit.getSingleObject';
    const UNIT_FORCE_DELETE = 'Unit.forceDelete';
    const UNIT_RESTORE = 'Unit.restore';

    // User Permissions
    const USER_CREATE = 'User.create';
    const USER_UPDATE = 'User.update';
    const USER_SEARCH = 'User.search';
    const USER_DELETE = 'User.delete';
    const USER_GET_SINGLE_OBJECT = 'User.getSingleObject';
    const USER_FORCE_DELETE = 'User.forceDelete';
    const USER_RESTORE = 'User.restore';

    // Vessel Permissions
    const VESSEL_CREATE = 'Vessel.create';
    const VESSEL_UPDATE = 'Vessel.update';
    const VESSEL_SEARCH = 'Vessel.search';
    const VESSEL_DELETE = 'Vessel.delete';
    const VESSEL_GET_SINGLE_OBJECT = 'Vessel.getSingleObject';
    const VESSEL_FORCE_DELETE = 'Vessel.forceDelete';
    const VESSEL_RESTORE = 'Vessel.restore';

    // VesselVoyage Permissions
    const VESSEL_VOYAGE_CREATE = 'VesselVoyage.create';
    const VESSEL_VOYAGE_UPDATE = 'VesselVoyage.update';
    const VESSEL_VOYAGE_SEARCH = 'VesselVoyage.search';
    const VESSEL_VOYAGE_DELETE = 'VesselVoyage.delete';
    const VESSEL_VOYAGE_GET_SINGLE_OBJECT = 'VesselVoyage.getSingleObject';
    const VESSEL_VOYAGE_FORCE_DELETE = 'VesselVoyage.forceDelete';
    const VESSEL_VOYAGE_RESTORE = 'VesselVoyage.restore';

    // VoyageBarge Permissions
    const VOYAGE_BARGE_CREATE = 'VoyageBarge.create';
    const VOYAGE_BARGE_UPDATE = 'VoyageBarge.update';
    const VOYAGE_BARGE_SEARCH = 'VoyageBarge.search';
    const VOYAGE_BARGE_DELETE = 'VoyageBarge.delete';
    const VOYAGE_BARGE_GET_SINGLE_OBJECT = 'VoyageBarge.getSingleObject';
    const VOYAGE_BARGE_FORCE_DELETE = 'VoyageBarge.forceDelete';
    const VOYAGE_BARGE_RESTORE = 'VoyageBarge.restore';

    // Warehouse Permissions
    const WAREHOUSE_CREATE = 'Warehouse.create';
    const WAREHOUSE_UPDATE = 'Warehouse.update';
    const WAREHOUSE_SEARCH = 'Warehouse.search';
    const WAREHOUSE_DELETE = 'Warehouse.delete';
    const WAREHOUSE_GET_SINGLE_OBJECT = 'Warehouse.getSingleObject';
    const WAREHOUSE_FORCE_DELETE = 'Warehouse.forceDelete';
    const WAREHOUSE_RESTORE = 'Warehouse.restore';

    // WarehouseGood Permissions
    const WAREHOUSE_GOOD_CREATE = 'WarehouseGood.create';
    const WAREHOUSE_GOOD_UPDATE = 'WarehouseGood.update';
    const WAREHOUSE_GOOD_SEARCH = 'WarehouseGood.search';
    const WAREHOUSE_GOOD_DELETE = 'WarehouseGood.delete';
    const WAREHOUSE_GOOD_GET_SINGLE_OBJECT = 'WarehouseGood.getSingleObject';
    const WAREHOUSE_GOOD_FORCE_DELETE = 'WarehouseGood.forceDelete';
    const WAREHOUSE_GOOD_RESTORE = 'WarehouseGood.restore';

    // Weighing Permissions
    const WEIGHING_CREATE = 'Weighing.create';
    const WEIGHING_UPDATE = 'Weighing.update';
    const WEIGHING_SEARCH = 'Weighing.search';
    const WEIGHING_DELETE = 'Weighing.delete';
    const WEIGHING_GET_SINGLE_OBJECT = 'Weighing.getSingleObject';
    const WEIGHING_FORCE_DELETE = 'Weighing.forceDelete';
    const WEIGHING_RESTORE = 'Weighing.restore';

    // WeighingSlip Permissions
    const WEIGHING_SLIP_CREATE = 'WeighingSlip.create';
    const WEIGHING_SLIP_UPDATE = 'WeighingSlip.update';
    const WEIGHING_SLIP_SEARCH = 'WeighingSlip.search';
    const WEIGHING_SLIP_DELETE = 'WeighingSlip.delete';
    const WEIGHING_SLIP_GET_SINGLE_OBJECT = 'WeighingSlip.getSingleObject';
    const WEIGHING_SLIP_FORCE_DELETE = 'WeighingSlip.forceDelete';
    const WEIGHING_SLIP_RESTORE = 'WeighingSlip.restore';

    const W_WEIGHING_SLIP_DETAILS_CREATE = 'WeighingSlipDetails.create';
    const W_WEIGHING_SLIP_DETAILS_UPDATE = 'WeighingSlipDetails.update';
    const W_WEIGHING_SLIP_DETAILS_SEARCH = 'WeighingSlipDetails.search';
    const W_WEIGHING_SLIP_DETAILS_DELETE = 'WeighingSlipDetails.delete';
    const W_WEIGHING_SLIP_DETAILS_GET_SINGLE_OBJECT = 'WeighingSlipDetails.getSingleObject';
    const W_WEIGHING_SLIP_DETAILS_FORCE_DELETE = 'WeighingSlipDetails.forceDelete';
    const W_WEIGHING_SLIP_DETAILS_RESTORE = 'WeighingSlipDetails.restore';

    const W_TRANSPORT_ORDER_EXPORT_DETAIL_CREATE = 'W_TransportOrderExportDetail.create';
    const W_TRANSPORT_ORDER_EXPORT_DETAIL_UPDATE = 'W_TransportOrderExportDetail.update';
    const W_TRANSPORT_ORDER_EXPORT_DETAIL_SEARCH = 'W_TransportOrderExportDetail.search';
    const W_TRANSPORT_ORDER_EXPORT_DETAIL_DELETE = 'W_TransportOrderExportDetail.delete';
    const W_TRANSPORT_ORDER_EXPORT_DETAIL_GET_SINGLE_OBJECT = 'W_TransportOrderExportDetail.getSingleObject';
    const W_TRANSPORT_ORDER_EXPORT_DETAIL_FORCE_DELETE = 'W_TransportOrderExportDetail.forceDelete';
    const W_TRANSPORT_ORDER_EXPORT_DETAIL_RESTORE = 'W_TransportOrderExportDetail.restore';

    const W_TRANSPORT_ORDER_IMPORT_DETAIL_CREATE = 'W_TransportOrderImportDetail.create';
    const W_TRANSPORT_ORDER_IMPORT_DETAIL_UPDATE = 'W_TransportOrderImportDetail.update';
    const W_TRANSPORT_ORDER_IMPORT_DETAIL_SEARCH = 'W_TransportOrderImportDetail.search';
    const W_TRANSPORT_ORDER_IMPORT_DETAIL_DELETE = 'W_TransportOrderImportDetail.delete';
    const W_TRANSPORT_ORDER_IMPORT_DETAIL_GET_SINGLE_OBJECT = 'W_TransportOrderImportDetail.getSingleObject';
    const W_TRANSPORT_ORDER_IMPORT_DETAIL_FORCE_DELETE = 'W_TransportOrderImportDetail.forceDelete';
    const W_TRANSPORT_ORDER_IMPORT_DETAIL_RESTORE = 'W_TransportOrderImportDetail.restore';

    const W_TRANSPORT_TRUCK_CREATE = 'W_TransportTruck.create';
    const W_TRANSPORT_TRUCK_UPDATE = 'W_TransportTruck.update';
    const W_TRANSPORT_TRUCK_SEARCH = 'W_TransportTruck.search';
    const W_TRANSPORT_TRUCK_DELETE = 'W_TransportTruck.delete';
    const W_TRANSPORT_TRUCK_GET_SINGLE_OBJECT = 'W_TransportTruck.getSingleObject';
    const W_TRANSPORT_TRUCK_FORCE_DELETE = 'W_TransportTruck.forceDelete';
    const W_TRANSPORT_TRUCK_RESTORE = 'W_TransportTruck.restore';

    const W_WEIGHING_SLIP_CREATE = 'W_WeighingSlip.create';
    const W_WEIGHING_SLIP_UPDATE = 'W_WeighingSlip.update';
    const W_WEIGHING_SLIP_SEARCH = 'W_WeighingSlip.search';
    const W_WEIGHING_SLIP_DELETE = 'W_WeighingSlip.delete';
    const W_WEIGHING_SLIP_GET_SINGLE_OBJECT = 'W_WeighingSlip.getSingleObject';
    const W_WEIGHING_SLIP_FORCE_DELETE = 'W_WeighingSlip.forceDelete';
    const W_WEIGHING_SLIP_RESTORE = 'W_WeighingSlip.restore';

    const W_WEIGHING_SLIP_DETAIL_CREATE = 'W_WeighingSlipDetail.create';
    const W_WEIGHING_SLIP_DETAIL_UPDATE = 'W_WeighingSlipDetail.update';
    const W_WEIGHING_SLIP_DETAIL_SEARCH = 'W_WeighingSlipDetail.search';
    const W_WEIGHING_SLIP_DETAIL_DELETE = 'W_WeighingSlipDetail.delete';
    const W_WEIGHING_SLIP_DETAIL_GET_SINGLE_OBJECT = 'W_WeighingSlipDetail.getSingleObject';
    const W_WEIGHING_SLIP_DETAIL_FORCE_DELETE = 'W_WeighingSlipDetail.forceDelete';
    const W_WEIGHING_SLIP_DETAIL_RESTORE = 'W_WeighingSlipDetail.restore';

    const W_VESSEL_VOYAGE_CREATE = 'W_VesselVoyage.create';
    const W_VESSEL_VOYAGE_UPDATE = 'W_VesselVoyage.update';
    const W_VESSEL_VOYAGE_SEARCH = 'W_VesselVoyage.search';
    const W_VESSEL_VOYAGE_DELETE = 'W_VesselVoyage.delete';
    const W_VESSEL_VOYAGE_GET_SINGLE_OBJECT = 'W_VesselVoyage.getSingleObject';
    const W_VESSEL_VOYAGE_FORCE_DELETE = 'W_VesselVoyage.forceDelete';
    const W_VESSEL_VOYAGE_RESTORE = 'W_VesselVoyage.restore';

    const W_TRANSPORT_ORDER_CREATE = 'W_TransportOrder.create';
    const W_TRANSPORT_ORDER_UPDATE = 'W_TransportOrder.update';
    const W_TRANSPORT_ORDER_SEARCH = 'W_TransportOrder.search';
    const W_TRANSPORT_ORDER_DELETE = 'W_TransportOrder.delete';
    const W_TRANSPORT_ORDER_GET_SINGLE_OBJECT = 'W_TransportOrder.getSingleObject';
    const W_TRANSPORT_ORDER_FORCE_DELETE = 'W_TransportOrder.forceDelete';
    const W_TRANSPORT_ORDER_RESTORE = 'W_TransportOrder.restore';

    // Weighing Permissions
    const W_WEIGHING_CREATE = 'W_Weighing.create';
    const W_WEIGHING_UPDATE = 'W_Weighing.update';
    const W_WEIGHING_SEARCH = 'W_Weighing.search';
    const W_WEIGHING_DELETE = 'W_Weighing.delete';
    const W_WEIGHING_GET_SINGLE_OBJECT = 'W_Weighing.getSingleObject';
    const W_WEIGHING_FORCE_DELETE = 'W_Weighing.forceDelete';
    const W_WEIGHING_RESTORE = 'W_Weighing.restore';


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
