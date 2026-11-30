<?php

namespace App\Http\Requests\Unit;

use App\Http\Requests\BaseRequest;

class UnitUpdateRequest extends BaseRequest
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
            'name' => 'required|string|max:255',
            'unit_conversion_ratio' => 'required|numeric',
            'parent_id' => 'nullable|exists:units,id',
        ];
    }
}