<?php

namespace App\Http\Requests\DeviceOperation;

use App\Http\Requests\BaseRequest;

class DeviceOperationCreateRequest extends BaseRequest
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
            'display_name' => 'required|string|max:255|unique:device_operations,display_name',
            'device_id' => 'required|integer',
            'vessel_voyage_id' => 'required|integer',
            'barge_id' => 'required|integer',
            'operation_id' => 'required|integer',
            'date_start' => 'required|date',
            'date_end' => 'required|date',
        ];
    }
}