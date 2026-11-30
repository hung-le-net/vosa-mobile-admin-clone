<?php

namespace Database\Seeders\development;

use Illuminate\Database\Seeder;
use App\Models\Department;

class DepartmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create sample departments
        Department::firstOrCreate([
            'name' => 'Nhân sự',
            'manager_id' => 1,
        ]);

        Department::firstOrCreate([
            'name' => 'Kỹ thuật',
            'manager_id' => 2,
        ]);

        Department::firstOrCreate([
            'name' => 'Kinh doanh',
            'manager_id' => 3,
        ]);

        Department::firstOrCreate([
            'name' => 'Giám đốc',
            'manager_id' => 3,
        ]);
    }
}
