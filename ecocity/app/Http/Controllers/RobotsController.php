<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class RobotsController extends Controller
{
    public function __invoke(): Response
    {
        $lines = [
            'User-agent: *',
            'Disallow: /login',
            'Disallow: /register',
            'Disallow: /profile',
            'Disallow: /teams',
            'Disallow: /invite/',
            'Disallow: /notifications',
            'Disallow: /users',
            'Disallow: /applications',
            'Disallow: /reports',
            'Disallow: /audit',
            'Disallow: /events/new',
            'Disallow: /events/*/edit',
            'Sitemap: '.route('sitemap'),
        ];

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}
