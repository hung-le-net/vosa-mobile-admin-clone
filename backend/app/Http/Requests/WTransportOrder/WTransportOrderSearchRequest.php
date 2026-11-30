<?php

namespace App\Http\Requests\WTransportOrder;

use App\Exceptions\Request\InvalidDatetimeInputException;
use App\Http\Requests\DefaultSearchRequest;

class WTransportOrderSearchRequest extends DefaultSearchRequest
{
    /**
     * Available relations to retrieve
     * @var string[]
     */
    protected array $relations = ['wTransportOrderImportDetails', 'wTransportOrderExportDetails'];

    protected array $fields = [
        'withs',
        'only_trashed',
        'state',
        'good_direction',
        'order_code',
        'warehouse_name',
        'vessel_voyage_no',
        'partner_name',
        'id',
        'wTransportOrderImportDetails',
        'wTransportOrderExportDetails',
        'vessel_id',
        'is_change',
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
