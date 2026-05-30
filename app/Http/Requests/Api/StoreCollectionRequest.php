<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCollectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('collections', 'name')->where(fn ($query) => $query->where('user_id', $this->user()->id)),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
