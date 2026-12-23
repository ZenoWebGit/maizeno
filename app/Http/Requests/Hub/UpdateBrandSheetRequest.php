<?php

namespace App\Http\Requests\Hub;

use App\Enums\AutonomyLevel;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBrandSheetRequest extends FormRequest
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
            'official_domains' => ['nullable', 'string', 'max:2000'],
            'retailer_domains' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'autonomy_level' => ['nullable', Rule::enum(AutonomyLevel::class)],
        ];
    }

    /**
     * Domains are typed one per line; schemes, paths and "www." are dropped, invalid entries discarded.
     *
     * @return list<string>
     */
    public function domains(string $field): array
    {
        return collect(preg_split('/[\s,]+/', $this->string($field)->toString()) ?: [])
            ->map(fn (string $entry): string => mb_strtolower(trim($entry)))
            ->map(fn (string $entry): string => (string) preg_replace('#^(https?://)?(www\.)?#', '', $entry))
            ->map(fn (string $entry): string => explode('/', $entry)[0])
            ->filter(fn (string $entry): bool => (bool) preg_match('/^([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,}$/', $entry))
            ->unique()
            ->values()
            ->all();
    }
}
