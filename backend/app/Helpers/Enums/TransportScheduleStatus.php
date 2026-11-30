<?php

namespace App\Helpers\Enums;

use BenSampo\Enum\Enum;

class TransportScheduleStatus extends Enum
{
    const NOT_STARTED = 'Type1';
    const IN_PROGRESS = 'Type2';
    const FINISHED = 'Type3';

    const TYPE1 = 'Chuẩn bị';
    const TYPE2 = 'Đang khai thác';
    const TYPE3 = 'Kết thúc';
}
