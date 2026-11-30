<?php

namespace App\Http\Requests\WVesselVoyage;

use App\Exceptions\Request\InvalidDatetimeInputException;
use App\Http\Requests\DefaultSearchRequest;

class WVesselVoyageSearchRequest extends DefaultSearchRequest
{
    /**
     * Available relations to retrieve
     * @var string[]
     */
    protected array $relations = [];

    protected array $fields = [
        'withs',
        'only_trashed',
        'voyage_no',
        'updated_date',
        'created_date',
        'vessel_id',
        'w_barge_name'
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
