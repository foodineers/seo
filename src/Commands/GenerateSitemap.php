<?php

declare(strict_types=1);

namespace Foodineers\SEO\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;
use UnexpectedValueException;

#[Description('Generate XML sitemaps from PHP definitions')]
#[Signature('sitemap:generate {--from=resources/sitemaps : Directory of PHP sitemap definitions} {--to=storage/framework/sitemaps : Directory for generated XML}')]
final class GenerateSitemap extends Command
{
    public function handle(): int
    {
        $from = $this->directory($this->option('from'), 'resources/sitemaps');
        $to = $this->directory($this->option('to'), 'storage/framework/sitemaps');

        if (! is_dir($from)) {
            return self::SUCCESS;
        }

        File::ensureDirectoryExists($to);

        foreach (File::files($from) as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $path = $file->getPathname();

            /** @var array<int, Url> $entries */
            $entries = $this->loadEntries($path);

            $sitemap = Sitemap::create();

            foreach ($entries as $entry) {
                $entry->setUrl(url((string) $entry->url));
                $sitemap->add($entry);
            }

            $sitemap->writeToFile("{$to}/{$file->getFilenameWithoutExtension()}.xml");
        }

        return self::SUCCESS;
    }

    private function directory(mixed $option, string $default): string
    {
        $path = is_string($option) && $option !== '' ? $option : $default;
        $path = str_replace('\\', '/', $path);

        if (preg_match('#^([A-Za-z]:)?/#', $path) === 1) {
            return $path;
        }

        return str_replace('\\', '/', base_path($path));
    }

    /**
     * @return array<int, Url>
     */
    private function loadEntries(string $file): array
    {
        $entries = include $file;

        if (! is_array($entries) && is_callable($entries)) {
            $entries = $entries();
        }

        throw_unless(
            is_array($entries),
            UnexpectedValueException::class,
            "{$file} must return an array of " . Url::class . ' or a callable that returns that array.'
        );

        foreach ($entries as $i => $entry) {
            if (is_array($entry) && array_key_exists('url', $entry) && is_string($entry['url'])) {
                $entries[$i] = Url::create($entry['url']);

                continue;
            }

            if (! $entry instanceof Url) {
                $type = get_debug_type($entry);
                throw new UnexpectedValueException(
                    "{$file} entry #{$i} must be an instance of " . Url::class . " or an array with a 'url' key, {$type} given."
                );
            }
        }

        /** @var array<int, Url> $entries */
        return $entries;
    }
}
