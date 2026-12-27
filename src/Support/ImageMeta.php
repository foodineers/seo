<?php

declare(strict_types=1);

namespace Foodineers\SEO\Support;

use const FILTER_VALIDATE_URL;

use Exception;

final class ImageMeta
{
    public ?int $width = null;

    public ?int $height = null;

    public function __construct(string $path)
    {
        if (self::isAbsoluteUrl($path)) {
            return;
        }

        $publicPath = public_path($path);
        $root = realpath(public_path());
        $resolved = realpath($publicPath);

        if (! is_string($root) || ! is_string($resolved) || ! str_starts_with($resolved, $root . DIRECTORY_SEPARATOR) || ! is_file($resolved)) {
            report_if(! is_string($resolved) || (is_string($root) && str_starts_with($resolved, $root . DIRECTORY_SEPARATOR)), new Exception("Path {$publicPath} is not a file."));

            return;
        }

        $size = getimagesize($resolved);

        if ($size === false) {
            return;
        }

        $this->width = $size[0];
        $this->height = $size[1];
    }

    public static function isAbsoluteUrl(string $value): bool
    {
        return filter_var(str_replace(' ', '%20', $value), FILTER_VALIDATE_URL) !== false;
    }
}
