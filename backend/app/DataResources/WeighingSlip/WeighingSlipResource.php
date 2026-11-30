<?php

namespace App\DataResources\WeighingSlip;

use App\DataResources\BaseDataResource;
use App\DataResources\VoyageBarge\VoyageBargeResource;
use App\Helpers\Utils\DateHelper;
use App\Models\WeighingSlip;
use Carbon\Carbon;

class WeighingSlipResource extends BaseDataResource
{
    public $voyage_barge;
    public $vessel;
    public $ship_arrival_date;
    public $weighing_date;
    public $date_in;
    public $date_out;
    public $customer;
    public $good_name;
    public $customer_company_name;
    public $good_unit_id;
    public $created_at;
    public $schedule_bl_id;
    public $carPlate;
    public $warehouse_name;
    public $mooc_no;
    public $goodOwner;
    public $car_plate_mooc;
    public $time_in;
    public $time_out;
    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'transport_order_id',
        'ro',
        'bol',
        'weighing_date',
        'packaging_num',
        'packaging_weight',
        'slip_number',
        'car_plate',
        'netweight',
        'grossweight',
        'tareweight',
        'in_weight',
        'out_weight',
        'date_in',
        'date_out',
        'time_in',
        'time_out',
        'good_unit_id',
        'weighing_staff_id',
        'barge_id',
        'driver_name',
        'ship_arrival_date',
        'input_mode',
        'voyage_barge',
        'voyage_barge_id',
        'vessel',
        'good_name',
        'customer_id',
        'customer',
        'good_owner_id',
        'goodOwner',
        'customer_company_name',
        'vessel_barge_name',
        'created_at',
        'weighing_id',
        'warehouse_name',
        'note',
        'transport_schedule_id',
        'seal_number',
        'schedule_bl_id',
        'carPlate',
        'mooc_no',
        'car_plate_mooc',
        'warning',

        'allow_update',
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return WeighingSlip::class;
    }

    /**
     * Load data for output
     * @param WeighingSlip $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);
        $this->voyage_barge = new VoyageBargeResource($obj->voyageBarge);
        // $this->vessel = new VesselResource($obj->voyageBarge->vessel());
        $this->ship_arrival_date = DateHelper::parse($obj->ship_arrival_date);
        $this->weighing_date = DateHelper::parse($obj->weighing_date);
        $this->date_in = DateHelper::parseWithTime($obj->date_in);
        $this->date_out = DateHelper::parseWithTime($obj->date_out);
        $this->time_in = DateHelper::parseTime($obj->date_in);
        $this->time_out = DateHelper::parseTime($obj->date_out);
        $this->customer = $obj->customer;
        $this->goodOwner = $obj->goodOwner;
        $this->good_name = $obj->good->name;
        if ($obj->customer != null) {
            $this->customer_company_name = $obj->customer->company_name;
        }
        $this->good_unit_id = $obj->good_unit_id;
        $this->created_at = Carbon::parse($obj->created_at)->format('H:i:s d-m-Y');
        $this->schedule_bl_id = $obj->schedule_bl_id;
        if (in_array('carPlate', $this->fields)) {
            $this->withField('carPlate');
            $this->carPlate = $obj->carPlate;
        }
        $this->warehouse_name = $obj->warehouse_name;
        $this->mooc_no = $obj->mooc_no;
        $this->car_plate_mooc = $obj->car_plate . ' / ' . $obj->mooc_no;

        $this->allow_update = $this->getAllowUpdate($obj->voyageBarge);
    }

    private function getAllowUpdate($voyageBarge)
    {
        $schedule = $voyageBarge->transportSchedule;
        $allowUpdate = $schedule->allow_update_ws_time;
        $dateFinish = Carbon::parse($schedule->date_finish);
        $dateNow = Carbon::now();

        $diff = $dateNow->diffInMinutes($dateFinish);
        return $diff <= $allowUpdate * 60;
    }
}
