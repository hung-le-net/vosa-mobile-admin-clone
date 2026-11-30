<?php

namespace App\Services\WTransportOrderImportDetail;

use App\DataResources\PaginationInfo;
use App\DataResources\SortInfo;
use App\Exceptions\Business\ActionFailException;
use App\Exceptions\DB\CannotDeleteDBException;
use App\Exceptions\DB\CannotSaveToDBException;
use App\Exceptions\DB\CannotUpdateDBException;
use App\Exceptions\DB\RecordIsNotFoundException;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Filters\BasicFilter;
use App\Models\WTransportOrderImportDetail;
use App\Repositories\WTransportOrderImportDetail\IWTransportOrderImportDetailRepository;
use App\Services\BaseService;
use App\Services\WTransportOrderImportDetail\IWTransportOrderImportDetailService;
use Illuminate\Support\Collection;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class WTransportOrderImportDetailService extends BaseService implements IWTransportOrderImportDetailService
{
    public function __construct(private IWTransportOrderImportDetailRepository $repos)
    {
        $this->repos = $repos;
    }

    /**
     * Get single object of resources
     *
     * @param int $id
     * @param array<string> $withs
     * @return Good
     * @throws RecordIsNotFoundException
     */
    public function getSingleObject(int $id, array $withs = []): WTransportOrderImportDetail
    {
        try {
            $query = $this->repos->queryOnAField(['id', $id]);
            $query = $this->repos->with($withs, $query);
            $record = $query->first();
            if (!is_null($record))
                return $record;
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
     * @return Collection<int,WTransportOrderImportDetail>
     * @throws ActionFailException
     * @throws Throwable
     */
    public function search(array $rawConditions, PaginationInfo &$paging = null, array $withs = [], bool $onlyTrashed = false): Collection
    {
        try {
            $basicFilter = new BasicFilter();
            $query = $this->repos->search($basicFilter, onlyTrashed: $onlyTrashed);
            if (isset($rawConditions['order_code'])) {
                $query->where('order_code', 'like', '%' . $rawConditions['order_code'] . '%');
            }

            if (isset($rawConditions['w_transport_order_id'])) {
                $query = $this->repos->queryOnAField(['w_transport_order_id', $rawConditions['w_transport_order_id']], $query);
            }
            $query = $this->repos->with($withs, $query);

            if (!is_null($paging)) {
                $this->applyPagination($query, $paging);
            }

            if (isset($rawConditions['sort'])) {
                $sort = SortInfo::parse($rawConditions['sort']);
                return $this->repos->sort($query, $sort)->get();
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
     * @return TransportSchedule
     * @throws CannotSaveToDBException
     */
    public function create(array $param, MetaInfo $commandMetaInfo = null): WTransportOrderImportDetail
    {
        DB::beginTransaction();
        try {
            #1 Create
            if (count($param) >= 3) {
                for ($i = 0; $i < count($param) - 1; $i++) {
                    if (isset($param[$i]['ids_underground_warehouse'])) {
                        if (is_string($param[$i]['ids_underground_warehouse'])) {
                            json_decode($param[$i]['ids_underground_warehouse']);
                            if (json_last_error() !== JSON_ERROR_NONE) {
                                $param[$i]['ids_underground_warehouse'] = json_encode($param[$i]['ids_underground_warehouse']);
                            }
                        } else if (is_array($param[$i]['ids_underground_warehouse']) || is_object($param[$i]['ids_underground_warehouse'])) {
                            $param[$i]['ids_underground_warehouse'] = json_encode($param[$i]['ids_underground_warehouse']);
                        }
                    }

                    $record = $this->repos->create($param[$i], $commandMetaInfo);
                }
            } else {
                if (isset($param[0]['ids_underground_warehouse'])) {
                    if (is_string($param[0]['ids_underground_warehouse'])) {
                        json_decode($param[0]['ids_underground_warehouse']);
                        if (json_last_error() !== JSON_ERROR_NONE) {
                            $param[0]['ids_underground_warehouse'] = json_encode($param[0]['ids_underground_warehouse']);
                        }
                    } else if (is_array($param[0]['ids_underground_warehouse']) || is_object($param[0]['ids_underground_warehouse'])) {
                        $param[0]['ids_underground_warehouse'] = json_encode($param[0]['ids_underground_warehouse']);
                    }
                }

                $record = $this->repos->create($param[0], $commandMetaInfo);
            }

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
     * @return TransportSchedule
     * @throws CannotUpdateDBException
     */
    public function update(int $id, array $param, MetaInfo $commandMetaInfo = null): WTransportOrderImportDetail
    {
        DB::beginTransaction();
        try {
            #1: Can edit? -> Yes: move to #2 No: return Exception with error
            $record = $this->repos->getSingleObject($id)->first();
            if (empty($record)) {
                throw new RecordIsNotFoundException();
            }

            #2: update
            $param = array_merge($param, [
                'id' => $record->id,
            ]);
            $record = $this->repos->update($param, $commandMetaInfo);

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
            $record = $this->repos->getSingleObject($id)->first();
            if (empty($record))
                throw new RecordIsNotFoundException();
            $result = $this->repos->delete(id: $id, soft: $softDelete, meta: $commandMetaInfo);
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
            $result = $this->repos->forceDelete(id: $id);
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
            $result = $this->repos->restore(id: $id, meta: $commandMetaInfo);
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


    public function deleteByTransportOrderId(Request $param): bool
    {
        DB::beginTransaction();
        try {
            // dd($param->all());
            $record = $this->repos->deleteByTransportOrderId($param);
            DB::commit();
            return $record;
        } catch (\Exception $ex) {
            DB::rollBack();
            throw new CannotDeleteDBException(
                message: 'deleteByTransportOrderId: ' . json_encode(['param' => $param]),
                previous: $ex
            );
        }
    }
}
