<?php

namespace App\Services\GoodQuality;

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
use App\Models\GoodQuality;
use App\Models\WWeighingSlip;
use App\Repositories\GoodQuality\IGoodQualityRepository;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;
use App\Helpers\Enums\ErrorCodes;
use App\Exceptions\Business\GoodQualityException;

class GoodQualityService extends \App\Services\BaseService implements IGoodQualityService
{
    public function __construct(private IGoodQualityRepository $goodQualityRepos)
    {
        $this->goodQualityRepos = $goodQualityRepos;
    }

    /**
     * Get single object of resources
     *
     * @param int $id
     * @param array<string> $withs
     * @return GoodQuality
     * @throws RecordIsNotFoundException
     */
    public function getSingleObject(int $id, array $withs = []): GoodQuality
    {
        try {
            $query = $this->goodQualityRepos->queryOnAField(['id', $id]);
            $query = $this->goodQualityRepos->with($withs, $query);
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
     * @return Collection<int,GoodQuality>
     * @throws ActionFailException
     * @throws Throwable
     */
    public function search(array $rawConditions, PaginationInfo &$paging = null, array $withs = [], bool $onlyTrashed = false): Collection
    {
        try {
            $basicFilter = new BasicFilter();
            $query = $this->goodQualityRepos->search($basicFilter, onlyTrashed: $onlyTrashed);
            if (isset($rawConditions['name'])) {
                $param = StringHelper::escapeLikeQueryParameter($rawConditions['name']);
                $query = $this->goodQualityRepos->queryOnAField(["upper(name)", 'LIKE BINARY', "upper(concat('%', ? , '%'))"], $query, positionalBindings: ['name' => $param]);
            }

            if (isset($rawConditions['updated_date'])) {
                $query = $this->goodQualityRepos->queryOnDateRangeField($query, 'updated_at', $rawConditions['updated_date']);
            }
            if (isset($rawConditions['created_date'])) {
                $query = $this->goodQualityRepos->queryOnDateRangeField($query, 'created_at', $rawConditions['created_date']);
            }

            $query = $this->goodQualityRepos->with($withs, $query);

            if (!is_null($paging)) {
                $this->applyPagination($query, $paging);
            }

            if (isset($rawConditions['sort'])) {
                $sort = SortInfo::parse($rawConditions['sort']);
                return $this->goodQualityRepos->sort($query, $sort)->get();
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
     * @return GoodQuality
     * @throws CannotSaveToDBException
     */
    public function create(array $param, MetaInfo $commandMetaInfo = null): GoodQuality
    {
        DB::beginTransaction();
        try {
            #1 Create
            $record = $this->goodQualityRepos->create($param, $commandMetaInfo);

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
     * @return GoodQuality
     * @throws CannotUpdateDBException
     */
    public function update(int $id, array $param, MetaInfo $commandMetaInfo = null): GoodQuality
    {
        DB::beginTransaction();
        try {
            #1: Can edit? -> Yes: move to #2 No: return Exception with error
            $record = $this->goodQualityRepos->getSingleObject($id)->first();
            if (empty($record))
                throw new RecordIsNotFoundException();
            #2: update
            $param = array_merge($param, [
                'id' => $record->id
            ]);
            $record = $this->goodQualityRepos->update($param, $commandMetaInfo);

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
            $record = $this->goodQualityRepos->getSingleObject($id)->first();

            if (empty($record))
                throw new RecordIsNotFoundException();

            if ($record->weighingSlips->count() > 0 || $record->wTransportOrderImportDetails->count() > 0) {
                throw new CannotDeleteDBException();
            }
            $result = $this->goodQualityRepos->delete(id: $id, soft: $softDelete, meta: $commandMetaInfo);
            DB::commit();
            return $result;
        } catch (\Exception $ex) {
            DB::rollBack();
            switch ($ex->getCode()) {
                case ErrorCodes::ERR_GOOD_QUALITY:
                    throw new GoodQualityException(
                        ErrorCodes::ERR_GOOD_QUALITY,
                        "Chất lượng hàng hóa đã được đưa vào sử dụng, không được phép xóa"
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
            $result = $this->goodQualityRepos->forceDelete(id: $id);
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
            $result = $this->goodQualityRepos->restore(id: $id, meta: $commandMetaInfo);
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

    public function getListAsOption(): array
    {
        $model_class = $this->goodQualityRepos->getRepositoryModelClass();
        $qualities = (new $model_class())->select(['id', 'name as label'])->get();
        return $qualities->toArray();
    }
}
