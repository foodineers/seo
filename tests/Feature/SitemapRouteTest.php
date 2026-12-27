<?php

declare(strict_types=1);

use Foodineers\SEO\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\get;

beforeEach(function (): void {
    File::deleteDirectory(storage_path('framework/sitemaps'));
});

afterEach(function (): void {
    File::deleteDirectory(storage_path('framework/sitemaps'));
});

it('serves sitemap.xml from storage/framework/sitemaps', function (): void {
    File::ensureDirectoryExists(storage_path('framework/sitemaps'));
    File::put(storage_path('framework/sitemaps/sitemap.xml'), '<sitemap/>');

    Route::get('/sitemap.xml', SitemapController::class);

    get('/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertSeeHtml('<sitemap/>');

    expect(get('/sitemap.xml')->headers->get('Cache-Control'))
        ->toContain('public')
        ->toContain('max-age=3600');
});

it('serves video.xml through a second sitemap route', function (): void {
    File::ensureDirectoryExists(storage_path('framework/sitemaps'));
    File::put(storage_path('framework/sitemaps/video.xml'), '<video/>');

    Route::get('/video.xml', SitemapController::class);

    get('/video.xml')->assertOk()->assertSeeHtml('<video/>');
});

it('returns 404 when the sitemap file is missing', function (): void {
    Route::get('/sitemap.xml', SitemapController::class);

    get('/sitemap.xml')->assertNotFound();
});

it('rejects an invalid sitemap filename', function (): void {
    File::ensureDirectoryExists(storage_path('framework/sitemaps'));
    File::put(storage_path('framework/sitemaps/sitemap.xml'), '<sitemap/>');

    Route::get('/notes.txt', SitemapController::class);

    get('/notes.txt')->assertNotFound();
});
