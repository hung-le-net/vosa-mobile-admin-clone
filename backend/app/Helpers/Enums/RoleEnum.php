<?php

namespace App\Helpers\Enums;

use BenSampo\Enum\Enum;
use ReflectionClass;

class RoleEnum extends Enum
{
    const ADMIN_ID = 1;
    const OPERATOR_ID = 2;
    const ROLE_ID = 3;
    const WEIGHING_STAFF_ID = 4;
    const CLIENT_ID = 5;
}