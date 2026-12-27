<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Foodineers\SEO\Support\ImageMeta;
use Foodineers\SEO\Support\SEOData;

it('renders title tag without inertia attribute', function (): void {
    $output = renderSeo(new SEOData(
        title: 'My title',
        url: 'https://example.com/post',
    ));

    expect($output)
        ->toContain('<title>My title</title>')
        ->not->toContain('inertia');
});

it('renders description and author tags', function (): void {
    $output = renderSeo(new SEOData(
        description: 'Page description',
        author: 'Jane Doe',
        url: 'https://example.com/post',
    ));

    expect($output)
        ->toContain('<meta name="description" content="Page description">')
        ->toContain('<meta name="author" content="Jane Doe">');
});

it('renders canonical tag and can be disabled', function (): void {
    config()->set('seo.canonical_link', true);

    $withCanonical = renderSeo(new SEOData(
        url: 'https://example.com/post',
        canonicalUrl: 'https://example.com/canonical',
    ));

    expect($withCanonical)->toContain('<link rel="canonical" href="https://example.com/canonical">');

    config()->set('seo.canonical_link', false);

    $withoutCanonical = renderSeo(new SEOData(
        url: 'https://example.com/post',
    ));

    expect($withoutCanonical)->not->toContain('rel="canonical"');
});

it('renders robots tag using default or provided value', function (): void {
    config()->set('seo.robots.default', 'index, follow');
    config()->set('seo.robots.force_default', false);

    $defaultRobots = renderSeo(new SEOData(
        url: 'https://example.com/post',
    ));

    expect($defaultRobots)->toContain('<meta name="robots" content="index, follow">');

    $customRobots = renderSeo(new SEOData(
        url: 'https://example.com/post',
        robots: 'noindex, nofollow',
    ));

    expect($customRobots)->toContain('<meta name="robots" content="noindex, nofollow">');

    config()->set('seo.robots.force_default', true);
    config()->set('seo.robots.default', 'noindex');

    $forced = renderSeo(new SEOData(
        url: 'https://example.com/post',
        robots: 'index, follow',
    ));

    expect($forced)
        ->toContain('<meta name="robots" content="noindex">')
        ->not->toContain('index, follow');
});

it('renders sitemap tag from config', function (): void {
    config()->set('seo.sitemap', '/sitemap.xml');

    $output = renderSeo(new SEOData(
        url: 'https://example.com/post',
    ));

    expect($output)->toContain('<link rel="sitemap" title="Sitemap" href="/sitemap.xml" type="application/xml">');
});

it('skips sitemap tag when config is empty', function (): void {
    config()->set('seo.sitemap');

    $output = renderSeo(new SEOData(
        url: 'https://example.com/post',
    ));

    expect($output)->not->toContain('rel="sitemap"');
});

it('skips author tag when value is empty', function (): void {
    config()->set('seo.author.fallback');

    $output = renderSeo(new SEOData(
        url: 'https://example.com/post',
    ));

    expect($output)->not->toContain('name="author"');
});

it('renders image tag and resolves relative paths', function (): void {
    $output = renderSeo(new SEOData(
        image: '/images/social.jpg',
        url: 'https://example.com/post',
    ));

    expect($output)
        ->toContain('<meta name="image" content="' . secure_url('/images/social.jpg') . '">');
});

it('renders no alternate tags when lang is empty', function (): void {
    $output = renderSeo(new SEOData(
        url: 'https://example.com/en/post',
    ));

    expect($output)->not->toContain('hreflang=');
});

it('renders alternate tags from lang map', function (): void {
    $output = renderSeo(new SEOData(
        url: 'https://example.com/en/post',
        lang: [
            'en' => 'https://example.com/en/post',
            'fr' => 'https://example.com/fr/post',
        ],
    ));

    expect($output)
        ->toContain('<link rel="alternate" hreflang="en" href="https://example.com/en/post">')
        ->toContain('<link rel="alternate" hreflang="fr" href="https://example.com/fr/post">');
});

it('renders alternate tags with regional hreflang codes', function (): void {
    $output = renderSeo(new SEOData(
        url: 'https://example.com/en-ch/post',
        lang: [
            'en-CH' => 'https://example.com/en-ch/post',
            'de-CH' => 'https://example.com/de-ch/post',
            'x-default' => 'https://example.com/post',
        ],
    ));

    expect($output)
        ->toContain('<link rel="alternate" hreflang="en-CH" href="https://example.com/en-ch/post">')
        ->toContain('<link rel="alternate" hreflang="de-CH" href="https://example.com/de-ch/post">')
        ->toContain('<link rel="alternate" hreflang="x-default" href="https://example.com/post">');
});

it('renders OpenGraph tags including article metadata', function (): void {
    $published = CarbonImmutable::parse('2026-01-01 10:00:00');
    $modified = CarbonImmutable::parse('2026-01-02 10:00:00');

    $imageMeta = new ImageMeta('https://cdn.example.com/cover.jpg');
    $imageMeta->width = 1200;
    $imageMeta->height = 630;

    $output = renderSeo(new SEOData(
        title: 'Default title',
        description: 'OG description',
        image: 'https://cdn.example.com/cover.jpg',
        url: 'https://example.com/post',
        imageMeta: $imageMeta,
        publishedAt: $published,
        modifiedAt: $modified,
        section: 'News',
        tags: ['tag-one', 'tag-two'],
        type: 'article',
        siteName: 'Example',
        openGraphTitle: 'OG custom title',
    ));

    expect($output)
        ->toContain('<meta property="og:title" content="OG custom title">')
        ->toContain('<meta property="og:description" content="OG description">')
        ->toContain('<meta property="og:image" content="https://cdn.example.com/cover.jpg">')
        ->toContain('<meta property="og:image:width" content="1200">')
        ->toContain('<meta property="og:image:height" content="630">')
        ->toContain('<meta property="og:url" content="https://example.com/post">')
        ->toContain('<meta property="og:site_name" content="Example">')
        ->toContain('<meta property="og:type" content="article">')
        ->toContain('<meta property="article:published_at" content="' . $published->toIso8601String() . '">')
        ->toContain('<meta property="article:modified_at" content="' . $modified->toIso8601String() . '">')
        ->toContain('<meta property="article:section" content="News">')
        ->toContain('<meta property="article:tag" content="tag-one">')
        ->toContain('<meta property="article:tag" content="tag-two">');
});

it('renders twitter card tags with summary card when ratio is near square', function (): void {
    $imageMeta = new ImageMeta('https://cdn.example.com/cover.jpg');
    $imageMeta->width = 1000;
    $imageMeta->height = 900;

    $output = renderSeo(new SEOData(
        title: 'Twitter title',
        description: 'Twitter description',
        image: 'https://cdn.example.com/cover.jpg',
        imageMeta: $imageMeta,
        twitterUsername: '@example',
    ));

    expect($output)
        ->toContain('<meta name="twitter:card" content="summary">')
        ->toContain('<meta name="twitter:image" content="https://cdn.example.com/cover.jpg">')
        ->toContain('<meta name="twitter:title" content="Twitter title">')
        ->toContain('<meta name="twitter:description" content="Twitter description">')
        ->toContain('<meta name="twitter:site" content="@example">');
});

it('renders twitter card tags with large image card when ratio is wide', function (): void {
    $imageMeta = new ImageMeta('https://cdn.example.com/cover.jpg');
    $imageMeta->width = 2000;
    $imageMeta->height = 1000;

    $output = renderSeo(new SEOData(
        title: 'Twitter title',
        image: 'https://cdn.example.com/cover.jpg',
        imageMeta: $imageMeta,
    ));

    expect($output)->toContain('<meta name="twitter:card" content="summary_large_image">');
});

it('uses summary_large_image for remote images without imageMeta', function (): void {
    $output = renderSeo(new SEOData(
        title: 'Remote image title',
        image: 'https://cdn.example.com/cover.jpg',
    ));

    expect($output)->toContain('<meta name="twitter:card" content="summary_large_image">');
});

it('prefers openGraphTitle for twitter title', function (): void {
    $output = renderSeo(new SEOData(
        title: 'Default title',
        openGraphTitle: 'Share title',
    ));

    expect($output)->toContain('<meta name="twitter:title" content="Share title">');
});

it('renders summary twitter card only for supported dimensions', function (): void {
    $validMeta = new ImageMeta('https://cdn.example.com/cover.jpg');
    $validMeta->width = 500;
    $validMeta->height = 500;

    $valid = renderSeo(new SEOData(
        image: 'https://cdn.example.com/cover.jpg',
        imageMeta: $validMeta,
    ));

    expect($valid)
        ->toContain('<meta name="twitter:card" content="summary">')
        ->toContain('<meta name="twitter:image:width" content="500">')
        ->toContain('<meta name="twitter:image:height" content="500">');

    $invalidMeta = new ImageMeta('https://cdn.example.com/cover.jpg');
    $invalidMeta->width = 100;
    $invalidMeta->height = 100;

    $invalid = renderSeo(new SEOData(
        image: 'https://cdn.example.com/cover.jpg',
        imageMeta: $invalidMeta,
    ));

    expect($invalid)->not->toContain('twitter:card');
});

it('drops unsafe canonical, sitemap, image, and hreflang urls', function (): void {
    config()->set('seo.canonical_link', true);
    config()->set('seo.sitemap', 'javascript:alert(1)');

    $output = renderSeo(new SEOData(
        title: 'Safe page',
        url: 'https://example.com/post',
        canonicalUrl: 'javascript:alert(1)',
        image: 'javascript:alert(1)',
        lang: [
            'en' => 'https://example.com/en/post',
            'fr' => 'javascript:alert(1)',
            'de' => '/de/post',
            'es' => '',
        ],
    ));

    expect($output)
        ->toContain('<link rel="canonical" href="https://example.com/post">')
        ->not->toContain('javascript:')
        ->not->toContain('rel="sitemap"')
        ->not->toContain('name="image"')
        ->toContain('<link rel="alternate" hreflang="en" href="https://example.com/en/post">')
        ->toContain('<link rel="alternate" hreflang="de" href="/de/post">')
        ->not->toContain('hreflang="fr"')
        ->not->toContain('hreflang="es"');
});

it('allows protocol-relative and http sitemap urls', function (): void {
    config()->set('seo.sitemap', 'https://example.com/sitemap.xml');

    $https = renderSeo(new SEOData(url: 'https://example.com/post'));

    expect($https)->toContain('href="https://example.com/sitemap.xml"');

    config()->set('seo.sitemap', '//cdn.example.com/sitemap.xml');

    $protocolRelative = renderSeo(new SEOData(url: 'https://example.com/post'));

    expect($protocolRelative)->toContain('href="//cdn.example.com/sitemap.xml"');

    config()->set('seo.sitemap', 'http://example.com/sitemap.xml');

    $http = renderSeo(new SEOData(url: 'https://example.com/post'));

    expect($http)->toContain('href="http://example.com/sitemap.xml"');

    config()->set('seo.sitemap', 'sitemaps/main.xml');

    $relative = renderSeo(new SEOData(url: 'https://example.com/post'));

    expect($relative)->toContain('href="sitemaps/main.xml"');
});

it('renders large image twitter card only for supported dimensions', function (): void {
    $validMeta = new ImageMeta('https://cdn.example.com/cover.jpg');
    $validMeta->width = 1200;
    $validMeta->height = 630;

    $valid = renderSeo(new SEOData(
        image: 'https://cdn.example.com/cover.jpg',
        imageMeta: $validMeta,
    ));

    expect($valid)
        ->toContain('<meta name="twitter:card" content="summary_large_image">')
        ->toContain('<meta name="twitter:image:width" content="1200">')
        ->toContain('<meta name="twitter:image:height" content="630">');

    $invalidMeta = new ImageMeta('https://cdn.example.com/cover.jpg');
    $invalidMeta->width = 200;
    $invalidMeta->height = 100;

    $invalid = renderSeo(new SEOData(
        image: 'https://cdn.example.com/cover.jpg',
        imageMeta: $invalidMeta,
    ));

    expect($invalid)->not->toContain('twitter:card');
});
