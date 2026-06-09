<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreWithdrawWalletRequest extends FormRequest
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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            //
            'amount'                => ['required', 'numeric', 'min:10000'],
            'bank_name'             => ['required', 'string', 'max:255'],
            'bank_account_name'     => ['required', 'string', 'max:255'],
            'bank_account_number'   => ['required', 'string', 'max:255'],
        ];
    }
}
