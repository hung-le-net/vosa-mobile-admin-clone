<?php

namespace Database\Seeders\development;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;


class AdminRolesAndPermissionsSeeder extends Seeder
{
    /**
     * Run this database seed
     * php artisan db:seed --class=Database\\Seeders\\development\\AdminRolesAndPermissionsSeeder
     */
    public function run(): void
    {
        $tables = ['permissions', 'roles', 'model_has_permissions', 'model_has_roles', 'role_has_permissions'];

        $permissionSuffixs = ['create', 'update', 'search', 'delete', 'getSingleObject', 'forceDelete', 'restore'];

        $modelsPath = app_path('Models');
        $modelFiles = File::allFiles($modelsPath);
        $models = [];
        foreach ($modelFiles as $modelFile) {
            $model = basename($modelFile, '.php');
            $excludedModels = [
                'BaseModel',
                'LanguageResource',
                'Translatable',
                'ILanguageResource',
                'ITranslatable',
                'LanguageResourceTrait',
                'TranslatableTrait'
            ];
            if (!in_array($model, $excludedModels)) {
                $models[] = $model;
            }
        }

        $permissionNames = [];
        foreach ($models as $model) {
            foreach ($permissionSuffixs as $permissionSuffix) {
                $permissionNames[] = "$model.$permissionSuffix";
                if (!Permission::where('name', "$model.$permissionSuffix")->exists()) {
                    Permission::upsert(['name' => "$model.$permissionSuffix", 'guard_name' => 'api'], ['name']);
                }
            }
        }

        $role = Role::findByName('admin', 'api');
        $role->syncPermissions($permissionNames);

        $user = User::where('username', 'dev0')->first();
        if ($user) {
            $user->role_id = $role->id;
            $user->fname = $user->fname ?: 'Lê';
            $user->lname = $user->lname ?: 'Dev Admin';
            $user->save();
            $user->syncRoles(['admin']);
        }
    }
}
