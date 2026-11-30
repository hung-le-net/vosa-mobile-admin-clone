<?php

namespace Database\Seeders\development;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Staff;
use App\Helpers\Enums\WeighingStaffPermissionEnum;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class WeighingStaffSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * php artisan db:seed --class=Database\\Seeders\\development\\WeighingStaffSeeder
     *
     */
    public function run(): void
    {
        $weighingStaffs = [
            [
                'username' => 'wstaff01',
                'email' => 'wstaff01@example.com',
                'password' => Hash::make(md5('password')),
                'role' => 'weighing_staff',
                'staff_data' => [
                    'fname' => 'John',
                    'lname' => 'Doe',
                    'gender' => 'male',
                    'department_id' => 1,
                    'job_title' => 'Weighing Staff',
                    'phone' => '123456789',
                    'address' => '123 Main St',
                    'birthday' => '1990-01-01',
                    'image' => 'default.jpg',
                ]
            ],
            [
                'username' => 'wstaff02',
                'email' => 'wstaff02@example.com',
                'password' => Hash::make(md5('password')),
                'role' => 'weighing_staff',
                'staff_data' => [
                    'fname' => 'Jane',
                    'lname' => 'Smith',
                    'gender' => 'female',
                    'department_id' => 2,
                    'job_title' => 'Weighing Staff',
                    'phone' => '987654321',
                    'address' => '456 Elm St',
                    'birthday' => '1985-05-15',
                    'image' => 'default.jpg',
                ]
            ],
            [
                'username' => 'wstaff03',
                'email' => 'wstaff03@example.com',
                'password' => Hash::make(md5('password')),
                'role' => 'weighing_staff',
                'staff_data' => [
                    'fname' => 'Bruce',
                    'lname' => 'Willi',
                    'gender' => 'female',
                    'department_id' => 2,
                    'job_title' => 'Weighing Staff',
                    'phone' => '987654321',
                    'address' => '456 Elm St',
                    'birthday' => '1985-05-15',
                    'image' => 'default.jpg',
                ]
            ],
            [
                'username' => 'wstaff04',
                'email' => 'wstaff04@example.com',
                'password' => Hash::make(md5('password')),
                'role' => 'weighing_staff',
                'staff_data' => [
                    'fname' => 'John',
                    'lname' => 'Cena',
                    'gender' => 'female',
                    'department_id' => 2,
                    'job_title' => 'Weighing Staff',
                    'phone' => '987654321',
                    'address' => '456 Elm St',
                    'birthday' => '1985-05-15',
                    'image' => 'default.jpg',
                ]
            ],
            [
                'username' => 'wstaff05',
                'email' => 'wstaff05@example.com',
                'password' => Hash::make(md5('password')),
                'role' => 'weighing_staff',
                'staff_data' => [
                    'fname' => 'Will',
                    'lname' => 'Smith',
                    'gender' => 'female',
                    'department_id' => 2,
                    'job_title' => 'Weighing Staff',
                    'phone' => '987654321',
                    'address' => '456 Elm St',
                    'birthday' => '1985-05-15',
                    'image' => 'default.jpg',
                ]
            ]
        ];

        $weighingStaffPermissions = WeighingStaffPermissionEnum::getConstants();
        $role = Role::firstOrCreate(['name' => 'weighing_staff', 'guard_name' => 'api']);
        $role->permissions()->detach();
        foreach ($weighingStaffPermissions as $permission) {
            $permissionInstance = Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'api']);
            $role->givePermissionTo($permissionInstance); // Assign each permission to the role
        }
        foreach ($weighingStaffs as $userData) {
            $staff = Staff::updateOrCreate(
                ['fname' => $userData['staff_data']['fname'], 'lname' => $userData['staff_data']['lname']],
                $userData['staff_data']
            );
            $user = User::updateOrCreate(
                ['username' => $userData['username']], // Look for a match by username only
                [
                    'email' => $userData['email'],
                    'password' => $userData['password'],
                    'fname' => $userData['staff_data']['fname'],
                    'lname' => $userData['staff_data']['lname'],
                    'phone' => $userData['staff_data']['phone'],
                    'address' => $userData['staff_data']['address'],
                    'role_id' => $role->id,
                    'enable' => 1,
                ]
            );
            $user->staff_id = $staff->id;
            $user->save();
            $user->syncRoles([$userData['role']]);
        }
    }
}
