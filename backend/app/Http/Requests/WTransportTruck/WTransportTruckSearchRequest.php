<?php

namespace App\Http\Requests\WTransportTruck;

use App\Exceptions\Request\InvalidDatetimeInputException;
use App\Http\Requests\DefaultSearchRequest;

class WTransportTruckSearchRequest extends DefaultSearchRequest
{
    /**
     * Available relations to retrieve
     * @var string[]
     */
    protected array $relations = ['transportOrder', 'wTransportOrder', 'w_transport_order'];

    protected array $fields = [
        'withs',
        'only_trashed',
        'car_plate',
        'mooc_no',
        'driver_name',
        'driver_id',
        'driver_phone',
        'w_transport_order_id',
        'w_vessel_voyage_id',
        'operator_status',
        'available_pickup',
        'partner_name',
        'order_state',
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
