<?php

namespace App\Helpers\Enums;

use BenSampo\Enum\Enum;

class WTransportOrderState extends Enum
{
    const STATE_NEW = 1;
    const STATE_IN_PROGRESS = 2;
    const STATE_COMPLETED = 3;
}
