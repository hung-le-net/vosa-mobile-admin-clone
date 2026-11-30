<?php

namespace App\Services\SchedulePort;

use App\Helpers\Common\MetaInfo;
use App\Models\SchedulePort;
use App\Repositories\ScheduleBl\IScheduleBlRepository;
use App\Services\IService;
use Illuminate\Support\Collection;

interface ISchedulePortService extends IService
{
    public function getByScheduleBlId(int $scheduleBlId, array $withs = []): Collection;
    public function createSinglePort(array $data, MetaInfo $commandMetaInfo = null): \App\Models\SchedulePort;
    public function updateSinglePort(int $id, array $data, MetaInfo $commandMetaInfo = null): \App\Models\SchedulePort;
    public function deleteSinglePort(int $id, MetaInfo $commandMetaInfo = null): bool;
}
