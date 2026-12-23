<?php

namespace App\Http\Requests\Hub;

use App\Enums\AutonomyLevel;
use App\Models\Shop;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveShopRequest extends FormRequest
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
        /** @var Shop|null $shop */
        $shop = $this->route('shop');

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'alpha_dash', Rule::unique('shops', 'slug')->ignore($shop)],
            'base_url' => ['required', 'url:https', 'max:255'],
            'admin_url' => ['nullable', 'url:https', 'max:255'],
            'logo_url' => ['nullable', 'url:https', 'max:2048'],
            'language_id' => ['required', 'integer', 'min:1'],
            'autonomy_level' => ['required', Rule::enum(AutonomyLevel::class)],
            'spec_feature_name' => ['nullable', 'string', 'max:255'],
            'daily_token_limit' => ['nullable', 'integer', 'min:1'],
            // Only a shop with its own knowledge can lend it: no chains, and never the shop itself.
            'knowledge_shop_id' => ['nullable', 'integer', Rule::exists('shops', 'id')->whereNull('knowledge_shop_id'), Rule::notIn(array_filter([$shop?->id]))],
            'is_active' => ['sometimes', 'boolean'],
            'is_paused' => ['sometimes', 'boolean'],
            'rewrites_sheets' => ['sometimes', 'boolean'],
            'regenerate_secret' => ['sometimes', 'boolean'],
            'style_guide' => ['nullable', 'string', 'max:20000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Inserisci il nome del negozio.',
            'knowledge_shop_id.exists' => 'Scegli un negozio che usa il proprio dizionario.',
            'knowledge_shop_id.not_in' => 'Un negozio non può prendere il dizionario da sé stesso.',
            'slug.required' => 'Inserisci lo slug.',
            'slug.alpha_dash' => 'Lo slug può contenere solo lettere, numeri e trattini.',
            'slug.unique' => 'Questo slug è già in uso.',
            'base_url.required' => 'Inserisci l\'indirizzo del negozio.',
            'base_url.url' => 'L\'indirizzo del negozio deve iniziare con https://.',
            'admin_url.url' => 'L\'indirizzo del back office deve iniziare con https://.',
            'logo_url.url' => 'L\'indirizzo del logo deve iniziare con https://.',
            'language_id.required' => 'Inserisci l\'identificativo della lingua.',
            'autonomy_level.required' => 'Scegli il livello di autonomia.',
        ];
    }
}
