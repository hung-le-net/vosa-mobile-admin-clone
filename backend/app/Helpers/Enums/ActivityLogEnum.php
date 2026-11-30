<?php

namespace App\Helpers\Enums;

use BenSampo\Enum\Enum;

class ActivityLogEnum extends Enum
{
    const UNLINK_BARGE = 'unlink_barge';
    const LINK_BARGE = 'link_barge';
    const UNLINK_VESSEL = 'unlink_vessel';
    const LINK_VESSEL = 'link_vessel';
    const UPDATE_STATUS = 'update_status';
    const LINK_LOCATION = 'link_location';
    const UNLINK_LOCATION = 'unlink_location';
}
