@php
    $primaryColor = old('primary_color', $turf->primary_color ?: '#0F7B56');
    $secondaryColor = old('secondary_color', $turf->secondary_color ?: '#0D1912');
    $socialLinks = old('social_links', is_array($turf->social_links ?? null) ? $turf->social_links : []);
    $existingGallery = is_array($turf->gallery_images ?? null) ? array_values(array_filter($turf->gallery_images)) : [];
@endphp

<div class="row g-3 small">
    <div class="col-12">
        <div class="border rounded-3 p-3 bg-light bg-opacity-50 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="fw-semibold text-dark">Microsite Theme &amp; Brand Colors</div>
                <div class="text-muted">These colors style your public landing page header, buttons, cards, and dark hero overlay.</div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-3">
                <div class="d-flex align-items-center gap-2">
                    <label for="primaryColorPicker" class="form-label mb-0 fw-semibold">Primary:</label>
                    <input type="color" id="primaryColorPicker" class="form-control form-control-color" value="{{ $primaryColor }}" title="Choose Primary Color">
                    <input type="text" id="primaryColorInput" name="primary_color" class="form-control form-control-sm text-uppercase" style="width: 96px;" value="{{ $primaryColor }}" pattern="^#[0-9A-Fa-f]{6}$" placeholder="#0F7B56">
                </div>
                <div class="d-flex align-items-center gap-2">
                    <label for="secondaryColorPicker" class="form-label mb-0 fw-semibold">Secondary:</label>
                    <input type="color" id="secondaryColorPicker" class="form-control form-control-color" value="{{ $secondaryColor }}" title="Choose Secondary Color">
                    <input type="text" id="secondaryColorInput" name="secondary_color" class="form-control form-control-sm text-uppercase" style="width: 96px;" value="{{ $secondaryColor }}" pattern="^#[0-9A-Fa-f]{6}$" placeholder="#0D1912">
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <label class="form-label fw-semibold">Hero Banner Title</label>
        <input type="text" name="banner_title" class="form-control" value="{{ old('banner_title', $turf->banner_title) }}" placeholder="e.g. Play Night Cricket Under FIFA-Grade Floodlights">
        <div class="form-text">Defaults to the Turf Name if left blank.</div>
    </div>
    <div class="col-md-6">
        <label class="form-label fw-semibold">Hero Banner Subtitle</label>
        <input type="text" name="banner_subtitle" class="form-control" value="{{ old('banner_subtitle', $turf->banner_subtitle) }}" placeholder="e.g. 24×7 artificial grass courts with instant 30-min slot booking">
    </div>

    <div class="col-md-6">
        <label class="form-label fw-semibold">Turf Logo (Header Brand Mark)</label>
        <input type="file" name="logo" class="form-control" accept="image/*">
        @if ($turf->exists && $turf->logo)
            <div class="d-flex align-items-center gap-2 mt-2 p-2 border rounded bg-white">
                <img src="{{ $turf->logoUrl() }}" alt="Current logo" class="rounded" style="width: 44px; height: 44px; object-fit: cover;">
                <div class="form-check mb-0 small">
                    <input class="form-check-input" type="checkbox" name="remove_logo" value="1" id="removeLogoChk">
                    <label class="form-check-label text-danger" for="removeLogoChk">Remove current logo</label>
                </div>
            </div>
        @endif
    </div>

    <div class="col-md-6">
        <label class="form-label fw-semibold">Hero Banner Image</label>
        <input type="file" name="banner_image" class="form-control" accept="image/*">
        @if ($turf->exists && $turf->banner_image)
            <div class="d-flex align-items-center gap-2 mt-2 p-2 border rounded bg-white">
                <img src="{{ $turf->bannerImageUrl() }}" alt="Current banner" class="rounded" style="width: 72px; height: 44px; object-fit: cover;">
                <div class="form-check mb-0 small">
                    <input class="form-check-input" type="checkbox" name="remove_banner_image" value="1" id="removeBannerChk">
                    <label class="form-check-label text-danger" for="removeBannerChk">Remove custom banner image</label>
                </div>
            </div>
        @endif
    </div>

    <div class="col-12">
        <label class="form-label fw-semibold">Portfolio Gallery Images (LightGallery Showcase)</label>
        <input type="file" name="gallery_images[]" class="form-control" accept="image/*" multiple>
        <div class="form-text">Upload up to 30 photos per batch. Your top 5 photos appear in the Bento showcase and all extra photos open automatically under <strong>+ More</strong> in LightGallery.</div>

        @if ($existingGallery !== [])
            <div class="row g-2 mt-2">
                @foreach ($existingGallery as $idx => $imgPath)
                    <div class="col-6 col-md-3 col-lg-2">
                        <div class="border rounded-2 p-1 bg-white h-100 d-flex flex-column">
                            <img src="{{ $turf->resolveMediaUrl($imgPath) }}" alt="Gallery {{ $idx + 1 }}" class="rounded w-100 mb-1" style="aspect-ratio: 4 / 3; object-fit: cover;">
                            <div class="form-check small mt-auto">
                                <input class="form-check-input" type="checkbox" name="remove_gallery_images[]" value="{{ $imgPath }}" id="rmGal{{ $idx }}">
                                <label class="form-check-label text-danger" for="rmGal{{ $idx }}">Remove</label>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <div class="col-md-4">
        <label class="form-label fw-semibold">Public Contact Phone</label>
        <input type="text" name="contact_phone" class="form-control" value="{{ old('contact_phone', $turf->contact_phone ?? $owner->phone) }}" placeholder="+91 98765 43210">
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold">Public Contact Email</label>
        <input type="email" name="contact_email" class="form-control" value="{{ old('contact_email', $turf->contact_email ?? $owner->email) }}" placeholder="bookings@yourturf.in">
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold">Google Maps Link / Embed URL</label>
        <input type="url" name="map_embed_url" class="form-control" value="{{ old('map_embed_url', $turf->map_embed_url) }}" placeholder="https://www.google.com/maps/embed?pb=...">
        <div class="form-text">Optional embed URL; auto-maps by venue address otherwise.</div>
    </div>

    <div class="col-12">
        <label class="form-label fw-semibold d-block mb-2">Social Media Links</label>
        <div class="row g-2">
            <div class="col-md-4">
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="bi bi-instagram"></i></span>
                    <input type="text" name="social_links[instagram]" class="form-control" value="{{ $socialLinks['instagram'] ?? '' }}" placeholder="https://instagram.com/yourturf">
                </div>
            </div>
            <div class="col-md-4">
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="bi bi-facebook"></i></span>
                    <input type="text" name="social_links[facebook]" class="form-control" value="{{ $socialLinks['facebook'] ?? '' }}" placeholder="https://facebook.com/yourturf">
                </div>
            </div>
            <div class="col-md-4">
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="bi bi-youtube"></i></span>
                    <input type="text" name="social_links[youtube]" class="form-control" value="{{ $socialLinks['youtube'] ?? '' }}" placeholder="https://youtube.com/@yourturf">
                </div>
            </div>
            <div class="col-md-6">
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="bi bi-whatsapp"></i></span>
                    <input type="text" name="social_links[whatsapp]" class="form-control" value="{{ $socialLinks['whatsapp'] ?? '' }}" placeholder="WhatsApp URL or number e.g. 919876543210">
                </div>
            </div>
            <div class="col-md-6">
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="bi bi-globe2"></i></span>
                    <input type="text" name="social_links[website]" class="form-control" value="{{ $socialLinks['website'] ?? '' }}" placeholder="https://yourturf.com">
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const bindPair = (pickerId, textId) => {
            const picker = document.getElementById(pickerId);
            const input = document.getElementById(textId);
            if (!picker || !input) return;

            picker.addEventListener('input', () => {
                input.value = picker.value.toUpperCase();
            });
            input.addEventListener('input', () => {
                const v = input.value.trim();
                if (/^#[0-9A-Fa-f]{6}$/.test(v)) {
                    picker.value = v;
                }
            });
        };
        bindPair('primaryColorPicker', 'primaryColorInput');
        bindPair('secondaryColorPicker', 'secondaryColorInput');
    });
</script>
@endpush
