<?php

namespace App\DataResources\Shift;

use App\DataResources\BaseDataResource;
use App\Helpers\Utils\DateHelper;
use App\Models\Shift;

class ShiftResource extends BaseDataResource
{
    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'name',
        'from_time',
        'to_time',
        'delete',
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return Shift::class;
    }

    /**
     * Load data for output
     * @param Shift $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);
        $this->from_time = DateHelper::parseTime($obj->from_time);
        $this->to_time = DateHelper::parseTime($obj->to_time);
        if ($obj->transportScheduleDetail->count()) {
            $this->delete = true;
        }
    }
}
