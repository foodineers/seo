<?php

declare(strict_types=1);

use Foodineers\SEO\SEOService;
use Foodineers\SEO\Support\SEOData;

test('the SEOService scoped binding works as expected', function (): void {
    $serviceA = resolve(SEOService::class);
    $serviceB = resolve(SEOService::class);

    expect($serviceA)->toBe($serviceB);

    $serviceA->setData(new SEOData(title: 'Previous request'));
    app()->forgetScopedInstances();

    $serviceC = resolve(SEOService::class);

    expect($serviceC)->not->toBe($serviceA)
        ->and($serviceC->hasData())->toBeFalse();
});

it('renders fallback html when no data is set', function (): void {
    config()->set('seo.site_name', 'Fallback Site Name');

    $output = resolve(SEOService::class)->render();

    expect($output)
        ->toContain('<title>Fallback Site Name</title>')
        ->toContain('<meta name="robots" content="noindex, nofollow, noarchive">');
});

it('renders set data', function (): void {
    $service = resolve(SEOService::class);
    $service->setData(new SEOData(
        title: 'Service Rendered Title',
        description: 'Service Description',
    ));

    expect($service->hasData())->toBeTrue();

    $output = $service->render();
    expect($output)
        ->toContain('Service Rendered Title')
        ->toContain('Service Description');
});

it('renders via string cast', function (): void {
    $service = resolve(SEOService::class);
    $service->setData(new SEOData(title: 'Cast Title'));

    expect((string) $service)->toContain('Cast Title');
});
