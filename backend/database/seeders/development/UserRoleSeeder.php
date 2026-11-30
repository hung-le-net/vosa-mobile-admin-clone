<?php

namespace Database\Seeders\development;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserRoleSeeder extends Seeder
{
    /**
     * Run this database seeds:
     * php artisan db:seed --class=Database\\Seeders\\development\\UserRoleSeeder

     */
    public function run()
    {
        $users = [
            [
                'username' => 'admin',
                'email' => 'admin.qn@vosa.com.vn',
                'email_to_send' => 'noreply-qn@vosa.com.vn',
                'fname' => 'Nguyễn',
                'lname' => 'Quản Trị',
                'phone' => '0912345601',
                'address' => 'Cảng Cái Lân, Bãi Cháy, Hạ Long, Quảng Ninh',
                'password' => Hash::make(md5('Admin@123')),
                'enable' => 1,
                'role' => 'admin',
            ],
            [
                'username' => 'admin_user',
                'email' => 'admin@example.com',
                'email_to_send' => 'forwarding@vosaquangninh.com.vn',
                'fname' => 'Trần',
                'lname' => 'Admin VOSA',
                'phone' => '0912345602',
                'address' => 'Số 1 Bãi Cháy, Hạ Long, Quảng Ninh',
                'password' => Hash::make(md5('password')),
                'enable' => 1,
                'role' => 'admin',
            ],
            [
                'username' => 'manager01',
                'email' => 'manager01@vosa-qn.vn',
                'fname' => 'Trần',
                'lname' => 'Minh Đức',
                'phone' => '0912345603',
                'address' => 'Kho Cái Lân, Hạ Long, Quảng Ninh',
                'password' => Hash::make(md5('Manager@123')),
                'enable' => 1,
                'role' => 'warehouse_manager',
            ],
            [
                'username' => 'manager02',
                'email' => 'manager02@vosa-qn.vn',
                'fname' => 'Lê',
                'lname' => 'Thị Hương',
                'phone' => '0912345604',
                'address' => 'Kho ngoại quan Móng Cái, Quảng Ninh',
                'password' => Hash::make(md5('Manager@123')),
                'enable' => 1,
                'role' => 'warehouse_manager',
            ],
            [
                'username' => 'staff',
                'email' => 'staff@vosa-qn.vn',
                'fname' => 'Phạm',
                'lname' => 'Văn Kho',
                'phone' => '0912345605',
                'address' => 'Kho Cái Lân, Hạ Long, Quảng Ninh',
                'password' => Hash::make(md5('Staff@123')),
                'enable' => 1,
                'role' => 'warehouse_staff',
            ],
            [
                'username' => 'w_staff01',
                'email' => 'wstaff.kho01@vosa-qn.vn',
                'fname' => 'Hoàng',
                'lname' => 'Quốc Bảo',
                'phone' => '0912345606',
                'address' => 'Kho Hòn Gai, Hạ Long, Quảng Ninh',
                'password' => Hash::make(md5('Staff@123')),
                'enable' => 1,
                'role' => 'warehouse_staff',
            ],
            [
                'username' => 'w_staff02',
                'email' => 'wstaff.kho02@vosa-qn.vn',
                'fname' => 'Vũ',
                'lname' => 'Thị Lan',
                'phone' => '0912345607',
                'address' => 'Kho Hải Hà, Quảng Ninh',
                'password' => Hash::make(md5('Staff@123')),
                'enable' => 0,
                'role' => 'warehouse_staff',
            ],
            [
                'username' => 'operator_user',
                'email' => 'operator@example.com',
                'fname' => 'Nguyễn',
                'lname' => 'Điều Hành',
                'phone' => '0912345608',
                'address' => 'Cảng Quảng Ninh',
                'password' => Hash::make(md5('password')),
                'enable' => 1,
                'role' => 'operator',
            ],
            [
                'username' => 'ceo_user',
                'email' => 'ceo@example.com',
                'fname' => 'Đỗ',
                'lname' => 'Giám Đốc',
                'phone' => '0912345609',
                'address' => 'Văn phòng VOSA Quảng Ninh',
                'password' => Hash::make(md5('password')),
                'enable' => 1,
                'role' => 'ceo',
            ],
            [
                'username' => 'weighing_staff_user',
                'email' => 'weighingstaff@example.com',
                'fname' => 'Bùi',
                'lname' => 'Văn Cân',
                'phone' => '0912345610',
                'address' => 'Trạm cân Cái Lân',
                'password' => Hash::make(md5('password')),
                'enable' => 1,
                'role' => 'weighing_staff',
            ],
            [
                'username' => 'client_user',
                'email' => 'client@example.com',
                'fname' => 'Phạm',
                'lname' => 'Khách Hàng',
                'phone' => '0912345611',
                'address' => 'KCN Cái Lân, Quảng Ninh',
                'password' => Hash::make(md5('password')),
                'enable' => 1,
                'role' => 'client',
            ],
        ];

        foreach ($users as $userData) {
            $role = Role::firstOrCreate([
                'name' => $userData['role'],
                'guard_name' => 'api',
            ]);
            $user = User::updateOrCreate(
                ['username' => $userData['username']],
                [
                    'email' => $userData['email'],
                    'email_to_send' => $userData['email_to_send'] ?? null,
                    'fname' => $userData['fname'],
                    'lname' => $userData['lname'],
                    'phone' => $userData['phone'],
                    'address' => $userData['address'],
                    'password' => $userData['password'],
                    'enable' => $userData['enable'],
                    'role_id' => $role->id,
                ]
            );

            $user->syncRoles([$role->name]);
        }

        // Assign consistent roles to dev1..dev9 so user list filtering/pagination (25+ users) works cleanly
        $extraRoleMap = [
            1 => 'warehouse_manager',
            2 => 'warehouse_staff',
            3 => 'warehouse_staff',
            4 => 'weighing_staff',
            5 => 'operator',
            6 => 'ceo',
            7 => 'client',
            8 => 'warehouse_staff',
            9 => 'warehouse_manager',
        ];
        foreach ($extraRoleMap as $idx => $roleName) {
            $devUser = User::where('username', "dev$idx")->first();
            $role = Role::where('name', $roleName)->where('guard_name', 'api')->first();
            if ($devUser && $role) {
                $devUser->update([
                    'fname' => $devUser->fname ?: 'Nhân sự',
                    'lname' => $devUser->lname ?: "VOSA $idx",
                    'phone' => $devUser->phone ?: '098800010' . $idx,
                    'address' => $devUser->address ?: 'Kho Cảng VOSA Quảng Ninh',
                    'role_id' => $role->id,
                    'enable' => $idx === 8 ? 0 : 1,
                ]);
                $devUser->syncRoles([$role->name]);
            }
        }
    }
}