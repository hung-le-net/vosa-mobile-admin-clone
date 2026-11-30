<?php

namespace App\Http\Requests\GoodUnit;

use App\Http\Requests\BaseRequest;

class GoodUnitUpdateRequest extends BaseRequest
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
            'good_id' => ['required', 'integer'],
            'unit_id' => ['required', 'integer'],
        ];
    }
}
