@extends('frontend.layouts.app')

@section('title', $campaign ? $campaign->title . ' | SUVABANI FOUNDATION' : 'Campaigns | SUVABANI FOUNDATION')
@php
    $campaignMetaDescription = $campaign
        ? \Illuminate\Support\Str::limit(
            trim(strip_tags($campaign->short_description ?: ($campaign->description ?: ($campaign->story ?: 'Support this campaign with SUVABANI FOUNDATION.')))),
            200
        )
        : 'Discover campaigns and support community projects with SUVABANI FOUNDATION.';
    $campaignCanonicalUrl = $campaign
        ? secure_url(route('campaigns.index', ['campaign' => $campaign->slug], false))
        : secure_url(route('campaigns.index', [], false));
    $campaignSocialImageDetails = null;
    $campaignVideoEmbedUrl = null;
    if ($campaign) {
        $campaignFeaturedImage = $campaign->publicMediaPath($campaign->cover_media_path)
            ?: $campaign->media
                ->where('media_type', 'image')
                ->map(fn ($media) => $campaign->publicMediaPath($media->file_path))
                ->filter()
                ->first();
        $campaignSocialImage = $campaignFeaturedImage
            ? secure_asset('storage/' . $campaignFeaturedImage)
            : secure_asset('assests/images/formlogo.png');
        $campaignSocialImagePath = $campaignFeaturedImage
            ? \Illuminate\Support\Facades\Storage::disk('public')->path($campaignFeaturedImage)
            : public_path('assests/images/formlogo.png');
        $campaignSocialImageDetails = @getimagesize($campaignSocialImagePath);
        if (!$campaignSocialImageDetails && $campaignFeaturedImage) {
            $campaignSocialImage = secure_asset('assests/images/formlogo.png');
            $campaignSocialImageDetails = @getimagesize(public_path('assests/images/formlogo.png'));
        }
        $campaignSocialImageType = $campaignSocialImageDetails['mime'] ?? 'image/png';
        $campaignVideoEmbedUrl = \App\Models\Campaign::videoEmbedUrlFor($campaign->video_url);
    }
@endphp
@section('meta_description', $campaignMetaDescription)
@section('canonical_url', $campaignCanonicalUrl)
@push('meta')
    @if($campaign)
        <meta property="og:title" content="{{ $campaign->title }}">
        <meta property="og:description" content="{{ $campaignMetaDescription }}">
        <meta property="og:image" content="{{ $campaignSocialImage }}">
        <meta property="og:image:secure_url" content="{{ $campaignSocialImage }}">
        <meta property="og:image:type" content="{{ $campaignSocialImageType }}">
        @if($campaignSocialImageDetails)
            <meta property="og:image:width" content="{{ $campaignSocialImageDetails[0] }}">
            <meta property="og:image:height" content="{{ $campaignSocialImageDetails[1] }}">
        @endif
        <meta property="og:image:alt" content="{{ $campaign->title }}">
        <meta property="og:url" content="{{ $campaignCanonicalUrl }}">
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="SUVABANI FOUNDATION">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="{{ $campaign->title }}">
        <meta name="twitter:description" content="{{ $campaignMetaDescription }}">
        <meta name="twitter:image" content="{{ $campaignSocialImage }}">
    @endif
@endpush

@push('styles')
<style>
    .fundraiser-page { background:linear-gradient(180deg,#edf5ff 0,#f7faff 360px); padding:32px 0 64px; }
    .fundraiser-card { background:#fff; border:0; border-radius:20px; box-shadow:0 10px 32px rgba(0,43,92,.09); }
    .fundraiser-cover { width:100%; height:380px; object-fit:cover; border-radius:18px; }
    .fundraiser-sidebar { position:sticky; top:20px; }
    .fundraiser-progress { height:10px; }
    .campaign-media-viewer {
        position:relative;
        height:clamp(320px, 42vw, 560px);
        min-height:320px;
        overflow:hidden;
        border-radius:16px;
        background:#dce8f4;
    }
    .campaign-media-stage,
    .campaign-media-slide { width:100%; height:100%; }
    .campaign-media-slide { display:none; }
    .campaign-media-slide.is-active { display:block; }
    .campaign-media-slide img,
    .campaign-media-slide video,
    .campaign-media-slide iframe { display:block; width:100%; height:100%; border:0; }
    .campaign-media-slide img { object-fit:cover; background:#dce8f4; }
    .campaign-media-slide video { object-fit:contain; background:#102b46; }
    .campaign-media-slide iframe { background:#102b46; }
    .campaign-media-control {
        position:absolute;
        top:50%;
        z-index:2;
        display:grid;
        width:52px;
        height:52px;
        padding:0;
        place-items:center;
        transform:translateY(-50%);
        border:0;
        border-radius:50%;
        background:rgba(0,43,92,.86);
        color:#fff;
        font-size:1.5rem;
    }
    .campaign-media-control:hover,
    .campaign-media-control:focus-visible { background:#003f88; color:#fff; }
    .campaign-media-control-prev { left:12px; }
    .campaign-media-control-next { right:12px; }
    .campaign-media-thumbnails { display:flex; gap:8px; overflow-x:auto; padding:2px 0 4px; }
    .campaign-media-thumbnail { flex:0 0 100px; height:72px; padding:0; border:2px solid #c8d8e9; border-radius:8px; overflow:hidden; background:#dce8f4; }
    .campaign-media-thumbnail.active { border:3px solid #003f88; }
    .campaign-media-thumbnail img { width:100%; height:100%; object-fit:cover; }
    .campaign-media-thumbnail video { width:100%; height:100%; object-fit:cover; pointer-events:none; }
    .campaign-media-thumbnail .video-icon { position:absolute; inset:0; display:grid; place-items:center; color:#fff; background:rgba(0,43,92,.35); }
    .campaign-video-frame { position:relative; width:100%; aspect-ratio:16 / 9; overflow:hidden; border-radius:16px; background:#102b46; }
    .campaign-video-frame iframe { position:absolute; inset:0; width:100%; height:100%; border:0; }
    .campaign-action { background:#003f88; border-color:#003f88; color:#fff; border-radius:12px; font-weight:700; }
    .campaign-action:hover, .campaign-action:focus { background:#002b5c; border-color:#002b5c; color:#fff; }
    .fundraiser-tabs .nav-link { color:#31577d; border:0; border-bottom:3px solid transparent; }
    .fundraiser-tabs .nav-link.active { color:#003f88; border-bottom-color:#003f88; background:transparent; }
    .fundraiser-sidebar .campaign-share-action { border-radius:12px; font-weight:700; color:#003f88; }
    .fundraiser-sidebar .campaign-share-action:hover,
    .fundraiser-sidebar .campaign-share-action:focus { color:#fff; }
    .fundraiser-page h1 { font-weight:800; letter-spacing:-.02em; }
    .campaigns-page { padding:48px 0 64px; }
    .campaigns-heading { margin-bottom:32px; text-align:center; }
    .campaigns-heading h1 { color:#003f88; font-weight:700; }
    .campaign-card { height:100%; overflow:hidden; border:0; border-radius:14px; box-shadow:0 6px 22px rgba(0,43,92,.1); }
    .campaign-card img { width:100%; height:220px; object-fit:cover; }
    .campaign-card .card-body { display:flex; flex-direction:column; align-items:flex-start; }
    .campaign-card h2 { color:#003f88; font-size:1.25rem; }
    .campaign-card .btn { margin-top:auto; background:#003f88; border-color:#003f88; }
    .campaign-empty { padding:48px 24px; border-radius:14px; background:#fff; text-align:center; }
    @media (max-width:767px) {
        .fundraiser-cover { height:240px; }
        .fundraiser-sidebar { position:static; }
        .campaign-media-viewer { height:clamp(320px, 85vw, 420px); }
    }
</style>
@endpush

@section('content')
<main class="fundraiser-page">
    <div class="container">
        @if($campaign)
            <div class="d-flex justify-content-between align-items-center mb-3" id="campaign-detail">
                <a href="{{ route('campaigns.index') }}#campaign-list" class="text-decoration-none">&larr; All campaigns</a>
            </div>

            <div class="row g-4">
            <div class="col-lg-8">
                <article class="fundraiser-card p-3 p-md-4">
                    @php
                        $campaignSlides = $campaign->media
                            ->filter(fn ($media) => $campaign->publicMediaPath($media->file_path))
                            ->map(fn ($media) => [
                                'path' => $campaign->publicMediaPath($media->file_path),
                                'type' => $media->media_type,
                                'alt' => $media->caption ?: $campaign->title,
                            ]);
                        $coverPath = $campaign->publicMediaPath($campaign->cover_media_path);
                        if ($coverPath) {
                            $campaignSlides->prepend(['path' => $coverPath, 'type' => 'image', 'alt' => $campaign->title]);
                        }
                        if ($campaignSlides->isEmpty()) {
                            $campaignSlides->push([
                                'path' => 'assests/images/slide1.jpg',
                                'type' => 'image',
                                'alt' => $campaign->title,
                                'fallback' => true,
                            ]);
                        }
                        if ($campaignVideoEmbedUrl) {
                            $campaignSlides->push([
                                'type' => 'embed',
                                'url' => $campaignVideoEmbedUrl,
                                'alt' => $campaign->title.' campaign video',
                            ]);
                        }
                    @endphp
                    @if($campaignSlides->isNotEmpty())
                        <div class="campaign-media-viewer mb-3" data-campaign-media-slider
                             role="region" aria-label="Campaign photos and video">
                            <div class="campaign-media-stage">
                                @foreach($campaignSlides as $slide)
                                    <div class="campaign-media-slide {{ $loop->first ? 'is-active' : '' }}"
                                         data-media-slide @if(!$loop->first) hidden @endif>
                                        @if($slide['type'] === 'embed')
                                            <iframe src="{{ $slide['url'] }}" title="{{ $slide['alt'] }}"
                                                    loading="lazy" referrerpolicy="strict-origin-when-cross-origin"
                                                    sandbox="allow-scripts allow-same-origin allow-presentation"
                                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                                    allowfullscreen></iframe>
                                        @elseif($slide['type'] === 'video')
                                            <video src="{{ asset('storage/'.$slide['path']) }}" controls preload="metadata"></video>
                                        @else
                                            <img src="{{ isset($slide['fallback']) ? asset($slide['path']) : asset('storage/'.$slide['path']) }}"
                                                 onerror="this.onerror=null;this.src='{{ asset('assests/images/slide1.jpg') }}';"
                                                 alt="{{ $slide['alt'] }}">
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                            @if($campaignSlides->count() > 1)
                                <button class="campaign-media-control campaign-media-control-prev" type="button"
                                        data-media-previous aria-label="Previous campaign media">
                                    <i class="fas fa-chevron-left" aria-hidden="true"></i>
                                </button>
                                <button class="campaign-media-control campaign-media-control-next" type="button"
                                        data-media-next aria-label="Next campaign media">
                                    <i class="fas fa-chevron-right" aria-hidden="true"></i>
                                </button>
                            @endif
                        </div>
                        @if($campaignSlides->count() > 1)
                            <div class="campaign-media-thumbnails" aria-label="Campaign media thumbnails">
                                @foreach($campaignSlides as $slide)
                                    <button type="button"
                                            class="campaign-media-thumbnail position-relative {{ $loop->first ? 'active' : '' }}"
                                            data-media-index="{{ $loop->index }}"
                                            aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                                            aria-label="Show media {{ $loop->iteration }}">
                                        @if($slide['type'] === 'video')
                                            <video src="{{ asset('storage/'.$slide['path']) }}" muted preload="metadata"></video>
                                            <span class="video-icon"><i class="fas fa-play"></i></span>
                                        @elseif($slide['type'] === 'embed')
                                            <span class="video-icon"><i class="fas fa-play"></i></span>
                                        @else
                                            <img src="{{ isset($slide['fallback']) ? asset($slide['path']) : asset('storage/'.$slide['path']) }}"
                                                 onerror="this.onerror=null;this.src='{{ asset('assests/images/slide1.jpg') }}';" alt="">
                                        @endif
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    @endif
                    <div class="small text-uppercase text-secondary mb-2">
                        {{ $campaign->category?->name ?? 'Community project' }}
                        @if($campaign->location) · {{ $campaign->location }} @endif
                    </div>
                    <h1 class="h2 text-primary">{{ $campaign->title }}</h1>
                    @if($campaign->beneficiary_name)
                        <p class="text-muted mb-3">Supporting {{ $campaign->beneficiary_name }}</p>
                    @endif
                    @if($campaign->short_description)
                        <p class="lead">{{ $campaign->short_description }}</p>
                    @endif

                    <ul class="nav nav-tabs fundraiser-tabs mb-4" role="tablist">
                        <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#story" type="button">About</button></li>
                        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#updates" type="button">Updates</button></li>
                    </ul>

                    <div class="tab-content">
                        <section class="tab-pane fade show active" id="story">
                            @foreach([
                                'story' => 'The story',
                                'why_funding' => 'Why support this project?',
                                'fund_utilization' => 'How funds will be used',
                                'milestones' => 'Milestones',
                            ] as $field => $heading)
                                @if($campaign->{$field})
                                    <h2 class="h5 text-primary mt-4">{{ $heading }}</h2>
                                    <div style="white-space:pre-line;">{{ $campaign->{$field} }}</div>
                                @endif
                            @endforeach
                            @if(!$campaign->story && !$campaign->description)
                                <p class="text-muted">Project details will be updated soon.</p>
                            @endif
                            @if($campaign->description)
                                <div class="mt-4" style="white-space:pre-line;">{{ $campaign->description }}</div>
                            @endif
                        </section>
                        <section class="tab-pane fade" id="updates">
                            @forelse($campaign->updates as $update)
                                <article class="border-bottom pb-3 mb-3">
                                    <h3 class="h6">{{ $update->title }}</h3>
                                    <small class="text-muted">{{ $update->published_at?->format('d M Y') }}</small>
                                    <p class="mb-0 mt-2" style="white-space:pre-line;">{{ $update->description }}</p>
                                    @if($update->image_path)
                                        <img src="{{ asset('storage/'.$update->image_path) }}" alt="{{ $update->title }}" class="img-fluid rounded mt-2">
                                    @endif
                                </article>
                            @empty
                                <p class="text-muted">No updates published yet.</p>
                            @endforelse
                        </section>
                    </div>
                    <section class="mt-4" aria-labelledby="campaign-supporters-heading">
                        <h2 class="h5 text-primary" id="campaign-supporters-heading">Recent supporters</h2>
                        @forelse($donors as $supporter)
                            <div class="d-flex justify-content-between border-bottom py-2">
                                <span>{{ $supporter->anonymous || !$supporter->donor_name ? 'Anonymous supporter' : $supporter->donor_name }}</span>
                                <strong>₹{{ number_format($supporter->amount, 0) }}</strong>
                            </div>
                        @empty
                            <p class="text-muted">Be the first to support this project.</p>
                        @endforelse
                    </section>
                </article>
            </div>

            <div class="col-lg-4">
                @php
                    $raised = $campaign->totalDonations();
                    $progress = $campaign->progressPercentage();
                @endphp
                <aside class="fundraiser-card fundraiser-sidebar p-4">
                    <div class="d-flex justify-content-between align-items-end">
                        <div><div class="h3 mb-0 text-primary">₹{{ number_format($raised / 100, 0) }}</div><small class="text-muted">raised</small></div>
                        <div class="text-end"><strong>₹{{ number_format($campaign->goal_amount / 100, 0) }}</strong><br><small class="text-muted">goal</small></div>
                    </div>
                    <div class="progress fundraiser-progress my-3">
                        <div class="progress-bar bg-success" style="width:{{ $progress }}%"></div>
                    </div>
                    <div class="small text-muted mb-4">{{ number_format($progress, 1) }}% funded · {{ $campaign->donorCount() }} supporters</div>
                    <button type="button" class="btn btn-outline-primary btn-lg w-100 mb-2 campaign-share-action"
                            data-campaign-share
                            data-share-title="{{ $campaign->title }}"
                            data-share-beneficiary="{{ $campaign->beneficiary_name }}"
                            data-share-location="{{ $campaign->location }}"
                            data-share-description="{{ \Illuminate\Support\Str::limit(trim(strip_tags($campaign->short_description ?: ($campaign->description ?: ($campaign->story ?? '')))), 280) }}"
                            data-share-image="{{ $campaignSocialImage }}"
                            data-share-goal="{{ number_format($campaign->goal_amount / 100, 0) }}"
                            data-share-url="{{ $campaignCanonicalUrl }}">
                        <i class="fas fa-share-alt me-1"></i> Share campaign
                    </button>
                    <a href="{{ route('donate', ['campaign' => $campaign->slug]) }}" class="btn campaign-action btn-lg w-100">Donate now</a>
                    @if($campaign->end_date)
                        <p class="small text-center text-muted mt-3 mb-0">Fundraising ends {{ $campaign->end_date->format('d M Y') }}</p>
                    @endif
                </aside>
            </div>
            </div>
        @endif

        <section class="campaigns-page" id="campaign-list">
            <header class="campaigns-heading">
                <h1>{{ $campaign ? 'More campaigns' : 'Our Campaigns' }}</h1>
                <p class="mb-0">See the initiatives making a difference in our community.</p>
            </header>

            @if($campaigns->isEmpty())
                <div class="campaign-empty">
                    <h2 class="h4">No campaigns are available right now</h2>
                    <p class="mb-0">Please check back soon to see our latest initiatives.</p>
                </div>
            @else
                <div class="row g-4">
                    @foreach($campaigns as $listedCampaign)
                        @php
                            $coverPath = $listedCampaign->publicMediaPath($listedCampaign->cover_media_path)
                                ?: $listedCampaign->media
                                    ->map(fn ($media) => $listedCampaign->publicMediaPath($media->file_path))
                                    ->filter()
                                    ->first();
                        @endphp
                        <div class="col-md-6 col-lg-4">
                            <article class="card campaign-card">
                                <img src="{{ $coverPath ? asset('storage/'.$coverPath) : asset('assests/images/slide1.jpg') }}"
                                     onerror="this.onerror=null;this.src='{{ asset('assests/images/slide1.jpg') }}';"
                                     alt="{{ $listedCampaign->title }}" loading="lazy">
                                <div class="card-body p-4">
                                    @if($listedCampaign->category)
                                        <p class="small text-uppercase text-secondary mb-2">{{ $listedCampaign->category->name }}</p>
                                    @endif
                                    <h2 class="card-title">{{ $listedCampaign->title }}</h2>
                                    @if($listedCampaign->short_description)
                                        <p class="card-text">{{ $listedCampaign->short_description }}</p>
                                    @endif
                                    @php
                                        $raised = $listedCampaign->totalDonations();
                                    @endphp
                                    <div class="progress w-100 mb-2" style="height:8px;">
                                        <div class="progress-bar bg-success" style="width:{{ $listedCampaign->progressPercentage() }}%"></div>
                                    </div>
                                    <p class="small text-secondary mb-3">
                                        ₹{{ number_format($raised / 100, 0) }} raised of ₹{{ number_format($listedCampaign->goal_amount / 100, 0) }}
                                        · {{ $listedCampaign->donorCount() }} supporters
                                    </p>
                                    <a class="btn btn-primary" href="{{ route('campaigns.index', ['campaign' => $listedCampaign->slug]) }}#campaign-detail">View campaign</a>
                                </div>
                            </article>
                        </div>
                    @endforeach
                </div>
                <div class="mt-4">{{ $campaigns->links() }}</div>
            @endif
        </section>
    </div>
</main>
@if($campaign)
    @include('frontend.partials.campaign-share')
@endif
@endsection

@push('scripts')
<script>
document.querySelectorAll('[data-campaign-media-slider]').forEach(slider => {
    const slides = Array.from(slider.querySelectorAll('[data-media-slide]'));
    const thumbnails = Array.from(slider.parentElement.querySelectorAll('[data-media-index]'));
    if (slides.length < 2) return;

    let activeIndex = Math.max(0, slides.findIndex(slide => slide.classList.contains('is-active')));
    const showSlide = index => {
        activeIndex = (index + slides.length) % slides.length;
        slides.forEach((slide, slideIndex) => {
            const isActive = slideIndex === activeIndex;
            slide.hidden = !isActive;
            slide.classList.toggle('is-active', isActive);
        });
        thumbnails.forEach((thumbnail, slideIndex) => {
            const isActive = slideIndex === activeIndex;
            thumbnail.classList.toggle('active', isActive);
            thumbnail.setAttribute('aria-pressed', String(isActive));
        });
    };

    slider.querySelector('[data-media-previous]')?.addEventListener('click', () => showSlide(activeIndex - 1));
    slider.querySelector('[data-media-next]')?.addEventListener('click', () => showSlide(activeIndex + 1));
    thumbnails.forEach(thumbnail => {
        thumbnail.addEventListener('click', () => showSlide(Number(thumbnail.dataset.mediaIndex)));
    });
});
</script>
@endpush
