<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class CampaignController extends Controller
{
    /**
     * Display campaigns and, optionally, the selected campaign details.
     */
    public function index(Request $request)
    {
        $campaigns = Campaign::with([
                'category',
                'media' => fn ($query) => $query
                    ->where('media_type', 'image')
                    ->orderBy('display_order'),
            ])
            ->where('status', 'published')
            ->where('visibility', 'public')
            ->orderBy('display_order')
            ->paginate(12)
            ->withQueryString();

        $campaign = null;
        $donors = new Collection();

        if ($request->filled('campaign')) {
            $selectedSlug = $request->query('campaign');
            abort_unless(is_string($selectedSlug), 404);

            $campaign = Campaign::with([
                    'category',
                    'media' => fn ($query) => $query->orderBy('display_order'),
                    'updates' => fn ($query) => $query->whereNotNull('published_at')->latest('published_at'),
                ])
                ->where('slug', $selectedSlug)
                ->where('status', 'published')
                ->where('visibility', 'public')
                ->firstOrFail();

            $donors = $campaign->donations()
                ->where('payment_status', 'Paid')
                ->latest('donation_date')
                ->latest()
                ->take(10)
                ->get(['donor_name', 'amount', 'anonymous', 'donation_date']);
        }

        return view('frontend.campaigns.show', compact('campaign', 'campaigns', 'donors'));
    }

    /**
     * Redirect legacy detail links to the combined campaigns page.
     */
    public function show($slug)
    {
        Campaign::query()
            ->where('slug', $slug)
            ->where('status', 'published')
            ->where('visibility', 'public')
            ->firstOrFail();

        return redirect()->route('campaigns.index', ['campaign' => $slug]);
    }
}
