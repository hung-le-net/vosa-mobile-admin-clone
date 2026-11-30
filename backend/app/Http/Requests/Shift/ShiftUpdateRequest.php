<?php

namespace App\Http\Requests\Shift;

use App\Http\Requests\BaseRequest;
use Illuminate\Support\Facades\DB;

class ShiftUpdateRequest extends BaseRequest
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
            'from_time' => [
                'required',
                'string',
            ],
            'to_time' => [
                'required',
                'string',
            ],
        ];
    }

    /**
     * Custom method to check if the shift is duplicated
     *
     * @return bool
     */
    protected function isDuplicateShift(): bool
    {
        // Query to check if a record with the same from_time and to_time exists
        return DB::table('shifts')
            ->where('from_time', $this->input('from_time'))
            ->where('to_time', $this->input('to_time'))
            ->exists();
    }
}