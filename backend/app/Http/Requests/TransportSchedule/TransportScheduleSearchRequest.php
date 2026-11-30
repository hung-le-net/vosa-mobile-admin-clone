<?php

namespace App\Http\Requests\TransportSchedule;

use App\Exceptions\Request\InvalidDatetimeInputException;
use App\Http\Requests\DefaultSearchRequest;

class TransportScheduleSearchRequest extends DefaultSearchRequest
{
    /**
     * Available relations to retrieve
     * @var string[]
     */
    protected array $relations = [
        'port',
        'schedule_bl',
        'device',
        'device_operation',
        'vessel_voyage',
        'from_date',
        'to_date',
    ];

    protected array $fields = [
        'withs',
        'only_trashed',
        'vessel_name',
        'vessel_id',
        'barge_name',
        'name',
        'good_direction',
        'status',
        'status_process',
        'transport_schedule_uid',
        'id'
    ];

    /**
     * Overwrite this function to prepare or convert data before validating
     * @return void
     * @throws InvalidDatetimeInputException
     */
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
    }

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return parent::authorize();
    }

    /**
     * @return string[]
     */
    public function attributes(): array
    {
        return parent::attributes();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return parent::rules();
    }
}
