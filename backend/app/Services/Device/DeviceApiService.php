<?php

namespace App\Services\Device;

use App\Repositories\Device\IDeviceRepository;
use Exception;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;

class DeviceApiService
{
    protected $url;
    const DEVICE_OFFLINE = 0;
    const DEVICE_ONLINE = 1;

    public function __construct(public IDeviceRepository $deviceRepository)
    {
        $this->deviceRepository = $deviceRepository;
        $this->url = config('app.device_api.base_url');
    }

    public function login($account, $password)
    {
        try {
            $client = new Client();
            $root = '/StandardApiAction_login.action';
            $response = $client->get($this->url . $root, [
                'query' => [
                    'account' => $account,
                    'password' => $password
                ]
            ]);
            if ($response->getStatusCode() == 200) {
                $body = $response->getBody();
                return json_decode($body);
            }
        } catch (Exception $e) {
            Log::error('login: ' . $e->getMessage());
            return null;
        }
    }

    private function logout($jSession)
    {
        try {
            $client = new Client();
            $root = '/StandardApiAction_logout.action';
            $response = $client->post($this->url . $root, [
                'form_params' => [
                    'jsession' => $jSession
                ]
            ]);
            if ($response->getStatusCode() == 200) {
                $body = $response->getBody();
                return json_decode($body);
            }
        } catch (Exception $e) {
            Log::error('logout: ' . $e->getMessage());
        }
        return null;
    }

    public function getDeviceStatus($deviceId)
    {
        $device = $this->deviceRepository->getSingleObject($deviceId)->first();
        $info = $this->login($device->account, $device->password);
        if (!$info) {
            return null;
        }
        try {
            $client = new Client();
            $root = '/StandardApiAction_getDeviceStatus.action';
            $response = $client->get($this->url . $root, [
                'query' => [
                    'jsession' => $info->jsession,
                    'devIdno' => $device->sn,
                    'toMap' => 1,
                    'driver' => 0,
                    'language' => 'en'
                ]
            ]);
            if ($response->getStatusCode() == 200) {
                $body = $response->getBody();
                $this->logout($info->jsession);
                return json_decode($body)->status[0];
            }
        } catch (Exception $e) {
            Log::error('getDeviceStatus: ' . $e->getMessage());
            return null;
        }
    }

    public function getDeviceInfo($deviceId)
    {
        $client = new Client();
        $device = $this->deviceRepository->getSingleObject($deviceId)->first();
        $info = $this->login($device->account, $device->password);
        if (!$info) {
            return null;
        }
        try {
            $root = '/StandardApiAction_getLoadDeviceInfo.action';
            $response = $client->get($this->url . $root, [
                'query' => [
                    'jsession' => $info->jsession,
                    'devIdno' => $device->sn,
                    'toMap' => 1,
                    'driver' => 0,
                    'language' => 'en'
                ]
            ]);
            if ($response->getStatusCode() == 200) {
                $body = $response->getBody();
                $this->logout($info->jsession);
                return json_decode($body);
            }
        } catch (Exception $e) {
            Log::error('getDeviceInfo: ' . $e->getMessage());
            return null;
        }
    }

    public function getDeviceOlStatus($deviceId)
    {
        $client = new Client();
        $device = $this->deviceRepository->getSingleObject($deviceId)->first();
        $info = $this->login($device->account, $device->password);
        if (!$info) {
            return null;
        }
        try {
            $root = '/StandardApiAction_getDeviceOlStatus.action';
            $response = $client->get($this->url . $root, [
                'query' => [
                    'jsession' => $info->jsession,
                    'devIdno' => $device->sn,
                    'toMap' => 1,
                    'driver' => 0,
                    'language' => 'en'
                ]
            ]);
            if ($response->getStatusCode() == 200) {
                $body = $response->getBody();
                $this->logout($info->jsession);
                return json_decode($body);
            }
        } catch (Exception $e) {
            Log::error('getDeviceInfo: ' . $e->getMessage());
            return null;
        }
    }
}
