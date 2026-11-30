<?
namespace App\Helpers;

class VoyageBargesStatusColorHelper
{
    public static function getColorByStatus($status)
    {
        $colors = [
            'Destination port- Commencing' => '#ffff00',
            'Destination port- Finished' => '#a9d08e',
            'Destination port- Arrived' => '#f8cbad',
            'Transporting to Destination port' => '#9bc2e6',
        ];

        return $colors[$status] ?? '#ffffff';
    }
}
