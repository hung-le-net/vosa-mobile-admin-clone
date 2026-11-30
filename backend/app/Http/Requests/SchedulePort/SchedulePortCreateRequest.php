<?php

namespace App\Http\Requests\SchedulePort;

use App\Http\Requests\BaseRequest;

class SchedulePortCreateRequest extends BaseRequest
{
    /**
     * Available relations to retrieve
     * @var string[]
     */
    protected array $relations = [];

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'schedule_bl_id' => 'required|integer|exists:schedule_bls,id',
            'location_id' => 'required|integer|exists:locations,id|unique:schedule_ports,location_id,NULL,id,schedule_bl_id,' . $this->input('schedule_bl_id'),
            'reg_quantity' => 'required|numeric|min:0',
        ];
    }

    /**
     * Overwrite this function to prepare or convert data before validating
     * @return void
     * @throws \App\Exceptions\Request\InvalidDatetimeInputException
     */
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
    }
}
