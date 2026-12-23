---
name: seo-blade-directive
description: Use when adding or editing SEO head tags in a Laravel Blade view with foodineers/seo — the `@seo(...)` and `@seoData` directives, every `@seo` input (title, description, image, type, publishedAt, lang, schema, noindex, ...), what HTML each one produces, config fallbacks, and common mistakes.
metadata:
  author: Foodineers
  tags:
    - laravel
    - seo
    - blade
    - opengraph
    - json-ld
---

# `@seo` Blade directive (foodineers/seo)

Two directives, always used together inside `<head>`:

```blade
<head>
    @seo(title: $post->title, description: $post->excerpt)
    @seoData
</head>
```

- `@seo(...)` stores data. It compiles to `SEOService::setData(new SEOData(...))`.
- `@seoData` prints every tag. It compiles to `echo SEOService::render()`.
- `@seo` must run **before** `@seoData`. Anything that executes earlier works: top of a child view, inside a `@section` of a child view, or a component slot. Placing `@seo` after `@seoData` in the same template renders nothing useful.
- `@seoData` prints `<title>`, so do **not** write your own `<title>`, description, OG, Twitter, canonical or robots tags.

## Rules for the arguments

1. The text inside `@seo( )` is pasted into `new SEOData( )`. Use **named arguments only** (`title: 'x'`). It can span several lines.
2. `@seo($data)` is wrong. To pass a prebuilt object, use PHP: `app(SEOService::class)->setData($data)`.
3. Pass only what you know. Omitted values stay `null` so config fallbacks apply. `@seo()` with no args is valid.
4. Use fully qualified class names or `@use` for anything non-scalar (`Schema`, `Carbon`, `ImageMeta`).
5. Calling `@seo` twice replaces the first call (last one wins). It does not merge.
6. With no `@seo` at all, `@seoData` emits only `<title>{seo.site_name}</title>` and `<meta name="robots" content="noindex, nofollow, noarchive">`. This is intentional. Don't invent titles to avoid it.

## All inputs

| Argument | Type | Default | Effect |
|---|---|---|---|
| `title` | `?string` | `null` | `<title>` (trimmed), `og:title`, `twitter:title` |
| `openGraphTitle` | `?string` | `null` | Replaces `og:title` and `twitter:title` only. `<title>` unchanged |
| `description` | `?string` | config `seo.description.fallback` | `meta description`, `og:description`, `twitter:description` |
| `author` | `?string` | config `seo.author.fallback` | `meta author` |
| `image` | `?string` | config `seo.image.fallback` | `meta image`, `og:image`, Twitter card image. See Images |
| `url` | `?string` | `request()->path()` | Passed through `url()`. Drives `og:url` and canonical |
| `canonicalUrl` | `?string` | normalized `url` | `<link rel="canonical">`. Only if `seo.canonical_link` is true |
| `type` | `?string` | `'website'` | `og:type`. `'article'` unlocks the four article fields below |
| `publishedAt` | `?CarbonInterface` | `null` | `article:published_at` (ISO 8601). Only if `type: 'article'` |
| `modifiedAt` | `?CarbonInterface` | `null` | `article:modified_at` (ISO 8601). Only if `type: 'article'` |
| `section` | `?string` | `null` | `article:section`. Only if `type: 'article'` |
| `tags` | `?list<string>` | `null` | One `article:tag` per item. Only if `type: 'article'` |
| `siteName` | `?string` | config `seo.site_name` | `og:site_name` |
| `locale` | `?string` | `app()->getLocale()` | `og:locale` |
| `twitterUsername` | `?string` | config `seo.twitter.@username` | `twitter:site`. Include the `@` yourself. Only the config value gets `@` added. Omitted if empty |
| `robots` | `?string` | config `seo.robots.default` | `meta robots` content |
| `noindex` | `bool` | `false` | `true` forces robots to `noindex, nofollow` |
| `lang` | `array<string,string>` | `[]` | One `<link rel="alternate" hreflang="key" href="value">` per entry |
| `schema` | `list<BaseType\|Graph>` | `[]` | JSON-LD `<script>`. See Schema |
| `imageMeta` | `?ImageMeta` | auto | Advanced. Normally computed from a relative `image`. Don't pass it |

## Behaviors worth knowing

### Robots
- `noindex: true` beats `robots: '...'`. Use it for drafts and private pages.
- If config `seo.robots.force_default` is `true`, the config default is used and the `robots` / `noindex` arguments are ignored.
- The robots tag is always emitted first.

### URLs
- `url` and `canonicalUrl` are for the *current* page. Leave `url` out unless the request path is not the public URL.
- `canonicalUrl` is used as given. It is not run through `url()`, so pass an absolute URL.
- `lang` values are used as given. Pass absolute URLs. Include `'x-default'` when relevant.

### Images
- Relative path (`/images/a.jpg`): the file is read from `public_path()` to get width and height, then output via `secure_url()`. A missing file is reported and the image is emitted without dimensions.
- Absolute URL (`https://cdn.../a.jpg`): used as-is, no size probe, no `og:image:width/height`.
- Twitter card choice:
  - Known size, ratio below 1.5: `summary` (needs at least 144x144).
  - Known size, ratio 1.5 or more: `summary_large_image` (needs at least 300x157).
  - Images over 4096px or below the minimum emit **no** `twitter:card` / `twitter:image` tags at all.
  - Absolute URL (size unknown): `summary_large_image`.
  - No image, or the config fallback image: `twitter:card=summary` with no image tag.

### Article pages
Set `type: 'article'` first. Without it, `publishedAt`, `modifiedAt`, `section` and `tags` are silently ignored.

### Schema (JSON-LD)
- Only `Spatie\SchemaOrg` objects (`Schema::...()`) or `Spatie\SchemaOrg\Graph` are accepted. Arrays, closures and strings throw `InvalidArgumentException`.
- `[]` outputs nothing. One type outputs one `<script type="application/ld+json">`. Several types are merged into one `Graph`. A `Graph` instance is emitted as-is.

### Output order
robots, canonical, sitemap (from config), description, author, title, image, Open Graph, Twitter, hreflang alternates, JSON-LD.

## Recipes

Minimal page:

```blade
@seo(title: 'Contact', description: 'Get in touch')
@seoData
```

Draft or private page (no indexing):

```blade
@seo(title: $draft->title, noindex: true)
@seoData
```

Article with social image, hreflang and structured data:

```blade
@use('Spatie\SchemaOrg\Schema')

@seo(
    title: $post->title,
    openGraphTitle: $post->social_title,
    description: $post->excerpt,
    image: $post->cover_path,
    type: 'article',
    publishedAt: $post->published_at,
    modifiedAt: $post->updated_at,
    section: $post->category?->name,
    tags: $post->tags->pluck('name')->all(),
    canonicalUrl: $post->canonical_url,
    lang: [
        'en' => route('post.show', ['en', $post]),
        'it' => route('post.show', ['it', $post]),
        'x-default' => route('post.show', ['en', $post]),
    ],
    schema: [
        Schema::article()->headline($post->title),
        Schema::organization()->name(config('app.name')),
    ],
)
@seoData
```

Same data from PHP (controllers, tests, non-Blade):

```php
app(SEOService::class)->setData(new SEOData(title: 'Home', description: '...'));
echo app(SEOService::class)->render();
```

## Common mistakes

| Mistake | Fix |
|---|---|
| `@seo($data)` or `@seo(['title' => 'x'])` | Named args: `@seo(title: 'x')`, or `SEOService::setData()` in PHP |
| Only `@seo`, no `@seoData` (or the reverse) | Always use both, `@seo` first |
| Own `<title>` / `<meta name="description">` in the layout | Delete them, the package emits them |
| `publishedAt` / `tags` with no output | Add `type: 'article'` |
| `publishedAt: '2026-01-01'` | Must be a Carbon instance (`CarbonInterface`), not a string |
| `schema: [['@type' => ...]]` or closures | Use `Schema::...()` or `Graph` objects |
| `twitterUsername: 'me'` | Pass `'@me'` in `@seo`. Only the config value (`seo.twitter.@username`, no `@`) gets the prefix added |
| `noindex: true` ignored | `seo.robots.force_default` is on |
| Page shows only site name and `noindex` | No `@seo` ran before `@seoData` |
| Relative `canonicalUrl` | Pass an absolute URL, it is not rewritten |

## Config (`config/seo.php`)

`site_name`, `sitemap` (path or URL, emitted as `<link rel="sitemap">`), `canonical_link` (bool), `robots.default`, `robots.force_default`, `description.fallback`, `image.fallback`, `author.fallback`, `twitter.@username`. Publish with `php artisan vendor:publish --tag=seo-config`.
