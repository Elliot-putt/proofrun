<?php

namespace App\Data\Seo;

use Spatie\LaravelData\Data;

class SeoData extends Data
{
    /** @param array<string, mixed>|null $structuredData */
    public function __construct(
        public string $siteName,
        public string $title,
        public string $description,
        public string $canonical,
        public bool $indexable,
        public string $image,
        public int $imageWidth,
        public int $imageHeight,
        public string $imageAlt,
        public ?array $structuredData,
    ) {
    }
}
