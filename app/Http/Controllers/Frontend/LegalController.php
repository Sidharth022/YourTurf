<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Platform (YourTurf) legal pages: Terms, Privacy Policy, Refund & Return Policy.
 */
class LegalController extends Controller
{
    /** Bump when the wording of a page changes. */
    public const PAGES = [
        'terms' => ['title' => 'Terms & Conditions', 'route' => 'legal.terms', 'icon' => 'bi-file-earmark-text', 'updated' => '2026-12-22'],
        'privacy-policy' => ['title' => 'Privacy Policy', 'route' => 'legal.privacy', 'icon' => 'bi-shield-lock', 'updated' => '2026-12-22'],
        'refund-policy' => ['title' => 'Refund & Return Policy', 'route' => 'legal.refund', 'icon' => 'bi-arrow-counterclockwise', 'updated' => '2026-12-22'],
    ];

    public function show(string $page): View
    {
        abort_unless(isset(self::PAGES[$page]), 404);

        $site = setting('site_name', 'YourTurf');

        $nav = collect(self::PAGES)->map(fn (array $p, string $key) => [
            'label' => $p['title'],
            'icon' => $p['icon'],
            'url' => route($p['route']),
            'active' => $key === $page,
        ])->values();

        return view('frontend.legal.page', [
            'docTitle' => self::PAGES[$page]['title'],
            'docKicker' => $site . ' Legal',
            'docIntro' => null,
            'updatedAt' => Carbon::parse(self::PAGES[$page]['updated']),
            'nav' => $nav,
            'navHeading' => 'Platform policies',
            'contentView' => 'frontend.legal.content.' . $page,
            'contentHtml' => null,
            'contentData' => [
                'site' => $site,
                'company' => setting('company_name', 'SaimanTech'),
                'email' => setting('contact_email', 'support@saimantech.in'),
                'phone' => setting('contact_phone'),
                'address' => setting('office_address', 'Ahmedabad, Gujarat, India'),
                'jurisdiction' => setting('legal_jurisdiction', 'Ahmedabad, Gujarat'),
                'grievanceOfficer' => setting('grievance_officer_name', 'Grievance Officer'),
            ],
            'owner' => null,
            'venues' => collect(),
            'fromVenue' => null,
            'isDefault' => false,
        ]);
    }
}
