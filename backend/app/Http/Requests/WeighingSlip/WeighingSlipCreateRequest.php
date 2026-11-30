<?php

namespace App\Http\Requests\WeighingSlip;

use App\Http\Requests\BaseRequest;
use App\Models\VoyageBarge;

class WeighingSlipCreateRequest extends BaseRequest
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
            'slip_number' => [
                'required',
                'string',
                'max:255',
                function ($attribute, $value, $fail) {
                    $voyageBargeId = $this->input('voyage_barge_id');

                    if (!$voyageBargeId) {
                        return $fail('Voyage barge ID is required.');
                    }

                    // Lấy transport_schedule_id từ voyage_barge
                    $voyageBarge = VoyageBarge::with(['transportSchedule.voyageBarges.weighingSlips'])
                        ->find($voyageBargeId);
                    if (!$voyageBarge) {
                        return $fail('Invalid voyage barge ID.');
                    }

                    // Kiểm tra slip_number đã tồn tại trong transport_schedule này chưa
                    $exists = $voyageBarge->transportSchedule
                        ->voyageBarges
                        ->flatMap(fn($barge) => $barge->weighingSlips)
                        ->contains('slip_number', $value);

                    if ($exists) {
                        $fail("Số phiếu cân đã tồn tại trong kế hoạch này");
                    }
                },
            ],
            'voyage_barge_id' => 'required|exists:voyage_barges,id',
        ];
    }
}
