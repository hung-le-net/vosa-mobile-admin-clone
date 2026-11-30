<?php

namespace App\Services\Permission;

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
use App\Models\Permission;
use App\Repositories\Permission\IPermissionRepository;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

class PermissionService extends \App\Services\BaseService implements IPermissionService
{
    private ?IPermissionRepository $permissionRepos = null;

    public function __construct(IPermissionRepository $repos)
    {
        $this->permissionRepos = $repos;
    }

    /**
     * Get single object of resources
     *
     * @param int $id
     * @param array<string> $withs
     * @return Permission
     * @throws RecordIsNotFoundException
     */
    public function getSingleObject(int $id, array $withs = []): Permission
    {
        try {
            $query = $this->permissionRepos->queryOnAField(['id', $id]);
            $query = $this->permissionRepos->with($withs, $query);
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
     * @return Collection<int,Permission>
     * @throws ActionFailException
     * @throws Throwable
     */
    public function search(array $rawConditions, PaginationInfo &$paging = null, array $withs = [], bool $onlyTrashed = false): Collection
    {
        try {
            $basicFilter = new BasicFilter();
            $query = $this->permissionRepos->search($basicFilter, onlyTrashed: $onlyTrashed);
            if (isset($rawConditions['name'])) {
                $param = StringHelper::escapeLikeQueryParameter($rawConditions['name']);
                $query = $this->permissionRepos->queryOnAField(["upper(name)", 'LIKE BINARY', "upper(concat('%', ? , '%'))"], $query, positionalBindings: ['name' => $param]);
            }

            if (isset($rawConditions['updated_date'])) {
                $query = $this->permissionRepos->queryOnDateRangeField($query, 'updated_at', $rawConditions['updated_date']);
            }
            if (isset($rawConditions['created_date'])) {
                $query = $this->permissionRepos->queryOnDateRangeField($query, 'created_at', $rawConditions['created_date']);
            }

            $query = $this->permissionRepos->with($withs, $query);


            if (!is_null($paging)) {
                $this->applyPagination($query, $paging);
            }

            if (isset($rawConditions['sort'])) {
                $sort = SortInfo::parse($rawConditions['sort']);
                return $this->permissionRepos->sort($query, $sort)->get();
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
     * @return Permission
     * @throws CannotSaveToDBException
     */
    public function create(array $param, MetaInfo $commandMetaInfo = null): Permission
    {
        DB::beginTransaction();
        try {
            #1 Create
            $record = $this->permissionRepos->create($param, $commandMetaInfo);
            // if (!empty($record)) {
            //     $role = $this->roleRepos->getSingleObject($param['role_id'])->first();
            //     if (empty($role)) throw new RecordIsNotFoundException();
            //     $permissionGroup = new PermissionGroup();
            //     $permissionGroup->role_id = $param['role_id'];
            //     $permissionGroup->permission_id = $record->id;
            //     if (!$permissionGroup->save()) throw new CannotSaveToDBException(message: "Cannot create record: permission group");
            // } else {
            //     throw new CannotSaveToDBException(message: "Cannot create record: permission");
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
     * @return Permission
     * @throws CannotUpdateDBException
     */
    public function update(int $id, array $param, MetaInfo $commandMetaInfo = null): Permission
    {
        DB::beginTransaction();
        try {
            #1: Can edit? -> Yes: move to #2 No: return Exception with error
            $record = $this->permissionRepos->getSingleObject($id)->first();
            if (empty($record)) {
                throw new RecordIsNotFoundException();
            }
            #2: update
            $param = array_merge($param, [
                'id' => $record->id
            ]);
            $record = $this->permissionRepos->update($param, $commandMetaInfo);
            // update picture if needed
            // code here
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
            $record = $this->permissionRepos->getSingleObject($id)->first();
            if (empty($record))
                throw new RecordIsNotFoundException();
            $result = $this->permissionRepos->delete(id: $record->id, soft: $softDelete, meta: $commandMetaInfo);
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
            $result = $this->permissionRepos->forceDelete(id: $id);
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
            $result = $this->permissionRepos->restore(id: $id, meta: $commandMetaInfo);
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

    public function findBySlug($slug): Permission|null
    {
        return $this->permissionRepos->findBySlug($slug);
    }

    public function getAllPermissionsByRole($request)
    {
        return $this->permissionRepos->getAllPermissionsByRole($request);
    }

    public function updateRolePermissions($request)
    {
        return $this->permissionRepos->updateRolePermissions($request);
    }
}
