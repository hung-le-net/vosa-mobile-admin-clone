<?php

namespace App\Helpers\Enums;

use BenSampo\Enum\Enum;

final class DeviceStatus extends Enum
{
    const TYPE1 = 'Sẵn sàng';
    const TYPE2 = 'Đang sử dụng';
    const TYPE3 = 'Bảo trì';

    const READY = 'Type1';
    const IN_USE = 'Type2';
    const MAINTENANCE = 'Type3';
}
