<?php

namespace App\Services\WTransportOrderChange;

use App\DataResources\PaginationInfo;
use App\DataResources\SortInfo;
use App\Exceptions\Business\ActionFailException;
use App\Exceptions\DB\CannotDeleteDBException;
use App\Exceptions\DB\CannotSaveToDBException;
use App\Exceptions\DB\CannotUpdateDBException;
use App\Exceptions\DB\RecordIsNotFoundException;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Filters\BasicFilter;
use App\Models\WTransportOrderChange;
use App\Repositories\WTransportOrderChange\IWTransportOrderChangeRepository;
use App\Services\WTransportOrderChange\IWTransportOrderChangeService;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

class WTransportOrderChangeService extends \App\Services\BaseService implements IWTransportOrderChangeService
{
    public function __construct(private IWTransportOrderChangeRepository $wTransportOrderChangeRepos)
    {
        $this->wTransportOrderChangeRepos = $wTransportOrderChangeRepos;
    }

    /**
     * Get single object of resources
     *
     * @param int $id
     * @param array<string> $withs
     * @return WTransportOrderChange
     * @throws RecordIsNotFoundException
     */
    public function getSingleObject(int $id, array $withs = []): WTransportOrderChange
    {
        try {
            $query = $this->wTransportOrderChangeRepos->queryOnAField(['id', $id]);
            $query = $this->wTransportOrderChangeRepos->with($withs, $query);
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
     * @return Collection<int,WTransportOrderChange>
     * @throws ActionFailException
     * @throws Throwable
     */
    public function search(array $rawConditions, PaginationInfo &$paging = null, array $withs = [], bool $onlyTrashed = false): Collection
    {
        try {
            $basicFilter = new BasicFilter();
            $query = $this->wTransportOrderChangeRepos->search($basicFilter, onlyTrashed: $onlyTrashed);

            if (isset($rawConditions['good_id'])) {
                $query = $this->wTransportOrderChangeRepos->queryOnAField(['good_id', $rawConditions['good_id']], $query);
            }

            if (isset($rawConditions['w_transport_order_im_or_ex'])) {
                $query = $query->where(function ($q) use ($rawConditions) {
                    $q->where('w_transport_order_import_id', $rawConditions['w_transport_order_im_or_ex'])
                        ->orWhere('w_transport_order_export_id', $rawConditions['w_transport_order_im_or_ex']);
                });
            }

            $query = $this->wTransportOrderChangeRepos->with($withs, $query);

            if (!is_null($paging)) {
                $this->applyPagination($query, $paging);
            }

            // dd($query->get());
            if (isset($rawConditions['sort'])) {
                $sort = SortInfo::parse($rawConditions['sort']);
                $query = $this->wTransportOrderChangeRepos->sort($query, $sort);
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
     * @return WTransportOrderChange
     * @throws CannotSaveToDBException
     */
    public function create(array $param, MetaInfo $commandMetaInfo = null): WTransportOrderChange
    {
        DB::beginTransaction();
        try {
            #1 Create
            $record = $this->wTransportOrderChangeRepos->create($param, $commandMetaInfo);

            // if ($record->type === UndergroundWarehouseType::GOOD_OWNER) {
            //     $endCustomerDefault = $record->replicate();
            //     $endCustomerDefault->type = UndergroundWarehouseType::END_CUSTOMER;
            //     $endCustomerDefault->parent_id = $record->id;
            //     $endCustomerDefault->save();
            // }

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
     * @return WTransportOrderChange
     * @throws CannotUpdateDBException
     */
    public function update(int $id, array $param, MetaInfo $commandMetaInfo = null): WTransportOrderChange
    {
        DB::beginTransaction();
        try {
            #1: Can edit? -> Yes: move to #2 No: return Exception with error
            $record = $this->wTransportOrderChangeRepos->getSingleObject($id)->first();
            if (empty($record)) {
                throw new RecordIsNotFoundException();
            }

            #2: update
            $param = array_merge($param, [
                'id' => $record->id,
            ]);
            $record = $this->wTransportOrderChangeRepos->update($param, $commandMetaInfo);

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
            $record = $this->wTransportOrderChangeRepos->getSingleObject($id)->first();
            if (empty($record)) {
                throw new RecordIsNotFoundException();
            }
            $result = $this->wTransportOrderChangeRepos->delete(id: $id, soft: $softDelete, meta: $commandMetaInfo);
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
            $result = $this->wTransportOrderChangeRepos->forceDelete(id: $id);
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
            $result = $this->wTransportOrderChangeRepos->restore(id: $id, meta: $commandMetaInfo);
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
