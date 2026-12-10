<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTurfCustomizationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    public function rules(): array
    {
        return self::customizationRules();
    }

    /**
     * Shared microsite page-customization rules reused by both Wizard and Customize Page.
     *
     * @return array<string, mixed>
     */
    public static function customizationRules(): array
    {
        return [
            'banner_title' => ['nullable', 'string', 'max:160'],
            'banner_subtitle' => ['nullable', 'string', 'max:255'],
            'banner_image' => ['nullable', 'image', 'max:4096'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'remove_banner_image' => ['nullable', 'boolean'],
            'remove_logo' => ['nullable', 'boolean'],
            'primary_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'secondary_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'gallery_images' => ['nullable', 'array', 'max:30'],
            'gallery_images.*' => ['image', 'max:4096'],
            'remove_gallery_images' => ['nullable', 'array'],
            'remove_gallery_images.*' => ['string', 'max:255'],
            'contact_email' => ['nullable', 'email', 'max:160'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'map_link' => ['nullable', 'url', 'max:500'],
            'map_embed_url' => ['nullable', 'url', 'max:1000'],
            'social_links' => ['nullable', 'array'],
            'social_links.instagram' => ['nullable', 'string', 'max:255'],
            'social_links.facebook' => ['nullable', 'string', 'max:255'],
            'social_links.youtube' => ['nullable', 'string', 'max:255'],
            'social_links.whatsapp' => ['nullable', 'string', 'max:255'],
            'social_links.website' => ['nullable', 'string', 'max:255'],
        ];
    }
}
