<?php

declare(strict_types=1);

namespace Foodineers\SEO\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Response as ResponseFacade;

final class SitemapController
{
    public function __invoke(Request $request): Response
    {
        $file = basename($request->path());

        abort_unless(preg_match('/\A[A-Za-z0-9_-]+\.xml\z/', $file) === 1, 404);

        $path = storage_path('framework/sitemaps/' . $file);

        abort_unless(File::isFile($path), 404);

        return ResponseFacade::make(File::get($path), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
