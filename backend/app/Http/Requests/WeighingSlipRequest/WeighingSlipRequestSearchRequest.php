<?php

namespace App\Http\Requests\WeighingSlipRequest;

use App\Http\Requests\DefaultSearchRequest;

class WeighingSlipRequestSearchRequest extends DefaultSearchRequest
{
    /**
     * Available relations to retrieve
     * @var string[]
     */
    protected array $relations = ['weighingSlip', 'creator', 'approver', 'weighingSlipSplits'];

    protected array $fields = [
        'withs',
        'only_trashed',
        'request_type',
        'weighing_slip_id',
        'status',
        'created_by',
        'slip_number',
    ];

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
