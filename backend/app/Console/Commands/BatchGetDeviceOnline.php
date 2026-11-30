<?php

namespace App\Console\Commands;

use App\Helpers\NotificationHelper;
use App\Models\DevicePosition;
use App\Repositories\Device\DeviceRepository;
use App\Services\Device\DeviceApiService;
use Berkayk\OneSignal\OneSignalFacade;
use Berkayk\OneSignal\OneSignalServiceProvider;
use Illuminate\Console\Command;
use Mail;
use Notification;
use NotificationChannels\OneSignal\OneSignalChannel;
use NotificationChannels\OneSignal\OneSignalPayloadFactory;

class BatchGetDeviceOnline extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'check_device:batch';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Batch notification device if disconnect';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->checkDeviceOnline();
        $devicesPos = DevicePosition::where('status', 'Type1')->get();
        $apiService = new DeviceApiService(new DeviceRepository());
        $emails = explode(',', config('app.email_admin'));

        foreach ($devicesPos as $position) {
            $device = $position->device;
            $response = $apiService->getDeviceOlStatus($device->id);
            $body = json_decode(json_encode($response), true);

            if ($body['onlines'][0]['online'] == DeviceApiService::DEVICE_OFFLINE) {
                $message = $device->name . ' đã ngắt kết nối';
                OneSignalFacade::sendNotificationToAll($message);
                foreach ($emails as $email) {
                    $subject = 'THÔNG BÁO THIẾT BỊ';
                    Mail::raw($message, function ($message) use ($email, $subject) {
                        $message->to($email)
                            ->subject($subject);
                    });
                }
                DevicePosition::where('id', $position->id)->update([
                    'status' => 'Type2',
                ]);
            }
        }
    }

    private function checkDeviceOnline()
    {
        $devicesPos = DevicePosition::where('status', 'Type2')->get();
        $apiService = new DeviceApiService(new DeviceRepository());

        foreach ($devicesPos as $position) {
            $device = $position->device;
            $response = $apiService->getDeviceOlStatus($device->id);
            $body = json_decode(json_encode($response), associative: true);

            if ($body['onlines'][0]['online'] == DeviceApiService::DEVICE_ONLINE) {
                DevicePosition::where('id', $position->id)->update([
                    'status' => 'Type1',
                ]);
            }
        }
    }
}
