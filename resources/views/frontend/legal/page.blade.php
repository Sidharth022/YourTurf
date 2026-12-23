@extends('layouts.frontend')

@section('title', $docTitle . ($owner ? ' — ' . $owner->business_name : ''))

@push('meta')
    <meta name="description" content="{{ $docTitle }}{{ $owner ? ' for ' . $owner->business_name : ' for ' . setting('site_name', 'YourTurf') }}.">
    @if ($owner && $isDefault)
        <meta name="robots" content="noindex">
    @endif
@endpush

@section('content')
<div class="yt-legal">
    <header class="yt-legal-hero">
        <div class="container">
            @if ($fromVenue)
                <a href="{{ route('turfs.show', $fromVenue->slug) }}" class="yt-legal-back">
                    <i class="bi bi-arrow-left"></i> Back to {{ $fromVenue->name }}
                </a>
            @endif
            <div class="yt-legal-kicker">
                @if ($owner && $owner->logo)
                    <img src="{{ asset('storage/' . $owner->logo) }}" alt="" width="28" height="28">
                @endif
                {{ $docKicker }}
            </div>
            <h1 class="yt-legal-title">{{ $docTitle }}</h1>
            <div class="yt-legal-meta">
                @if ($updatedAt)
                    <span><i class="bi bi-calendar3"></i> Last updated {{ $updatedAt->format('j F Y') }}</span>
                @endif
                @if ($docIntro)
                    <span><i class="bi bi-geo-alt"></i> {{ $docIntro }}</span>
                @endif
            </div>
        </div>
    </header>

    <div class="container yt-legal-body">
        <div class="row g-4 g-lg-5">
            <aside class="col-lg-3">
                <div class="yt-legal-aside">
                    <div class="yt-legal-aside-heading">{{ $navHeading }}</div>
                    <nav class="yt-legal-nav" aria-label="{{ $navHeading }}">
                        @foreach ($nav as $item)
                            <a href="{{ $item['url'] }}" class="{{ $item['active'] ? 'is-active' : '' }}" @if ($item['active']) aria-current="page" @endif>
                                <i class="bi {{ $item['icon'] }}"></i>{{ $item['label'] }}
                            </a>
                        @endforeach
                    </nav>

                    <div class="yt-legal-toc d-none d-lg-block" data-legal-toc hidden>
                        <div class="yt-legal-aside-heading">On this page</div>
                        <ol></ol>
                    </div>

                    @if ($owner && $venues->isNotEmpty())
                        <div class="yt-legal-aside-heading">Venues</div>
                        <ul class="yt-legal-venues">
                            @foreach ($venues as $venue)
                                <li><a href="{{ route('turfs.show', $venue->slug) }}">{{ $venue->name }}</a>@if ($venue->city)<span>{{ $venue->city }}</span>@endif</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </aside>

            <div class="col-lg-9">
                @if ($owner && $isDefault)
                    <div class="yt-legal-note">
                        <i class="bi bi-info-circle"></i>
                        <span>{{ $owner->business_name }} uses the standard {{ setting('site_name', 'YourTurf') }} venue policy below.</span>
                    </div>
                @endif

                <article class="yt-legal-article" data-legal-article>
                    @if ($contentView)
                        @include($contentView, $contentData)
                    @else
                        {!! $contentHtml !!}
                    @endif
                </article>

                <div class="yt-legal-foot">
                    @if ($owner)
                        <span>Bookings on this venue's website are also covered by the {{ setting('site_name', 'YourTurf') }}
                            <a href="{{ route('legal.terms') }}">Terms</a>,
                            <a href="{{ route('legal.privacy') }}">Privacy Policy</a> and
                            <a href="{{ route('legal.refund') }}">Refund &amp; Return Policy</a>.</span>
                    @else
                        <span>Questions about this policy? Email <a href="mailto:{{ setting('contact_email', 'support@saimantech.in') }}">{{ setting('contact_email', 'support@saimantech.in') }}</a> or use our <a href="{{ route('home') }}#contact">contact form</a>.</span>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Build the "On this page" list from the article's section headings.
    (function () {
        var article = document.querySelector('[data-legal-article]');
        var toc = document.querySelector('[data-legal-toc]');
        if (!article || !toc) { return; }
        var headings = article.querySelectorAll('h2');
        if (headings.length < 3) { return; }
        var list = toc.querySelector('ol');
        headings.forEach(function (h, i) {
            if (!h.id) { h.id = 'section-' + (i + 1); }
            var li = document.createElement('li');
            var a = document.createElement('a');
            a.href = '#' + h.id;
            a.textContent = h.textContent.replace(/^\d+\.\s*/, '');
            li.appendChild(a);
            list.appendChild(li);
        });
        toc.hidden = false;
    })();
</script>
@endpush
