<?php

namespace App\Http\Requests\TransportSchedule;

use App\Http\Requests\BaseRequest;

class TransportScheduleCreateRequest extends BaseRequest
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
        return [];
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
