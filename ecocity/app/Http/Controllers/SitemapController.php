<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\Team;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function sitemap(): Response
    {
        $events = Event::where('status', '!=', EventStatus::Draft)
            ->orderByDesc('updated_at')
            ->get(['id', 'updated_at']);

        $teams = Team::whereNull('disbanded_at')
            ->orderByDesc('updated_at')
            ->get(['id', 'updated_at']);

        $xml = response()->view('public.sitemap', compact('events', 'teams'))->render();

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $sitemapUrl = route('sitemap');
        $content = implode("\n", [
            'User-agent: *',
            'Allow: /',
            'Disallow: /login',
            'Disallow: /register',
            'Disallow: /profile',
            'Disallow: /notifications',
            'Disallow: /users',
            'Disallow: /applications',
            'Disallow: /reports',
            'Disallow: /audit',
            "Sitemap: {$sitemapUrl}",
            '',
        ]);

        return response($content, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
