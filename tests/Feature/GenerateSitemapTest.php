<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Spatie\Sitemap\SitemapServiceProvider;

beforeEach(function (): void {
    app()->register(SitemapServiceProvider::class);

    File::deleteDirectory(resource_path('sitemaps'));
    File::deleteDirectory(storage_path('framework/sitemaps'));
    File::deleteDirectory(storage_path('framework/custom-sitemaps'));
});

afterEach(function (): void {
    File::deleteDirectory(resource_path('sitemaps'));
    File::deleteDirectory(storage_path('framework/sitemaps'));
    File::deleteDirectory(storage_path('framework/custom-sitemaps'));
});

it('writes xml for each php definition in the default directories', function (): void {
    File::ensureDirectoryExists(resource_path('sitemaps'));
    File::put(resource_path('sitemaps/sitemap.php'), <<<'PHP'
        <?php

        use Spatie\Sitemap\Tags\Url;

        return [
            Url::create('/hello'),
        ];
        PHP);
    File::put(resource_path('sitemaps/video.php'), <<<'PHP'
        <?php

        use Spatie\Sitemap\Tags\Url;

        return [
            Url::create('/watch'),
        ];
        PHP);
    File::put(resource_path('sitemaps/notes.txt'), 'ignore');

    $exitCode = Artisan::call('sitemap:generate');

    expect($exitCode)->toBe(0)
        ->and(File::exists(storage_path('framework/sitemaps/sitemap.xml')))->toBeTrue()
        ->and(File::exists(storage_path('framework/sitemaps/video.xml')))->toBeTrue()
        ->and(File::get(storage_path('framework/sitemaps/sitemap.xml')))->toContain('<loc>' . url('/hello') . '</loc>')
        ->and(File::get(storage_path('framework/sitemaps/video.xml')))->toContain('<loc>' . url('/watch') . '</loc>')
        ->and(File::exists(storage_path('framework/sitemaps/notes.xml')))->toBeFalse();
});

it('reads and writes the given --from and --to directories', function (): void {
    $from = storage_path('framework/custom-sitemaps/from');
    $to = storage_path('framework/custom-sitemaps/to');

    File::ensureDirectoryExists($from);
    File::put("{$from}/news.php", <<<'PHP'
        <?php

        return [
            ['url' => '/from-array'],
        ];
        PHP);

    $exitCode = Artisan::call('sitemap:generate', [
        '--from' => $from,
        '--to' => $to,
    ]);

    expect($exitCode)->toBe(0)
        ->and(File::get("{$to}/news.xml"))->toContain('<loc>' . url('/from-array') . '</loc>');
});

it('resolves relative --from and --to paths from the application base path', function (): void {
    File::ensureDirectoryExists(base_path('tmp-sitemaps/from'));
    File::put(base_path('tmp-sitemaps/from/sitemap.php'), <<<'PHP'
        <?php

        use Spatie\Sitemap\Tags\Url;

        return [Url::create('/relative')];
        PHP);

    $exitCode = Artisan::call('sitemap:generate', [
        '--from' => 'tmp-sitemaps/from',
        '--to' => 'tmp-sitemaps/to',
    ]);

    expect($exitCode)->toBe(0)
        ->and(File::get(base_path('tmp-sitemaps/to/sitemap.xml')))->toContain('<loc>' . url('/relative') . '</loc>');

    File::deleteDirectory(base_path('tmp-sitemaps'));
});

it('succeeds when the source directory is missing', function (): void {
    expect(Artisan::call('sitemap:generate'))->toBe(0)
        ->and(File::isDirectory(storage_path('framework/sitemaps')))->toBeFalse();
});

it('uses default directories when --from and --to are empty', function (): void {
    File::ensureDirectoryExists(resource_path('sitemaps'));
    File::put(resource_path('sitemaps/sitemap.php'), <<<'PHP'
        <?php

        use Spatie\Sitemap\Tags\Url;

        return [Url::create('/empty-options')];
        PHP);

    $exitCode = Artisan::call('sitemap:generate', [
        '--from' => '',
        '--to' => '',
    ]);

    expect($exitCode)->toBe(0)
        ->and(File::get(storage_path('framework/sitemaps/sitemap.xml')))->toContain('<loc>' . url('/empty-options') . '</loc>');
});

it('invokes callable sitemap definitions', function (): void {
    File::ensureDirectoryExists(resource_path('sitemaps'));
    File::put(resource_path('sitemaps/sitemap.php'), <<<'PHP'
        <?php

        use Spatie\Sitemap\Tags\Url;

        return static function (): array {
            return [
                Url::create('/from-callable'),
            ];
        };
        PHP);

    expect(Artisan::call('sitemap:generate'))->toBe(0)
        ->and(File::get(storage_path('framework/sitemaps/sitemap.xml')))->toContain('<loc>' . url('/from-callable') . '</loc>');
});

it('throws when a definition does not return an array', function (): void {
    File::ensureDirectoryExists(resource_path('sitemaps'));
    File::put(resource_path('sitemaps/sitemap.php'), <<<'PHP'
        <?php

        return 'nope';
        PHP);

    Artisan::call('sitemap:generate');
})->throws(UnexpectedValueException::class);

it('throws when a sitemap entry is neither a Url nor an array with a url key', function (): void {
    File::ensureDirectoryExists(resource_path('sitemaps'));
    File::put(resource_path('sitemaps/sitemap.php'), <<<'PHP'
        <?php

        return [
            'invalid-entry',
        ];
        PHP);

    Artisan::call('sitemap:generate');
})->throws(UnexpectedValueException::class);
