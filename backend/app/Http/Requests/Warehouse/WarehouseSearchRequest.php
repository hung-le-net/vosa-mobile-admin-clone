<?php

namespace App\Http\Requests\Warehouse;

use App\Exceptions\Request\InvalidDatetimeInputException;
use App\Http\Requests\DefaultSearchRequest;

class WarehouseSearchRequest extends DefaultSearchRequest
{
    /**
     * Available relations to retrieve
     * @var string[]
     */
    protected array $relations = ['unit'];

    protected array $fields = [
        'withs',
        'only_trashed',
        'name',
        'unit',
        'owner_name',
        'inventory_available'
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
