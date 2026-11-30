<?php

namespace App\Services\WVesselVoyage;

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
use App\Models\WVesselVoyage;
use App\Repositories\WVesselVoyage\IWVesselVoyageRepository;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

class WVesselVoyageService extends \App\Services\BaseService implements IWVesselVoyageService
{
    public function __construct(private IWVesselVoyageRepository $wVesselVoyageRepos)
    {
        $this->wVesselVoyageRepos = $wVesselVoyageRepos;
    }

    /**
     * Get single object of resources
     *
     * @param int $id
     * @param array<string> $withs
     * @return WVesselVoyage
     * @throws RecordIsNotFoundException
     */
    public function getSingleObject(int $id, array $withs = []): WVesselVoyage
    {
        try {
            $query = $this->wVesselVoyageRepos->queryOnAField(['id', $id]);
            $query = $this->wVesselVoyageRepos->with($withs, $query);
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
     * @return Collection<int,WVesselVoyage>
     * @throws ActionFailException
     * @throws Throwable
     */
    public function search(array $rawConditions, PaginationInfo &$paging = null, array $withs = [], bool $onlyTrashed = false): Collection
    {
        try {
            $basicFilter = new BasicFilter();
            $query = $this->wVesselVoyageRepos->search($basicFilter, onlyTrashed: $onlyTrashed);

            if (isset($rawConditions['vessel_id'])) {
                $query = $this->wVesselVoyageRepos->queryOnAField(['vessel_id', '=', $rawConditions['vessel_id']], $query);
            }

            if (isset($rawConditions['w_barge_name'])) {
                $param = StringHelper::escapeLikeQueryParameter($rawConditions['w_barge_name']);
                $query = $query->whereHas('wBarges', function ($query) use ($param) {
                    $query->whereRaw("upper(name) LIKE upper(concat('%', ?, '%'))", [$param]);
                });
            }

            if (isset($rawConditions['voyage_no'])) {
                $param = StringHelper::escapeLikeQueryParameter($rawConditions['voyage_no']);
                $query = $this->wVesselVoyageRepos->queryOnAField(["upper(voyage_no)", 'LIKE BINARY', "upper(concat('%', ? , '%'))"], query: $query, positionalBindings: ['voyage_no' => $param]);
            }

            if (isset($rawConditions['updated_date'])) {
                $query = $this->wVesselVoyageRepos->queryOnDateRangeField($query, 'updated_at', $rawConditions['updated_date']);
            }
            if (isset($rawConditions['created_date'])) {
                $query = $this->wVesselVoyageRepos->queryOnDateRangeField($query, 'created_at', $rawConditions['created_date']);
            }

            $query = $this->wVesselVoyageRepos->with($withs, $query);

            if (!is_null($paging)) {
                $this->applyPagination($query, $paging);
            }

            if (isset($rawConditions['sort'])) {
                $sort = SortInfo::parse($rawConditions['sort']);
                return $this->wVesselVoyageRepos->sort($query, $sort)->get();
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
     * @return WVesselVoyage
     * @throws CannotSaveToDBException
     */
    public function create(array $param, MetaInfo $commandMetaInfo = null): WVesselVoyage
    {
        DB::beginTransaction();
        try {
            #1 Create
            $record = $this->wVesselVoyageRepos->create($param, $commandMetaInfo);

            if (isset($param['w_barge_ids'])) {
                $record->wBarges()->sync($param['w_barge_ids']);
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
     * @return WVesselVoyage
     * @throws CannotUpdateDBException
     */
    public function update(int $id, array $param, MetaInfo $commandMetaInfo = null): WVesselVoyage
    {
        DB::beginTransaction();
        try {
            #1: Can edit? -> Yes: move to #2 No: return Exception with error
            $record = $this->wVesselVoyageRepos->getSingleObject($id)->first();
            if (empty($record)) {
                throw new RecordIsNotFoundException();
            }

            #2: update
            $param = array_merge($param, [
                'id' => $record->id,
            ]);
            $record = $this->wVesselVoyageRepos->update($param, $commandMetaInfo);

            if (isset($param['w_barge_ids'])) {
                $record->wBarges()->sync($param['w_barge_ids']);
            }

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
            $record = $this->wVesselVoyageRepos->getSingleObject($id)->first();
            if ($record->transportOrder->count()) {
                throw new CannotDeleteDBException();
            }
            if (empty($record)) {
                throw new RecordIsNotFoundException();
            }

            $result = $this->wVesselVoyageRepos->delete(id: $id, soft: $softDelete, meta: $commandMetaInfo);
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
            $result = $this->wVesselVoyageRepos->forceDelete(id: $id);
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
            $result = $this->wVesselVoyageRepos->restore(id: $id, meta: $commandMetaInfo);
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
