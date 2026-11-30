<?php

namespace App\Services\WarehouseGood;

use App\DataResources\PaginationInfo;
use App\DataResources\SortInfo;
use App\Exceptions\Business\ActionFailException;
use App\Exceptions\DB\CannotDeleteDBException;
use App\Exceptions\DB\CannotSaveToDBException;
use App\Exceptions\DB\CannotUpdateDBException;
use App\Exceptions\DB\RecordIsNotFoundException;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Filters\BasicFilter;
use App\Helpers\Utils\StringHelper;
use App\Models\WarehouseGood;
use App\Repositories\WarehouseGood\IWarehouseGoodRepository;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

class WarehouseGoodService extends \App\Services\BaseService implements IWarehouseGoodService
{
    public function __construct(private IWarehouseGoodRepository $warehouseGoodRepos)
    {
        $this->warehouseGoodRepos = $warehouseGoodRepos;
    }

    /**
     * Get single object of resources
     *
     * @param int $id
     * @param array<string> $withs
     * @return WarehouseGood
     * @throws RecordIsNotFoundException
     */
    public function getSingleObject(int $id, array $withs = []): WarehouseGood
    {
        try {
            $query = $this->warehouseGoodRepos->queryOnAField(['id', $id]);
            $query = $this->warehouseGoodRepos->with($withs, $query);
            $record = $query->first();
            if (!is_null($record)) {
                return $record;
            }

            throw new RecordIsNotFoundException();
        } catch (Exception $e) {
            throw new RecordIsNotFoundException(
                message: 'get single object: ' . json_encode(['id' => $id, 'withs' => $withs]),
                previous: $e
            );
        }
    }

    /**
     * Search list of items
     *
     * @param array $rawConditions
     * @param PaginationInfo|null $paging
     * @param array<string> $withs
     * @return Collection<int,WarehouseGood>
     * @throws ActionFailException
     * @throws Throwable
     */
    public function search(array $rawConditions, PaginationInfo &$paging = null, array $withs = [], bool $onlyTrashed = false): Collection
    {
        try {
            $basicFilter = new BasicFilter();
            $query = $this->warehouseGoodRepos->search($basicFilter, onlyTrashed: $onlyTrashed);

            if (isset($rawConditions['good_id'])) {
                $query = $this->warehouseGoodRepos->queryOnAField(['good_id', $rawConditions['good_id']]);
            }

            if (isset($rawConditions['customer_id'])) {
                $query = $this->warehouseGoodRepos->queryOnAField(['customer_id', $rawConditions['customer_id']]);
            }

            if (isset($rawConditions['partner_id'])) {
                $query = $this->warehouseGoodRepos->queryOnAField(['partner_id', $rawConditions['partner_id']], $query);
            }

            if (isset($rawConditions['warehouse_id'])) {
                $query = $this->warehouseGoodRepos->queryOnAField(['warehouse_id', $rawConditions['warehouse_id']], $query);
            }

            if (isset($rawConditions['vessel_id'])) {
                $query = $this->warehouseGoodRepos->searchVesselId($query, $rawConditions['vessel_id']);
            }

            if (isset($rawConditions['w_vessel_voyage_id'])) {
                $query = $this->warehouseGoodRepos->queryOnAField(['w_vessel_voyage_id', $rawConditions['w_vessel_voyage_id']], $query);
            }

            if (isset($rawConditions['vessel_voyage_id'])) {
                $query = $this->warehouseGoodRepos->queryOnAField(['vessel_voyage_id', $rawConditions['vessel_voyage_id']]);
            }

            if (isset($rawConditions['valid_quantity'])) {
                if ($rawConditions['valid_quantity']) {
                    $query = $query->where('total_weight', '>', 0);
                }
            }

            if (isset($rawConditions['updated_date'])) {
                $query = $this->warehouseGoodRepos->queryOnDateRangeField($query, 'updated_at', $rawConditions['updated_date']);
            }
            if (isset($rawConditions['created_date'])) {
                $query = $this->warehouseGoodRepos->queryOnDateRangeField($query, 'created_at', $rawConditions['created_date']);
            }

            $query = $this->warehouseGoodRepos->with($withs, $query);

            if (!is_null($paging)) {
                $this->applyPagination($query, $paging);
            }

            if (isset($rawConditions['sort'])) {
                $sort = SortInfo::parse($rawConditions['sort']);
                return $this->warehouseGoodRepos->sort($query, $sort)->get();
            }
            return $query->get();
        } catch (Exception $e) {
            throw new ActionFailException(
                message: 'search: ' . json_encode(['conditions' => $rawConditions, 'paging' => $paging, 'withs' => $withs]),
                previous: $e
            );
        }
    }

    /**
     * Create new item
     *
     * @param array $param
     * @param MetaInfo|null $commandMetaInfo
     * @return WarehouseGood
     * @throws CannotSaveToDBException
     */
    public function create(array $param, MetaInfo $commandMetaInfo = null): WarehouseGood
    {
        DB::beginTransaction();
        try {
            #1 Create
            $record = $this->warehouseGoodRepos->create($param, $commandMetaInfo);

            DB::commit();
            #2 Return
            return $record;
        } catch (\Exception $e) {
            DB::rollBack();
            throw new CannotSaveToDBException(
                message: 'create: ' . json_encode(['param' => $param]),
                previous: $e
            );
        }
    }

    /**
     * @param int $id
     * @param array $param
     * @param MetaInfo|null $commandMetaInfo
     * @return WarehouseGood
     * @throws CannotUpdateDBException
     */
    public function update(int $id, array $param, MetaInfo $commandMetaInfo = null): WarehouseGood
    {
        DB::beginTransaction();
        try {
            #1: Can edit? -> Yes: move to #2 No: return Exception with error
            $record = $this->warehouseGoodRepos->getSingleObject($id)->first();
            if (empty($record)) {
                throw new RecordIsNotFoundException();
            }

            #2: update
            $param = array_merge($param, [
                'id' => $record->id,
            ]);
            $record = $this->warehouseGoodRepos->update($param, $commandMetaInfo);

            DB::commit();
            return $record;
        } catch (\Exception $e) {
            DB::rollBack();
            throw new CannotUpdateDBException(
                message: 'update: ' . $e->getMessage(),
                previous: $e
            );
        }
    }

    /**
     * Delete item from resources
     *
     * @param int $id
     * @param bool $softDelete
     * @param MetaInfo|null $commandMetaInfo
     * @return bool
     * @throws CannotDeleteDBException
     */
    public function delete(int $id, bool $softDelete = true, MetaInfo $commandMetaInfo = null): bool
    {
        DB::beginTransaction();
        try {
            $record = $this->warehouseGoodRepos->getSingleObject($id)->first();
            if (empty($record)) {
                throw new RecordIsNotFoundException();
            }

            $result = $this->warehouseGoodRepos->delete(id: $id, soft: $softDelete, meta: $commandMetaInfo);
            DB::commit();
            return $result;
        } catch (\Exception $ex) {
            DB::rollBack();
            throw new CannotDeleteDBException(
                message: 'update: ' . json_encode(['id' => $id, 'softDelete' => $softDelete]),
                previous: $ex
            );
        }
    }

    /**
     * Force-delete item from resources
     *
     * @param int $id
     * @param MetaInfo|null $commandMetaInfo
     * @return bool
     * @throws ActionFailException
     */
    public function forceDelete(int $id): bool
    {
        DB::beginTransaction();
        try {
            $result = $this->warehouseGoodRepos->forceDelete(id: $id);
            DB::commit();
            return $result;
        } catch (\Exception $ex) {
            DB::rollBack();
            throw new ActionFailException(
                message: 'force delete: ' . json_encode(['id' => $id]),
                previous: $ex
            );
        }
    }

    /**
     * Restore item from resources
     *
     * @param int $id
     * @param MetaInfo|null $commandMetaInfo
     * @return bool
     * @throws ActionFailException
     */
    public function restore(int $id, MetaInfo $commandMetaInfo = null): bool
    {
        DB::beginTransaction();
        try {
            $result = $this->warehouseGoodRepos->restore(id: $id, meta: $commandMetaInfo);
            DB::commit();
            return $result;
        } catch (\Exception $ex) {
            DB::rollBack();
            throw new ActionFailException(
                message: 'restore: ' . json_encode(['id' => $id]),
                previous: $ex
            );
        }
    }
}
