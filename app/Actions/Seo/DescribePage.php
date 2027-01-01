<?php

namespace App\Actions\Seo;

use App\Data\Seo\SeoData;
use App\Services\Seo\SiteUrl;
use Illuminate\Http\Request;

class DescribePage
{
    public function __construct(private readonly SiteUrl $site)
    {
    }

    public function handle(Request $request): SeoData
    {
        $name = (string) config('app.name');
        $page = config('seo.pages.'.$request->route()?->getName(), []);
        $indexable = $this->indexable($request);
        $description = $page['description'] ?? config('seo.description');

        return new SeoData(
            siteName: $name,
            title: isset($page['title']) ? "{$name} - {$page['title']}" : $name,
            description: $description,
            canonical: $this->site->to($request->getPathInfo()),
            indexable: $indexable,
            image: $this->site->to(config('seo.image.path')),
            imageWidth: config('seo.image.width'),
            imageHeight: config('seo.image.height'),
            imageAlt: config('seo.image.alt'),
            structuredData: $indexable ? $this->structuredData($name, $description, $request->routeIs('welcome')) : null,
        );
    }

    public function indexable(Request $request): bool
    {
        return (bool) config('seo.pages.'.$request->route()?->getName().'.index', false);
    }

    /** @return array<string, mixed> */
    private function structuredData(string $name, string $description, bool $withFaq): array
    {
        $home = $this->site->to();
        $organisation = ['@id' => $home.'#organization'];

        $faq = [
            '@type' => 'FAQPage',
            '@id' => $home.'#faq',
            'mainEntity' => array_map(fn (array $item) => [
                '@type' => 'Question',
                'name' => $item['question'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['answer']],
            ], config('seo.faq')),
        ];

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'Organization',
                    ...$organisation,
                    'name' => $name,
                    'url' => $home,
                    'logo' => $this->site->to(config('seo.logo')),
                ],
                [
                    '@type' => 'WebSite',
                    '@id' => $home.'#website',
                    'name' => $name,
                    'url' => $home,
                    'description' => config('seo.description'),
                    'inLanguage' => app()->getLocale(),
                    'publisher' => $organisation,
                ],
                [
                    '@type' => 'SoftwareApplication',
                    '@id' => $home.'#software',
                    'name' => $name,
                    'url' => $home,
                    'description' => $description,
                    'applicationCategory' => 'DeveloperApplication',
                    'applicationSubCategory' => 'Automated browser testing',
                    'operatingSystem' => 'Web',
                    'image' => $this->site->to(config('seo.image.path')),
                    'isAccessibleForFree' => true,
                    'license' => 'https://opensource.org/license/mit',
                    'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'USD'],
                    'featureList' => config('seo.features'),
                    'publisher' => $organisation,
                ],
                ...($withFaq ? [$faq] : []),
            ],
        ];
    }
}
