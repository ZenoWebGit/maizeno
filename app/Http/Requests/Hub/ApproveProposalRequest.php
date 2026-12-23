<?php

namespace App\Http\Requests\Hub;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ApproveProposalRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'summary' => ['required', 'string', 'max:4000'],
            'description' => ['required', 'string', 'max:6000'],
            'meta_description' => ['required', 'string', 'max:512'],
            'secondary_category_ids' => ['sometimes', 'array'],
            'secondary_category_ids.*' => ['integer'],
            'activate' => ['sometimes', 'boolean'],
            'seconds_spent' => ['nullable', 'integer', 'min:0', 'max:86400'],
        ];
    }

    /**
     * The fields as the review service expects them.
     *
     * @return array<string, mixed>
     */
    public function fields(): array
    {
        return [
            'name' => trim($this->string('name')->toString()),
            'summary_lines' => array_values(array_filter(array_map(trim(...), preg_split('/\R/', $this->string('summary')->toString()) ?: []))),
            'description' => trim($this->string('description')->toString()),
            'meta_description' => trim($this->string('meta_description')->toString()),
            'secondary_category_ids' => array_values(array_unique(array_map(intval(...), $this->array('secondary_category_ids')))),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Il nome non può essere vuoto.',
            'summary.required' => 'Il riepilogo non può essere vuoto.',
            'description.required' => 'La descrizione non può essere vuota.',
            'meta_description.required' => 'La meta descrizione non può essere vuota.',
        ];
    }
}
