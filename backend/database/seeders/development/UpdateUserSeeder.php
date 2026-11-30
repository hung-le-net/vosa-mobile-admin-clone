<?php

namespace Database\Seeders\development;

use Illuminate\Database\Seeder;
use App\Models\User;

class UpdateUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $roleIds = \Spatie\Permission\Models\Role::where('guard_name', 'api')
            ->pluck('id', 'name');

        $updates = [
            'admin_user' => [
                'gender' => 'male',
                'birthday' => '1980-01-01',
                'avatar' => 'admin-avatar.png',
                'role_id' => $roleIds['admin'] ?? 1,
            ],
            'operator_user' => [
                'gender' => 'female',
                'birthday' => '1990-05-15',
                'avatar' => 'operator-avatar.png',
                'role_id' => $roleIds['operator'] ?? 2,
            ],
            'ceo_user' => [
                'gender' => 'male',
                'birthday' => '1975-07-30',
                'avatar' => 'ceo-avatar.png',
                'role_id' => $roleIds['ceo'] ?? 3,
            ],
            'weighing_staff_user' => [
                'gender' => 'male',
                'birthday' => '1985-12-25',
                'avatar' => 'weighing-staff-avatar.png',
                'role_id' => $roleIds['weighing_staff'] ?? 4,
            ],
            'client_user' => [
                'gender' => 'male',
                'birthday' => '1992-11-11',
                'avatar' => 'client-avatar.png',
                'role_id' => $roleIds['client'] ?? 5,
            ],
        ];

        foreach ($updates as $username => $attributes) {
            $user = User::where('username', $username)->first();
            if ($user) {
                $user->update($attributes);
            }
        }
    }
}
