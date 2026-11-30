<?php

namespace App\Services\VoyageBargeDetailCustomer;

use App\DataResources\PaginationInfo;
use App\Services\IService;
use Illuminate\Database\Eloquent\Collection;

interface IVoyageBargeDetailCustomerService extends IService
{
    /**
     * Get registrations by transport schedule
     *
     * @param int $transportScheduleId
     * @param array $rawConditions
     * @param PaginationInfo|null $paging
     * @param array<string> $withs
     * @return Collection
     */
    public function getRegistrationsBySchedule(int $transportScheduleId, array $rawConditions = [], PaginationInfo &$paging = null, array $withs = []): Collection;
}
