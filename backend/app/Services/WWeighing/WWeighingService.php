<?php

namespace App\Services\WWeighing;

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
use App\Repositories\WWeighing\IWWeighingRepository;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\RecordsNotFoundException;
use Illuminate\Support\Facades\DB;
use App\Models\WWeighing;
use App\Models\WWeighingSlip;
use App\Helpers\Enums\ErrorCodes;
use App\Exceptions\Business\WWeighingException;

class WWeighingService extends \App\Services\BaseService implements IWWeighingService
{
    private ?IWWeighingRepository $repo = null;

    public function __construct(IWWeighingRepository $repos)
    {
        $this->repo = $repos;
    }

    /**
     * Get single object of resources
     *
     * @param int $id
     * @param array<string> $withs
     * @return WWeighing
     * @throws RecordIsNotFoundException
     */
    public function getSingleObject(int $id, array $withs = []): WWeighing
    {
        try {
            $query = $this->repo->queryOnAField(['id', $id]);
            $query = $this->repo->with($withs, $query);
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
     * @return Collection<int,DanhMuc>
     * @throws ActionFailException
     * @throws Throwable
     */
    public function search(array $rawConditions, PaginationInfo &$paging = null, array $withs = [], bool $onlyTrashed = false): Collection
    {
        try {
            $basicFilter = new BasicFilter();
            $query = $this->repo->search($basicFilter, onlyTrashed: $onlyTrashed);

            if (isset($rawConditions['name'])) {
                $param = StringHelper::escapeLikeQueryParameter($rawConditions['name']);
                $query = $this->repo->queryOnAField(["upper(name)", 'LIKE BINARY', "upper(concat('%', ? , '%'))"], query: $query, positionalBindings: ['name' => $param]);
            }

            if (isset($rawConditions['warehouse_id'])) {
                $query = $this->repo->queryOnAField(['warehouse_id', '=', $rawConditions['warehouse_id']], $query);
            }

            if (isset($rawConditions['updated_date'])) {
                $query = $this->repo->queryOnDateRangeField($query, 'updated_at', $rawConditions['updated_date']);
            }
            if (isset($rawConditions['created_date'])) {
                $query = $this->repo->queryOnDateRangeField($query, 'created_at', $rawConditions['created_date']);
            }

            $query = $this->repo->with($withs, $query);


            if (!is_null($paging)) {
                $this->applyPagination($query, $paging);
            }

            if (isset($rawConditions['sort'])) {
                $sort = SortInfo::parse($rawConditions['sort']);
                return $this->repo->sort($query, $sort)->get();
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
     * @return WWeighing
     * @throws CannotSaveToDBException
     */
    public function create(array $param, MetaInfo $commandMetaInfo = null): WWeighing
    {
        DB::beginTransaction();
        try {
            #1 Create
            $record = $this->repo->create($param, $commandMetaInfo);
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
     * @return WWeighing
     * @throws CannotUpdateDBException
     */
    public function update(int $id, array $param, MetaInfo $commandMetaInfo = null): WWeighing
    {
        DB::beginTransaction();
        try {
            #1: Can edit? -> Yes: move to #2 No: return Exception with error
            $record = $this->repo->getSingleObject($id)->first();
            if (empty($record))
                throw new RecordIsNotFoundException();
            #2: update
            $param = array_merge($param, [
                'id' => $record->id
            ]);
            $record = $this->repo->update($param, $commandMetaInfo);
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
            $record = $this->repo->getSingleObject($id)->first();
            if (empty($record))
                throw new RecordIsNotFoundException();

            if ($record->id) {
                $wWeighingSlipByWeighing = WWeighingSlip::where('w_weighing_id', $record->id)->get()->first();
                if ($wWeighingSlipByWeighing) {
                    throw new WWeighingException(ErrorCodes::ERR_W_WEIGHING, message: "Cầu cân đã được đưa vào sử dụng, không được phép xóa");
                }
            }
            $result = $this->repo->delete(id: $id, soft: $softDelete, meta: $commandMetaInfo);
            DB::commit();
            return $result;
        } catch (\Exception $ex) {
            DB::rollBack();
            switch ($ex->getCode()) {
                case ErrorCodes::ERR_W_WEIGHING:
                    throw new WWeighingException(
                        ErrorCodes::ERR_W_WEIGHING,
                        "Cầu cân đã được đưa vào sử dụng, không được phép xóa"
                    );
                default:
                    throw new CannotDeleteDBException(
                        message: 'update: ' . json_encode(['id' => $id, 'softDelete' => $softDelete]),
                        previous: $ex
                    );
            }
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
            $result = $this->repo->forceDelete(id: $id);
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
            $result = $this->repo->restore(id: $id, meta: $commandMetaInfo);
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
