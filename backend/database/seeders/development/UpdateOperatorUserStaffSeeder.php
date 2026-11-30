<?php

namespace Database\Seeders\development;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Staff;
use App\Models\User;

class UpdateOperatorUserStaffSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * php artisan db:seed --class=Database\\Seeders\\development\\UpdateOperatorUserStaffSeeder
     */
    public function run(): void
    {
        // Find the user with the username 'operator_user'
        $user = User::where('username', 'operator_user')->first();

        if ($user) {
            // Update the user data
            $staffData =  [
                'fname' => 'Doan',
                'lname' => 'Trang',
                'gender' => 'female',
                'department_id' => 2,
                'job_title' => 'Operator Staff',
                'phone' => '987654321',
                'address' => '456 Elm St',
                'birthday' => '1985-05-15',
                'image' => 'default.jpg',
            ];
            $staff = Staff::updateOrCreate(
                $staffData,
            );
            $user->staff_id = $staff->id;
            $user->save();

            echo "User with username 'operator_user' has been updated.\n";
        } else {
            echo "User with username 'operator_user' not found.\n";
        }
    }
}
