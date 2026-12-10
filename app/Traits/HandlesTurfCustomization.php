<?php

namespace App\Traits;

use App\Models\Turf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

trait HandlesTurfCustomization
{
    /**
     * Extract, store, and normalize microsite branding, colors, gallery media, and social links.
     *
     * @return array<string, mixed>
     */
    protected function buildCustomizationAttributes(Request $request, array $validated, ?Turf $existingTurf = null): array
    {
        $folder = 'turfs/' . ($existingTurf?->id ?? 'new-' . $this->owner()->id);

        $bannerImage = $existingTurf?->banner_image;
        if ($request->boolean('remove_banner_image') && $bannerImage) {
            $this->deleteStoredTurfMedia($bannerImage);
            $bannerImage = null;
        }
        if ($request->hasFile('banner_image')) {
            if ($bannerImage) {
                $this->deleteStoredTurfMedia($bannerImage);
            }
            $bannerImage = $request->file('banner_image')->store($folder . '/banners', 'public');
        }

        $logoPath = $existingTurf?->logo;
        if ($request->boolean('remove_logo') && $logoPath) {
            $this->deleteStoredTurfMedia($logoPath);
            $logoPath = null;
        }
        if ($request->hasFile('logo')) {
            if ($logoPath) {
                $this->deleteStoredTurfMedia($logoPath);
            }
            $logoPath = $request->file('logo')->store($folder . '/logos', 'public');
        }

        $gallery = array_values(array_filter($existingTurf?->gallery_images ?? [], fn ($item) => is_string($item) && $item !== ''));
        $removeGallery = (array) $request->input('remove_gallery_images', []);
        if ($removeGallery !== []) {
            $gallery = array_values(array_filter($gallery, function (string $path) use ($removeGallery) {
                if (in_array($path, $removeGallery, true)) {
                    $this->deleteStoredTurfMedia($path);

                    return false;
                }

                return true;
            }));
        }

        if ($request->hasFile('gallery_images')) {
            foreach ((array) $request->file('gallery_images') as $file) {
                if ($file && $file->isValid()) {
                    $gallery[] = $file->store($folder . '/gallery', 'public');
                }
            }
        }

        $primaryColor = strtoupper((string) ($validated['primary_color'] ?? $existingTurf?->primary_color ?? '#0F7B56'));
        if (! preg_match('/^#[0-9A-Fa-f]{6}$/', $primaryColor)) {
            $primaryColor = '#0F7B56';
        }

        $secondaryColor = strtoupper((string) ($validated['secondary_color'] ?? $existingTurf?->secondary_color ?? '#0D1912'));
        if (! preg_match('/^#[0-9A-Fa-f]{6}$/', $secondaryColor)) {
            $secondaryColor = '#0D1912';
        }

        $rawSocials = (array) ($validated['social_links'] ?? []);
        $existingSocials = (array) ($existingTurf?->social_links ?? []);
        $socialKeys = ['instagram', 'facebook', 'youtube', 'whatsapp', 'website'];
        $socialLinks = [];
        foreach ($socialKeys as $key) {
            $val = array_key_exists($key, $rawSocials)
                ? trim((string) ($rawSocials[$key] ?? ''))
                : trim((string) ($existingSocials[$key] ?? ''));
            if ($val !== '') {
                $socialLinks[$key] = $val;
            }
        }

        return [
            'banner_title' => $validated['banner_title'] ?? $existingTurf?->banner_title,
            'banner_subtitle' => $validated['banner_subtitle'] ?? $existingTurf?->banner_subtitle,
            'banner_image' => $bannerImage,
            'logo' => $logoPath,
            'primary_color' => $primaryColor,
            'secondary_color' => $secondaryColor,
            'gallery_images' => $gallery ?: null,
            'contact_email' => $validated['contact_email'] ?? $existingTurf?->contact_email,
            'contact_phone' => $validated['contact_phone'] ?? $existingTurf?->contact_phone,
            'map_embed_url' => $validated['map_embed_url'] ?? $existingTurf?->map_embed_url,
            'social_links' => $socialLinks ?: null,
        ];
    }

    private function deleteStoredTurfMedia(string $path): void
    {
        if (str_starts_with($path, 'images/') || str_starts_with($path, 'http')) {
            return;
        }

        Storage::disk('public')->delete($path);
    }
}
