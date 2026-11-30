<?
namespace App\Helpers;

use Berkayk\OneSignal\OneSignalFacade;

class NotificationHelper
{
    public static function sendNotification($message)
    {
        return OneSignalFacade::sendNotificationToAll($message);
    }

    public static function sendNotificationUser($message, $userId)
    {
        return OneSignalFacade::sendNotificationToUser($message, $userId);
    }
}
