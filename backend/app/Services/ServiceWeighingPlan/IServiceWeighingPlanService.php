<?php

namespace App\Services\ServiceWeighingPlan;

use App\Services\IService;
use App\Helpers\Common\MetaInfo;
use App\Models\ServiceWeighingPlan;

interface IServiceWeighingPlanService extends IService
{
    public function createWithDetails(array $data, MetaInfo $commandMetaInfo = null): ServiceWeighingPlan;
    public function updateWithDetails(int $id, array $data, MetaInfo $commandMetaInfo = null): ServiceWeighingPlan;
    public function close(int $id): ServiceWeighingPlan;
    public function finish(int $id): ServiceWeighingPlan;
    public function getImportTemplate(): string;
    public function importPreview($file): array;
    public function import(int $planId, $file): array;
    public function listAsOptions(): array;
}
