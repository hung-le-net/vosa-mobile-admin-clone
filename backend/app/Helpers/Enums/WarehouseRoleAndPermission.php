<?php

namespace App\Helpers\Enums;

use BenSampo\Enum\Enum;
use App\Helpers\Enums\PermissionEnum;
use ReflectionClass;

class WarehouseRoleAndPermission extends Enum
{
    const WAREHOUSE_MANAGER_ROLE = 'warehouse_manager';

    const WAREHOUSE_STAFF_ROLE = 'warehouse_staff';

    const WAREHOUSE_MANAGER_PERMISSION = [
        PermissionEnum::DEPARTMENT_SEARCH,
        PermissionEnum::DEPARTMENT_GET_SINGLE_OBJECT,

        PermissionEnum::STAFF_SEARCH,
        PermissionEnum::STAFF_GET_SINGLE_OBJECT,

        PermissionEnum::USER_SEARCH,
        PermissionEnum::USER_GET_SINGLE_OBJECT,

        PermissionEnum::VESSEL_SEARCH,
        PermissionEnum::VESSEL_GET_SINGLE_OBJECT,

        PermissionEnum::BARGE_SEARCH,
        PermissionEnum::BARGE_GET_SINGLE_OBJECT,

        PermissionEnum::PARTNER_SEARCH,
        PermissionEnum::PARTNER_GET_SINGLE_OBJECT,

        PermissionEnum::GOOD_CREATE,
        PermissionEnum::GOOD_UPDATE,
        PermissionEnum::GOOD_SEARCH,
        PermissionEnum::GOOD_DELETE,
        PermissionEnum::GOOD_GET_SINGLE_OBJECT,
        PermissionEnum::GOOD_FORCE_DELETE,
        PermissionEnum::GOOD_RESTORE,


        PermissionEnum::GOOD_CATEGORY_CREATE,
        PermissionEnum::GOOD_CATEGORY_UPDATE,
        PermissionEnum::GOOD_CATEGORY_SEARCH,
        PermissionEnum::GOOD_CATEGORY_DELETE,
        PermissionEnum::GOOD_CATEGORY_GET_SINGLE_OBJECT,
        PermissionEnum::GOOD_CATEGORY_FORCE_DELETE,
        PermissionEnum::GOOD_CATEGORY_RESTORE,

        PermissionEnum::GOOD_UNIT_CREATE,
        PermissionEnum::GOOD_UNIT_UPDATE,
        PermissionEnum::GOOD_UNIT_SEARCH,
        PermissionEnum::GOOD_UNIT_DELETE,
        PermissionEnum::GOOD_UNIT_GET_SINGLE_OBJECT,
        PermissionEnum::GOOD_UNIT_FORCE_DELETE,
        PermissionEnum::GOOD_UNIT_RESTORE,

        PermissionEnum::GOOD_QUALITY_CREATE,
        PermissionEnum::GOOD_QUALITY_UPDATE,
        PermissionEnum::GOOD_QUALITY_SEARCH,
        PermissionEnum::GOOD_QUALITY_DELETE,
        PermissionEnum::GOOD_QUALITY_GET_SINGLE_OBJECT,
        PermissionEnum::GOOD_QUALITY_FORCE_DELETE,
        PermissionEnum::GOOD_QUALITY_RESTORE,

        PermissionEnum::INVENTORY_CHECK_CREATE,
        PermissionEnum::INVENTORY_CHECK_UPDATE,
        PermissionEnum::INVENTORY_CHECK_SEARCH,
        PermissionEnum::INVENTORY_CHECK_DELETE,
        PermissionEnum::INVENTORY_CHECK_GET_SINGLE_OBJECT,
        PermissionEnum::INVENTORY_CHECK_FORCE_DELETE,
        PermissionEnum::INVENTORY_CHECK_RESTORE,

        PermissionEnum::WAREHOUSE_CREATE,
        PermissionEnum::WAREHOUSE_UPDATE,
        PermissionEnum::WAREHOUSE_SEARCH,
        PermissionEnum::WAREHOUSE_DELETE,
        PermissionEnum::WAREHOUSE_GET_SINGLE_OBJECT,
        PermissionEnum::WAREHOUSE_FORCE_DELETE,
        PermissionEnum::WAREHOUSE_RESTORE,

        PermissionEnum::WAREHOUSE_GOOD_CREATE,
        PermissionEnum::WAREHOUSE_GOOD_UPDATE,
        PermissionEnum::WAREHOUSE_GOOD_SEARCH,
        PermissionEnum::WAREHOUSE_GOOD_DELETE,
        PermissionEnum::WAREHOUSE_GOOD_GET_SINGLE_OBJECT,
        PermissionEnum::WAREHOUSE_GOOD_FORCE_DELETE,
        PermissionEnum::WAREHOUSE_GOOD_RESTORE,

        PermissionEnum::WEIGHING_CREATE,
        PermissionEnum::WEIGHING_UPDATE,
        PermissionEnum::WEIGHING_SEARCH,
        PermissionEnum::WEIGHING_DELETE,
        PermissionEnum::WEIGHING_GET_SINGLE_OBJECT,
        PermissionEnum::WEIGHING_FORCE_DELETE,
        PermissionEnum::WEIGHING_RESTORE,

        PermissionEnum::W_VESSEL_VOYAGE_CREATE,
        PermissionEnum::W_VESSEL_VOYAGE_UPDATE,
        PermissionEnum::W_VESSEL_VOYAGE_SEARCH,
        PermissionEnum::W_VESSEL_VOYAGE_DELETE,
        PermissionEnum::W_VESSEL_VOYAGE_GET_SINGLE_OBJECT,
        PermissionEnum::W_VESSEL_VOYAGE_FORCE_DELETE,
        PermissionEnum::W_VESSEL_VOYAGE_RESTORE,

        PermissionEnum::W_WEIGHING_SLIP_CREATE,
        PermissionEnum::W_WEIGHING_SLIP_UPDATE,
        PermissionEnum::W_WEIGHING_SLIP_SEARCH,
        PermissionEnum::W_WEIGHING_SLIP_DELETE,
        PermissionEnum::W_WEIGHING_SLIP_GET_SINGLE_OBJECT,
        PermissionEnum::W_WEIGHING_SLIP_FORCE_DELETE,
        PermissionEnum::W_WEIGHING_SLIP_RESTORE,

        PermissionEnum::W_WEIGHING_SLIP_DETAILS_CREATE,
        PermissionEnum::W_WEIGHING_SLIP_DETAILS_UPDATE,
        PermissionEnum::W_WEIGHING_SLIP_DETAILS_SEARCH,
        PermissionEnum::W_WEIGHING_SLIP_DETAILS_DELETE,
        PermissionEnum::W_WEIGHING_SLIP_DETAILS_GET_SINGLE_OBJECT,
        PermissionEnum::W_WEIGHING_SLIP_DETAILS_FORCE_DELETE,
        PermissionEnum::W_WEIGHING_SLIP_DETAILS_RESTORE,

        PermissionEnum::W_TRANSPORT_ORDER_CREATE,
        PermissionEnum::W_TRANSPORT_ORDER_UPDATE,
        PermissionEnum::W_TRANSPORT_ORDER_SEARCH,
        PermissionEnum::W_TRANSPORT_ORDER_DELETE,
        PermissionEnum::W_TRANSPORT_ORDER_GET_SINGLE_OBJECT,
        PermissionEnum::W_TRANSPORT_ORDER_FORCE_DELETE,
        PermissionEnum::W_TRANSPORT_ORDER_RESTORE,

        PermissionEnum::W_TRANSPORT_ORDER_EXPORT_DETAIL_CREATE,
        PermissionEnum::W_TRANSPORT_ORDER_EXPORT_DETAIL_UPDATE,
        PermissionEnum::W_TRANSPORT_ORDER_EXPORT_DETAIL_SEARCH,
        PermissionEnum::W_TRANSPORT_ORDER_EXPORT_DETAIL_DELETE,
        PermissionEnum::W_TRANSPORT_ORDER_EXPORT_DETAIL_GET_SINGLE_OBJECT,
        PermissionEnum::W_TRANSPORT_ORDER_EXPORT_DETAIL_FORCE_DELETE,
        PermissionEnum::W_TRANSPORT_ORDER_EXPORT_DETAIL_RESTORE,

        PermissionEnum::W_TRANSPORT_ORDER_IMPORT_DETAIL_CREATE,
        PermissionEnum::W_TRANSPORT_ORDER_IMPORT_DETAIL_UPDATE,
        PermissionEnum::W_TRANSPORT_ORDER_IMPORT_DETAIL_SEARCH,
        PermissionEnum::W_TRANSPORT_ORDER_IMPORT_DETAIL_DELETE,
        PermissionEnum::W_TRANSPORT_ORDER_IMPORT_DETAIL_GET_SINGLE_OBJECT,
        PermissionEnum::W_TRANSPORT_ORDER_IMPORT_DETAIL_FORCE_DELETE,
        PermissionEnum::W_TRANSPORT_ORDER_IMPORT_DETAIL_RESTORE,

        PermissionEnum::W_TRANSPORT_TRUCK_CREATE,
        PermissionEnum::W_TRANSPORT_TRUCK_UPDATE,
        PermissionEnum::W_TRANSPORT_TRUCK_SEARCH,
        PermissionEnum::W_TRANSPORT_TRUCK_DELETE,
        PermissionEnum::W_TRANSPORT_TRUCK_GET_SINGLE_OBJECT,
        PermissionEnum::W_TRANSPORT_TRUCK_FORCE_DELETE,
        PermissionEnum::W_TRANSPORT_TRUCK_RESTORE,
    ];

    const WAREHOUSE_STAFF_PERMISSION = [
        PermissionEnum::DEPARTMENT_SEARCH,
        PermissionEnum::DEPARTMENT_GET_SINGLE_OBJECT,

        PermissionEnum::STAFF_SEARCH,
        PermissionEnum::STAFF_GET_SINGLE_OBJECT,

        PermissionEnum::USER_SEARCH,
        PermissionEnum::USER_GET_SINGLE_OBJECT,

        PermissionEnum::VESSEL_SEARCH,
        PermissionEnum::VESSEL_GET_SINGLE_OBJECT,

        PermissionEnum::BARGE_SEARCH,
        PermissionEnum::BARGE_GET_SINGLE_OBJECT,

        PermissionEnum::PARTNER_SEARCH,
        PermissionEnum::PARTNER_GET_SINGLE_OBJECT,

        PermissionEnum::GOOD_SEARCH,
        PermissionEnum::GOOD_GET_SINGLE_OBJECT,


        PermissionEnum::GOOD_CATEGORY_SEARCH,
        PermissionEnum::GOOD_CATEGORY_GET_SINGLE_OBJECT,

        PermissionEnum::GOOD_UNIT_SEARCH,
        PermissionEnum::GOOD_UNIT_GET_SINGLE_OBJECT,

        PermissionEnum::GOOD_QUALITY_SEARCH,
        PermissionEnum::GOOD_QUALITY_GET_SINGLE_OBJECT,

        PermissionEnum::INVENTORY_CHECK_SEARCH,
        PermissionEnum::INVENTORY_CHECK_GET_SINGLE_OBJECT,

        PermissionEnum::WAREHOUSE_SEARCH,
        PermissionEnum::WAREHOUSE_GET_SINGLE_OBJECT,

        PermissionEnum::WAREHOUSE_GOOD_SEARCH,
        PermissionEnum::WAREHOUSE_GOOD_GET_SINGLE_OBJECT,

        PermissionEnum::WEIGHING_SEARCH,
        PermissionEnum::WEIGHING_GET_SINGLE_OBJECT,

        PermissionEnum::W_VESSEL_VOYAGE_SEARCH,
        PermissionEnum::W_VESSEL_VOYAGE_GET_SINGLE_OBJECT,

        PermissionEnum::W_WEIGHING_SLIP_SEARCH,
        PermissionEnum::W_WEIGHING_SLIP_GET_SINGLE_OBJECT,

        PermissionEnum::W_WEIGHING_SLIP_DETAILS_SEARCH,
        PermissionEnum::W_WEIGHING_SLIP_DETAILS_GET_SINGLE_OBJECT,

        PermissionEnum::W_TRANSPORT_ORDER_SEARCH,
        PermissionEnum::W_TRANSPORT_ORDER_GET_SINGLE_OBJECT,

        PermissionEnum::W_TRANSPORT_ORDER_EXPORT_DETAIL_SEARCH,
        PermissionEnum::W_TRANSPORT_ORDER_EXPORT_DETAIL_GET_SINGLE_OBJECT,

        PermissionEnum::W_TRANSPORT_ORDER_IMPORT_DETAIL_SEARCH,
        PermissionEnum::W_TRANSPORT_ORDER_IMPORT_DETAIL_GET_SINGLE_OBJECT,

        PermissionEnum::W_TRANSPORT_TRUCK_SEARCH,
        PermissionEnum::W_TRANSPORT_TRUCK_GET_SINGLE_OBJECT,
    ];

    public static function getConstants(): array
    {
        $oClass = new ReflectionClass(static::class);
        return $oClass->getConstants();
    }
}
