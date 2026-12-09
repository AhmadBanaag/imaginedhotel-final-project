<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreReservationRequest extends FormRequest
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
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone_number' => ['required', 'string', 'max:30'],
            'room_type' => ['required', 'string', 'in:single,double,family,deluxe'],
            'check_in' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'check_out' => ['required', 'date_format:Y-m-d', 'after:check_in'],
            'payment_method' => ['required', 'in:otc,ewallet'],
            'quoted_otc_percent' => ['nullable', 'numeric', 'decimal:0,2', 'between:0.01,100'],
            'quoted_ewallet_percent' => ['nullable', 'numeric', 'decimal:0,2', 'between:0.01,100'],
            'ref_number' => ['nullable', 'required_if:payment_method,ewallet', 'string', 'max:255'],
        ];
    }
}
