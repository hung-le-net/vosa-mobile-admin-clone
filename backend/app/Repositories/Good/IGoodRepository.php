<?php

namespace App\Repositories\Good;

use App\Models\Good;
use App\Repositories\IRepository;

interface IGoodRepository extends IRepository
{
    public function createManyGoodUnits(Good $goods, array $unitIds);

    public function syncGoodUnits(Good $good, array $unitIds);
}
