<?php

namespace Database\Seeders\development;

use Illuminate\Database\Seeder;
use App\Models\Vessel;
use App\Models\Partner;

class VesselSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $shipOwners = Partner::where('type', 'ship_owner')->get();

        if ($shipOwners->isEmpty()) {
            $this->command->info('No ship owners found. Please seed partners with type ship_owner first.');
            return;
        }

        $ownerIds = $shipOwners->pluck('id')->values();
        $vessels = [
            ['name' => 'MV PACIFIC HARMONY', 'tonnage' => 32500.0, 'owner_id' => $ownerIds[0 % $ownerIds->count()]],
            ['name' => 'MV OCEAN STAR', 'tonnage' => 45000.0, 'owner_id' => $ownerIds[1 % $ownerIds->count()]],
            ['name' => 'MV GOLDEN DRAGON', 'tonnage' => 28000.0, 'owner_id' => $ownerIds[2 % $ownerIds->count()]],
            ['name' => 'MV VOSA PIONEER', 'tonnage' => 38000.0, 'owner_id' => $ownerIds[0 % $ownerIds->count()]],
            ['name' => 'MV QUANG NINH STAR', 'tonnage' => 22000.0, 'owner_id' => $ownerIds[1 % $ownerIds->count()]],
        ];

        foreach ($vessels as $vessel) {
            Vessel::updateOrCreate(
                ['name' => $vessel['name']],
                $vessel
            );
        }
    }
}
