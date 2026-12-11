<?php

namespace App\Http\Requests\Marchant;

use Illuminate\Foundation\Http\FormRequest;

class EndUserBalanceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            //'imo_id' => 'required',
            'imo_id' => [
                'required',
                'string',
                'regex:/^(?:\+[1-9]\d{7,14}|(?!01)\d{2,15})$/',
            ],
            'amount' => 'required|numeric|min:10|max:40000',
            // 'phone_number' => 'nullable',
        ];
    }

    public function fields(): array
    {
        $inputData = [];

        $inputData['imo_id'] = $this->input('imo_id');
        $inputData['amount'] = $this->input('amount');
        // $inputData['phone_number'] = $this->input('phone_number') ?? null;

        $inputData['request_by'] = loggedInUserId();
        $inputData['created_by'] = loggedInUserId();
        $inputData['created_at'] = createdAtDateConvertToDB();

        return $inputData;
    }
}
