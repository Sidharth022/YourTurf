<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\Turf;
use App\Models\TurfInquiry;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TurfMicrositeCustomizationTest extends TestCase
{
    use RefreshDatabase;

    private User $growthUser;
    private User $proUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->growthUser = User::where('email', 'owner@turfsaas.test')->firstOrFail();
        $this->proUser = User::where('email', 'pro@turfsaas.test')->firstOrFail();
    }

    public function test_public_turf_detail_renders_custom_microsite_with_exact_section_sequence(): void
    {
        $turf = Turf::where('slug', 'greenfield-sindhu-bhavan')->firstOrFail();

        $response = $this->get(route('turfs.show', $turf));
        $response->assertOk();

        $html = $response->getContent();

        // Uses standalone custom header + single copyright footer (not platform navbar/multi-col footer)
        $response->assertSee('id="micrositeHeader"', false);
        $response->assertDontSee('ts-public-navbar', false);
        $response->assertSee('&copy; ' . date('Y') . ' ' . e($turf->name) . '. All rights reserved.', false);

        // Dynamic theme tokens & favicon injected
        $response->assertSee('--turf-primary: #0F7B56;', false);
        $response->assertSee('--turf-secondary: #0D1912;', false);
        $response->assertSee('favicon.svg', false);
        $response->assertSee('<meta name="theme-color" content="#0F7B56">', false);

        // Published services, gallery LightGallery & social links rendered
        $response->assertSee($turf->banner_title);
        $response->assertSee('Box Cricket - Full Turf');
        $response->assertSee('id="turfLightGallery"', false);
        $response->assertSee('lightgallery@2.8.3', false);
        $response->assertSee('https://instagram.com/greenfieldsportsarena', false);

        // Verify strict section order: Banner -> Booking -> Services -> Portfolio -> Contact
        $posBanner = strpos($html, 'id="banner"');
        $posBooking = strpos($html, 'id="booking"');
        $posServices = strpos($html, 'id="services"');
        $posPortfolio = strpos($html, 'id="portfolio"');
        $posContact = strpos($html, 'id="contact"');

        $this->assertNotFalse($posBanner);
        $this->assertNotFalse($posBooking);
        $this->assertNotFalse($posServices);
        $this->assertNotFalse($posPortfolio);
        $this->assertNotFalse($posContact);
        $this->assertLessThan($posBooking, $posBanner);
        $this->assertLessThan($posServices, $posBooking);
        $this->assertLessThan($posPortfolio, $posServices);
        $this->assertLessThan($posContact, $posPortfolio);
    }

    public function test_owner_can_customize_microsite_colors_media_gallery_and_socials(): void
    {
        Storage::fake('public');

        $turf = Turf::where('slug', 'greenfield-sindhu-bhavan')->firstOrFail();

        $this->actingAs($this->growthUser)
            ->get(route('owner.turfs.customize', $turf))
            ->assertOk()
            ->assertSee('Microsite Page Customization');

        $bannerUpload = UploadedFile::fake()->image('hero-banner.jpg', 1200, 600);
        $logoUpload = UploadedFile::fake()->image('turf-logo.png', 200, 200);
        $galleryUpload = UploadedFile::fake()->image('pitch-shot.jpg', 800, 600);

        $response = $this->actingAs($this->growthUser)->put(route('owner.turfs.customize.update', $turf), [
            'banner_title' => 'Crimson Championship Arena',
            'banner_subtitle' => 'Custom red & slate branded sports microsite.',
            'primary_color' => '#E11D48',
            'secondary_color' => '#111827',
            'banner_image' => $bannerUpload,
            'logo' => $logoUpload,
            'gallery_images' => [$galleryUpload],
            'contact_email' => 'custom@crimsonarena.test',
            'contact_phone' => '+91 99887 76655',
            'map_embed_url' => 'https://www.google.com/maps/embed?pb=!1m18!1m12',
            'social_links' => [
                'instagram' => 'https://instagram.com/crimsonarena',
                'youtube' => 'https://youtube.com/@crimsonarena',
            ],
        ]);

        $response->assertRedirect(route('owner.turfs.customize', $turf));

        $turf->refresh();
        $this->assertSame('Crimson Championship Arena', $turf->banner_title);
        $this->assertSame('#E11D48', $turf->primary_color);
        $this->assertSame('#111827', $turf->secondary_color);
        $this->assertNotNull($turf->banner_image);
        $this->assertNotNull($turf->logo);
        Storage::disk('public')->assertExists($turf->banner_image);
        Storage::disk('public')->assertExists($turf->logo);
        $this->assertNotEmpty($turf->gallery_images);
        $this->assertContains('images/turf-hero-pitch.jpg', $turf->gallery_images);
        $uploadedGalleryPath = collect($turf->gallery_images)->first(fn ($p) => str_starts_with($p, 'turfs/'));
        $this->assertNotNull($uploadedGalleryPath);
        Storage::disk('public')->assertExists($uploadedGalleryPath);

        // Public microsite immediately reflects new colors, title, logo, favicon & socials
        $publicPage = $this->get(route('turfs.show', $turf));
        $publicPage->assertOk()
            ->assertSee('--turf-primary: #E11D48;', false)
            ->assertSee('--turf-secondary: #111827;', false)
            ->assertSee('<link rel="icon" href="' . $turf->logoUrl() . '">', false)
            ->assertSee('<meta name="theme-color" content="#E11D48">', false)
            ->assertSee('Crimson Championship Arena')
            ->assertSee('https://instagram.com/crimsonarena', false)
            ->assertSee('custom@crimsonarena.test');
    }

    public function test_wizard_saves_microsite_customization_alongside_turf_setup(): void
    {
        Storage::fake('public');

        // Use Pro Scale owner who has higher turf quota
        $response = $this->actingAs($this->proUser)->post(route('owner.turfs.wizard.save'), [
            'save_action' => 'submit',
            'wizard_step' => 6,
            'business_name' => 'Apex 7v7 Sports Hub',
            'name' => 'Apex Custom Microsite Turf',
            'ground_type' => 'Hybrid Turf',
            'capacity' => 20,
            'city' => 'Mumbai',
            'state' => 'Maharashtra',
            'address' => 'Link Road, Malad West',
            'sports' => ['Box Cricket', 'Pickleball'],
            'amenities' => ['Floodlights', 'Parking'],
            'base_rate_30min' => 950,
            'banner_title' => 'Apex Malad Premier Ground',
            'primary_color' => '#D97706',
            'secondary_color' => '#1E293B',
            'logo' => UploadedFile::fake()->image('apex-logo.png', 180, 180),
            'social_links' => [
                'instagram' => 'https://instagram.com/apexmalad',
            ],
        ]);

        $createdTurf = Turf::where('name', 'Apex Custom Microsite Turf')->firstOrFail();
        $response->assertRedirect(route('owner.turfs.show', $createdTurf));

        $this->assertSame('Apex Malad Premier Ground', $createdTurf->banner_title);
        $this->assertSame('#D97706', $createdTurf->primary_color);
        $this->assertSame('#1E293B', $createdTurf->secondary_color);
        $this->assertNotNull($createdTurf->logo);
        Storage::disk('public')->assertExists($createdTurf->logo);
    }

    public function test_owner_cannot_customize_another_owners_turf(): void
    {
        $proTurf = Turf::where('slug', 'apex-7v7-andheri-west')->firstOrFail();

        $this->actingAs($this->growthUser)
            ->get(route('owner.turfs.customize', $proTurf))
            ->assertForbidden();

        $this->actingAs($this->growthUser)
            ->put(route('owner.turfs.customize.update', $proTurf), [
                'primary_color' => '#000000',
            ])
            ->assertForbidden();
    }

    public function test_public_contact_form_saves_inquiry_and_auto_creates_lead_for_every_active_owner(): void
    {
        $growthTurf = Turf::where('slug', 'greenfield-sindhu-bhavan')->firstOrFail();
        $proTurf = Turf::where('slug', 'apex-7v7-andheri-west')->firstOrFail();

        // Owner 1 turf receives TurfInquiry AND auto-captured Lead (no paid tier gate)
        $res1 = $this->post(route('turfs.contact', $growthTurf), [
            'name' => 'Siddharth Shah',
            'email' => 'siddharth@example.com',
            'phone' => '+91 98250 99887',
            'message' => 'Looking to book 4 continuous hours for Sunday morning corporate cricket.',
        ]);

        $res1->assertRedirect(route('turfs.show', $growthTurf) . '#contact');
        $this->assertDatabaseHas('turf_inquiries', [
            'turf_id' => $growthTurf->id,
            'owner_id' => $growthTurf->owner_id,
            'email' => 'siddharth@example.com',
        ]);
        $this->assertDatabaseHas('leads', [
            'turf_id' => $growthTurf->id,
            'owner_id' => $growthTurf->owner_id,
            'email' => 'siddharth@example.com',
        ]);

        // Owner 2 turf also receives TurfInquiry AND auto-captured Lead (even without optional phone)
        $res2 = $this->post(route('turfs.contact', $proTurf), [
            'name' => 'Kabir Mehta',
            'email' => 'kabir@example.com',
            'message' => 'Enquiring about monthly Friday night 7v7 league slot.',
        ]);

        $res2->assertRedirect(route('turfs.show', $proTurf) . '#contact');
        $this->assertDatabaseHas('turf_inquiries', [
            'turf_id' => $proTurf->id,
            'email' => 'kabir@example.com',
        ]);
        $this->assertDatabaseHas('leads', [
            'turf_id' => $proTurf->id,
            'owner_id' => $proTurf->owner_id,
            'email' => 'kabir@example.com',
            'source' => 'Turf Microsite',
        ]);
        $this->assertSame(2, TurfInquiry::count());
        $this->assertGreaterThanOrEqual(1, Lead::where('turf_id', $proTurf->id)->where('email', 'kabir@example.com')->count());
    }

    public function test_portfolio_bounds_visible_bento_tiles_when_twenty_images_uploaded(): void
    {
        Storage::fake('public');
        $turf = Turf::where('slug', 'greenfield-sindhu-bhavan')->firstOrFail();

        $uploads = [];
        for ($i = 1; $i <= 20; $i++) {
            $uploads[] = UploadedFile::fake()->image("gallery-{$i}.jpg", 800, 600);
        }

        $this->actingAs($this->growthUser)->put(route('owner.turfs.customize.update', $turf), [
            'remove_gallery_images' => $turf->gallery_images ?? [],
            'gallery_images' => $uploads,
        ])->assertRedirect(route('owner.turfs.customize', $turf));

        $turf->refresh();
        $this->assertCount(20, $turf->gallery_images);

        $response = $this->get(route('turfs.show', $turf));
        $response->assertOk()
            ->assertSee('portfolio-bento--5', false)
            ->assertSee('+15 More')
            ->assertSee('All 20 Photos')
            ->assertSee('openAllGalleryBtn', false);

        $html = $response->getContent();
        $this->assertSame(5, substr_count($html, 'portfolio-tile lg-gallery-item'));
        $this->assertSame(15, substr_count($html, 'class="lg-gallery-item d-none"'));
    }
}
