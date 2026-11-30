<?php

namespace Database\Seeders\development;

use Illuminate\Database\Seeder;
use App\Models\Vessel;
use App\Models\Partner;

class ChangeVesselAndPartnerNameSeeder extends Seeder
{

    /**
     * Run the database seeds.
     * php artisan db:seed --class=Database\\Seeders\\development\\ChangeVesselAndPartnerNameSeeder
     */

    public function run()
    {
        $vesselNames = [
            "Ocean Voyager",
            "Sea Breeze",
            "Starry Night",
            "Wave Rider",
            "Nautical Dream",
            "Coral Explorer",
            "Aqua Adventure",
            "Mystic Tide",
            "Horizon Seeker",
            "Golden Gull",
            "Deep Blue",
            "Silver Lining",
            "Blue Horizon",
            "Wind Dancer",
            "Serenity Now",
            "Coral Queen",
            "Island Spirit",
            "Voyageur",
            "Aquatic Journey",
            "Seafarer’s Haven",
            "Pacific Pearl",
            "Sunset Cruiser",
            "Voyager’s Spirit",
            "Adventure Awaits",
            "Calypso Dream",
            "Oceanic Odyssey",
            "Gentle Waves",
            "Mystic Sea",
            "Regatta Belle",
            "Crystal Waters",
            "Nautical Bliss",
            "Sea Serpent",
            "Tranquil Shores",
            "Voyager's Light",
            "Pearl of the Ocean",
            "Freedom's Quest",
            "Skipper's Delight",
            "Ocean's Embrace",
            "Harbor Light",
            "Tidal Explorer",
            "Whimsical Wind",
            "Sailing Solstice",
            "Deepwater Spirit",
            "Island Escape",
            "Voyager's Heart",
            "Celestial Tide",
            "Aqua Mirage",
            "Journey's End",
            "Wave Whisperer",
            "Dreamweaver"
        ];

        $vessels = Vessel::all();
        $i = 0;
        foreach ($vessels as $vessel) {
            if (isset($vesselNames[$i])) {
                $vessel->name = $vesselNames[$i];
                $vessel->save();
            }
            $i += 1;
        }

        $partnerNames = [
            "Swift Transport Solutions",
            "Horizon Freight Services",
            "Reliable Haulers",
            "Velocity Logistics",
            "Global Cargo Carriers",
            "Expressway Logistics",
            "Rapid Transit Co.",
            "Blue Sky Shipping",
            "Pioneer Transport Group",
            "Atlas Freight Lines",
            "Secure Transport Systems",
            "Summit Shipping Solutions",
            "Horizon Movers",
            "Efficient Freight Forwarders",
            "Gateway Logistics",
            "All-Star Transport",
            "Silver Line Transport",
            "Turbo Freight Services",
            "Coastal Cargo Company",
            "Nexus Transport Solutions",
            "Peak Performance Transport",
            "Starline Logistics",
            "ProTrans Shipping",
            "Dynamic Freight Solutions",
            "Compass Transport Services",
            "NextGen Transport",
            "Urban Cargo Movers",
            "Alpha Freight Co.",
            "Prime Transport Solutions",
            "Trustworthy Haulers",
            "Elite Logistics Group",
            "United Freight Services",
            "Titan Transport Company",
            "Stellar Shipping Solutions",
            "Roadrunner Transport",
            "Infinity Logistics",
            "Apex Transport Services",
            "SwiftMove Logistics",
            "Direct Freight Solutions",
            "First Class Transport",
            "Efficient Movers Co.",
            "Heritage Haulers",
            "Blue Ribbon Transport",
            "Ultimate Shipping Co.",
            "Reliable Roadways",
            "KeyStone Transport",
            "Voyager Logistics",
            "Coastal Transport Group",
            "Legacy Freight Lines",
            "ClearPath Logistics",
            "Expedite Transport",
            "Centurion Cargo Services",
            "QuickShip Logistics",
            "Blue Water Freight",
            "Highway Express Transport",
            "Speedy Cargo Solutions",
            "Top Notch Transport",
            "Frontier Logistics",
            "RouteMaster Transport",
            "TrustLink Freight",
            "Global Reach Transport",
            "Epic Transport Solutions",
            "Star Freight Services",
            "Unity Logistics Co.",
            "Express Route Transport",
            "Odyssey Shipping",
            "Summit Freight Solutions",
            "Direct Connect Transport",
            "Silver Star Logistics",
            "Global Express Transport",
            "OnTime Freight Co.",
            "Next Level Transport",
            "Transport Wizards",
            "Eagle Eye Logistics",
            "Horizon Line Shipping",
            "Speedy Transport Solutions",
            "Landmark Freight Services",
            "Voyager Transport Group",
            "Route Logistics",
            "Precision Transport Solutions",
            "Urban Haulers",
            "Velocity Shipping Co.",
            "Red Line Freight",
            "Blue Horizon Transport",
            "Reliable Logistics Group",
            "Advanced Freight Solutions",
            "Rapid Road Transport",
            "Titan Cargo Services",
            "Summit Haulers",
            "Jetstream Logistics",
            "Crestline Transport",
            "Vanguard Freight Lines",
            "North Star Transport",
            "Elite Cargo Carriers",
            "Infinity Freight Services",
            "Atlas Transport Group",
            "Speedy Transit Solutions",
            "Direct Freight Movers",
            "True North Logistics",
            "Silver Lining Transport"
        ];

        $excludedPartnerNames = [
            "Công ty CP vận tải biển Hải Phòng",
            "Công ty TNHH Hàng Hải Miền Bắc",
            "Công ty Liên Doanh Tàu MSSC",
            "Công ty Marin Loading Ltd"
        ];

        $partners = Partner::all();
        $i = 0;
        foreach ($partners as $partner) {
            if (!in_array($partner->company_name, $excludedPartnerNames) && isset($partnerNames[$i])) {
                $partner->company_name = $partnerNames[$i];
                $partner->save();
            }
            $i += 1;
        }
    }
}
