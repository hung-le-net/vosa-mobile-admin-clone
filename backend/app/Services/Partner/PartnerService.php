<?php

namespace App\Services\Partner;

use App\DataResources\PaginationInfo;
use App\DataResources\SortInfo;
use App\Exceptions\Business\ActionFailException;
use App\Exceptions\DB\CannotDeleteDBException;
use App\Exceptions\DB\CannotSaveToDBException;
use App\Exceptions\DB\CannotUpdateDBException;
use App\Exceptions\DB\RecordIsNotFoundException;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\PartnerType;
use App\Helpers\Filters\BasicFilter;
use App\Helpers\Utils\StringHelper;
use App\Models\Partner;
use App\Repositories\Partner\IPartnerRepository;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

class PartnerService extends \App\Services\BaseService implements IPartnerService
{
    public function __construct(private IPartnerRepository $partnerRepos)
    {
        $this->partnerRepos = $partnerRepos;
    }

    /**
     * Get single object of resources
     *
     * @param int $id
     * @param array<string> $withs
     * @return Partner
     * @throws RecordIsNotFoundException
     */
    public function getSingleObject(int $id, array $withs = []): Partner
    {
        try {
            $query = $this->partnerRepos->queryOnAField(['id', $id]);
            $query = $this->partnerRepos->with($withs, $query);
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
     * @return Collection<int,Partner>
     * @throws ActionFailException
     * @throws Throwable
     */
    public function search(array $rawConditions, PaginationInfo &$paging = null, array $withs = [], bool $onlyTrashed = false): Collection
    {
        try {
            $basicFilter = new BasicFilter();
            $query = $this->partnerRepos->search($basicFilter, onlyTrashed: $onlyTrashed);
            if (isset($rawConditions['company_name'])) {
                $param = StringHelper::escapeLikeQueryParameter($rawConditions['company_name']);
                $query = $this->partnerRepos->queryOnAField(["upper(company_name)", 'LIKE BINARY', "upper(concat('%', ? , '%'))"], positionalBindings: ['company_name' => $param]);
            }

            if (isset($rawConditions['id'])) {
                $query = $this->partnerRepos->queryOnAField(['id', '=', $rawConditions['id']], $query);
            }

            if (isset($rawConditions['type'])) {
                $query = $this->partnerRepos->queryOnAField(['type', $rawConditions['type']], $query);
            }
            if (isset($rawConditions['parent_id'])) {
                $query = $this->partnerRepos->queryOnAField(['parent_id', $rawConditions['parent_id']]);
            }

            if (isset($rawConditions['ceo_name'])) {
                $param = StringHelper::escapeLikeQueryParameter($rawConditions['ceo_name']);
                $query = $this->partnerRepos->queryOnAField(["upper(concat(ceo_fname, ' ', ceo_lname))", 'LIKE BINARY', "upper(concat('%', ? , '%'))"], positionalBindings: ['ceo_name' => $param]);
            }

            if (isset($rawConditions['updated_date'])) {
                $query = $this->partnerRepos->queryOnDateRangeField($query, 'updated_at', $rawConditions['updated_date']);
            }
            if (isset($rawConditions['created_date'])) {
                $query = $this->partnerRepos->queryOnDateRangeField($query, 'created_at', $rawConditions['created_date']);
            }

            $query = $this->partnerRepos->with($withs, $query);

            if (!is_null($paging)) {
                $this->applyPagination($query, $paging);
            }

            if (isset($rawConditions['sort'])) {
                $sort = SortInfo::parse($rawConditions['sort']);
                return $this->partnerRepos->sort($query, $sort)->get();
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
     * @return Partner
     * @throws CannotSaveToDBException
     */
    public function create(array $param, MetaInfo $commandMetaInfo = null): Partner
    {
        DB::beginTransaction();
        try {
            #1 Create
            $record = $this->partnerRepos->create($param, $commandMetaInfo);

            if ($record->type === PartnerType::GOOD_OWNER) {
                $endCustomerDefault = $record->replicate();
                $endCustomerDefault->type = PartnerType::END_CUSTOMER;
                $endCustomerDefault->parent_id = $record->id;
                $endCustomerDefault->save();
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
     * @return Partner
     * @throws CannotUpdateDBException
     */
    public function update(int $id, array $param, MetaInfo $commandMetaInfo = null): Partner
    {
        DB::beginTransaction();
        try {
            #1: Can edit? -> Yes: move to #2 No: return Exception with error
            $record = $this->partnerRepos->getSingleObject($id)->first();
            if (empty($record)) {
                throw new RecordIsNotFoundException();
            }

            #2: update
            $param = array_merge($param, [
                'id' => $record->id,
            ]);
            $record = $this->partnerRepos->update($param, $commandMetaInfo);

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
            $record = $this->partnerRepos->getSingleObject($id)->first();
            if (empty($record)) {
                throw new RecordIsNotFoundException();
            }
            if ($record->voyageBargeDetail->count() || $record->children->count() || $record->vessel->count()) {
                throw new CannotDeleteDBException();
            }
            $result = $this->partnerRepos->delete(id: $id, soft: $softDelete, meta: $commandMetaInfo);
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
            $result = $this->partnerRepos->forceDelete(id: $id);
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
            $result = $this->partnerRepos->restore(id: $id, meta: $commandMetaInfo);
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
        $model_class = $this->partnerRepos->getRepositoryModelClass();
        $partners = (new $model_class())->select(['id', 'company_name as label'])->where('type', PartnerType::CUSTOMER)->get();
        return $partners->toArray();
    }
}
