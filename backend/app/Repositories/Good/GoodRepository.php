<?php

namespace App\Repositories\Good;

use App\Models\Good;
use App\Repositories\BaseRepository;

class GoodRepository extends BaseRepository implements IGoodRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    public function getRepositoryModelClass(): string
    {
        return Good::class;
    }

   /**
     * Create many good units.
     * 
     * @param Good $good
     * @param array $unitIds
     * @return void
     */
    public function createManyGoodUnits(Good $good, array $unitIds): void
    {
        if (empty($unitIds)) {
            return;
        }

        $good->units()->attach($unitIds);
    }

    /**
     * Sync good units.
     * 
     * @param Good $good
     * @param array $unitIds
     * @return void
     */
    public function syncGoodUnits(Good $good, array $unitIds): void
    {
        if (empty($unitIds)) {
            // return;
            $good->units()->sync(null);
        }

        $good->units()->sync($unitIds);
    }
}
