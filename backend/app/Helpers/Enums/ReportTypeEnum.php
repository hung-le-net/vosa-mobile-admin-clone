<?php

namespace App\Helpers\Enums;

use BenSampo\Enum\Enum;

class ReportTypeEnum extends Enum
{
    const CUSTOMER_DAILY_REPORT = 'customer_daily_report';
    const SUMMARY_BY_GOOD_OWNER = 'summary_by_good_owner';
    const SUMMARY_BY_GOOD_OWNER_AND_SHIFT = 'summary_by_good_owner_and_shift';
}
