<?php

namespace App\DataResources\Barge;

use App\DataResources\BaseDataResource;
use App\Models\Barge;
use App\DataResources\BargeStatus\BargeStatusResource;

class BargeResource extends BaseDataResource
{
    public $status;
    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'name',
        'image',
        'identify_number',
        'tonnage',
        'barge_status_id',
        'status',
        'created_at',
        'created_by',
        'delete',
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return Barge::class;
    }

    /**
     * Load data for output
     * @param Barge $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);

        if (in_array('status', $this->fields)) {
            $this->withField('status');
            $this->status = new BargeStatusResource($obj->status);
        }
        if ($obj->bargeVoyage->count()) {
            $this->delete = true;
        }
    }
}
