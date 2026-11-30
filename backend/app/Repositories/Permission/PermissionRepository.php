<?php

namespace App\Repositories\Permission;

use App\Exceptions\DB\CannotSaveToDBException;
use App\Exceptions\DB\IdIsNotProvidedException;
use App\Helpers\Common\MetaInfo;
use App\Models\Permission;
use App\Repositories\BaseRepository;
use App\Exceptions\DB\RecordIsNotFoundException as DBRecordIsNotFoundException;
use Illuminate\Support\Facades\DB;

use function PHPSTORM_META\map;

// use function Spatie\SslCertificate\starts_with;

class PermissionRepository extends BaseRepository implements IPermissionRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    function getRepositoryModelClass(): string
    {
        return Permission::class;
    }

    public function findBySlug($slug): Permission | null
    {
        return Permission::query()->where('slug', $slug)->first();
    }

    public function getAllPermissionsByRole($request)
    {
        $page = $request['pagination']['page'] ?? 1;
        $perPage = $request['pagination']['per_page'] ?? 20;
        $offset = ($page - 1) * $perPage;
        $filters = $request['filters'] ?? [];
        $sort = $request['sort']['type'] ?? 'asc';
        $query = DB::table('permissions as p')
            ->select([
                'p.id as permission_id',
                'p.name as permission_name',
                DB::raw("MAX(CASE WHEN r.id = 1 THEN 1 ELSE 0 END) as 'admin'"), // admin
                DB::raw("MAX(CASE WHEN r.id = 2 THEN 1 ELSE 0 END) as 'operator'"), // operator
                DB::raw("MAX(CASE WHEN r.id = 3 THEN 1 ELSE 0 END) as 'ceo'"), // ceo
                DB::raw("MAX(CASE WHEN r.id = 4 THEN 1 ELSE 0 END) as 'weighing_staff'"), // weighing_staff
                DB::raw("MAX(CASE WHEN r.id = 5 THEN 1 ELSE 0 END) as 'client'"),  // client
                DB::raw("MAX(CASE WHEN r.id = 6 THEN 1 ELSE 0 END) as 'warehouse_manager'"),  // warehouse_manager
                DB::raw("MAX(CASE WHEN r.id = 7 THEN 1 ELSE 0 END) as 'warehouse_staff'")  // warehouse_staff
            ])
            ->leftJoin('role_has_permissions as rhp', 'p.id', '=', 'rhp.permission_id')
            ->leftJoin('roles as r', 'rhp.role_id', '=', 'r.id')
            ->groupBy('p.id', 'p.name');
        if (!empty($filters)) {
            foreach ($filters as $key => $value) {
                if ($key === 'permission_name' && !is_null($value)) {
                    $query->where('p.name', 'LIKE', '%' . $value . '%');
                }
            }
        }
        $total = $query->get()->count();
        $query->orderBy('p.id', $sort);
        $result = $query
            ->skip($offset)
            ->take($perPage)
            ->get();

        $roles = DB::table('roles')->get();
        $totalPermissions = DB::table('permissions')->count();

        $resultCount = $roles->map(function ($role) use ($totalPermissions) {
            $assignedPermissionsCount = DB::table('role_has_permissions')
                ->where('role_id', $role->id)
                ->count();

            return [
                $role->name => $assignedPermissionsCount === $totalPermissions, // true nếu đủ, false nếu không
            ];
        });

        // dd($resultCount);
        return [
            'data' => [
                'result' => $result,
                'pagination' => [
                    'page' => $page,
                    'per_page' => $perPage,
                    'total' => $total,
                ],
                'all' => $resultCount
            ],
        ];
    }

    public function updateRolePermissions($request)
    {
        try {
            $permissions = $request->all();
            if ($permissions['all']) {
                if ($permissions['status'] === true) {
                    $roleId = $permissions['role_id'];

                    $assignedPermissions = DB::table('role_has_permissions')
                        ->where('role_id', $roleId)
                        ->pluck('permission_id');

                    $unassignedPermissions = DB::table('permissions')
                        ->whereNotIn('id', $assignedPermissions)
                        ->pluck('id');

                    $insertData = $unassignedPermissions->map(function ($permissionId) use ($roleId) {
                        return [
                            'role_id' => (int)$roleId,
                            'permission_id' => (int)$permissionId,
                        ];
                    })->toArray();

                    DB::table('role_has_permissions')->insert($insertData);
                    return true;
                } else {
                    DB::table('role_has_permissions')->where('role_id', $permissions['role_id'])->delete();
                    return true;
                }
            } else {
                $deletePermissions = array_filter($permissions['listUpdate'], function ($item) {
                    return $item['status'] === false;
                });

                $createPermissions = array_filter($permissions['listUpdate'], function ($item) {
                    return $item['status'] === true;
                });

                if (!empty($deletePermissions)) {
                    foreach ($deletePermissions as $permission) {
                        DB::table('role_has_permissions')->where('permission_id', $permission['permission_id'])
                            ->where('role_id', $permission['role_id'])->delete();
                    }
                }

                if (!empty($createPermissions)) {
                    foreach ($createPermissions as $permission) {
                        DB::table('role_has_permissions')->insert([
                            'permission_id' => $permission['permission_id'],
                            'role_id' => $permission['role_id'],
                            // 'created_by' => MetaInfo::getUserId(),
                        ]);
                    }
                }

                return true;
            }
        } catch (\Exception $e) {
            throw new DBRecordIsNotFoundException();
        }
    }
}
