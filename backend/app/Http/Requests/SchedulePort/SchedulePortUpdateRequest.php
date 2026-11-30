<?php

namespace App\Http\Requests\SchedulePort;

use App\Http\Requests\BaseRequest;

class SchedulePortUpdateRequest extends BaseRequest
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
        $portId = $this->route('id');
        $scheduleBlId = $this->input('schedule_bl_id') ?? $this->getScheduleBlFromPort($portId);

        return [
            'location_id' => 'sometimes|required|integer|exists:locations,id|unique:schedule_ports,location_id,' . $portId . ',id,schedule_bl_id,' . $scheduleBlId,
            'reg_quantity' => 'sometimes|required|numeric|min:0',
        ];
    }

    /**
     * Get schedule_bl_id from existing port
     */
    private function getScheduleBlFromPort($portId)
    {
        if (!$portId) return null;

        $port = \App\Models\SchedulePort::find($portId);
        return $port ? $port->schedule_bl_id : null;
    }
}
