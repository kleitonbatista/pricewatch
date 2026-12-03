<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreMonitorRequest extends FormRequest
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
            'url' => ['required', 'url','max:2048'],
            'name' => ['nullable', 'string', 'min:2', 'max:255'],
            'target_price' =>['required', 'numeric',  'min:0.01'],
            'current_price' =>['nullable', 'numeric',  'min:0.01'],
        ];
    }
}
