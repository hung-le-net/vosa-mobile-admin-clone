<?php

namespace App\Http\Requests\WWeighingSlip;

use App\Exceptions\Request\InvalidDatetimeInputException;
use App\Http\Requests\DefaultSearchRequest;

class WWeighingSlipSearchRequest extends DefaultSearchRequest
{
    /**
     * Available relations to retrieve
     * @var string[]
     */
    protected array $relations = [
        'good',
        'wVesselVoyage',
        'ownerGood',
        'partner',
        'warehouse',
        'goodQuality',
        'goodUnit',
        'subSlips',
        'packagingUnit',
        'wWeighing',
        'wStaff',
        'wBarge',
        'undergroundWarehouse'
    ];

    protected array $fields = [
        'withs',
        'only_trashed',
        'slip_number',
        'car_plate',
        'ro',
        'declaration_number',
        'w_transport_order_id',
        'warehouse_id',
        'good_id',
        'w_vessel_voyage_id',
        'owner_good_id',
        'good_direction',
        'time_range',
        'input_mode',
        'partner_id',
        'partner',
        'ownerGood',
        'wVesselVoyage',
        'warehouse',
        'goodQuality',
        'goodUnit',
        'packagingUnit',
        'vessel_id',
        'undergroundWarehouse',
        'vessel_voyage_num',
        'keyword'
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
