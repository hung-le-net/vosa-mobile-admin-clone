<?php

namespace App\Helpers\Enums;

use BenSampo\Enum\Enum;

class PartnerType extends Enum
{
    const CUSTOMER = 'customer';
    const OPERATOR = 'operator';
    const SHIP_OWNER = 'ship_owner';
    const GOOD_OWNER = 'good_owner';
    const NOT_SPECS = 'not_specs';
    const END_CUSTOMER = 'end_customer';
}
