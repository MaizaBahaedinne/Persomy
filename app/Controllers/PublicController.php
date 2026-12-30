<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Lang;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Certification;
use App\Models\Page;
use App\Models\Project;
use App\Models\Service;
use App\Models\Testimonial;
use App\Services\Seo;

final class PublicController extends Controller
{
    /** Pages administrables listées dans le sitemap : slug de page => chemin localisé. */
    private const SITEMAP_PAGES = [
        'home' => '',
        'about' => 'about',
        'services' => 'services',
        'portfolio' => 'portfolio',
        'blog' => 'blog',
        'contact' => 'contact',
        'legal' => 'legal',
        'privacy' => 'privacy',
    ];

    /** Nombre d'articles par page du blog. */
    private const POSTS_PER_PAGE = 9;

    public function root(Request $request, array $params): Response
    {
        return $this->redirect('/' . Lang::defaultLocale() . '/');
    }

    public function home(Request $request, array $params): Response
    {
        $locale = Lang::locale();
        $page = $this->page('home');
        // Projets à la une : jamais de projet de démonstration (fictif) sur l'accueil.
        $real = static fn(array $list): array => array_values(array_filter($list, static fn(array $p): bool => (int) $p['is_demo'] !== 1));
        $projects = $real(Project::published($locale, null, 6, true)) ?: $real(Project::published($locale, null, 6));
        $projects = array_slice($projects, 0, 3);
        $services = Service::localized($locale);

        $meta = $this->meta($page, '', 'home', true);
        $meta['jsonld'] = Seo::graph($this->siteNodes((string) $meta['description'], $services));

        return $this->view('public/home', [
            'meta' => $meta,
            'page' => $page,
            'services' => $services,
            'projects' => $projects,
            'clients' => $this->safely(static fn(): array => Project::clientLogos()),
            'posts' => blog_enabled() ? $this->safely(static fn(): array => BlogPost::published($locale, null, 3)) : [],
            'certifications' => $this->safely(static fn(): array => Certification::published($locale)),
            'testimonials' => $this->safely(static fn(): array => Testimonial::published(6)),
        ]);
    }

    public function about(Request $request, array $params): Response
    {
        $page = $this->page('about');
        // Réalisations réelles (jamais de démonstration), affichées en cartes sous la section « réalisations ».
        $locale = Lang::locale();
        $projects = array_values(array_filter(
            $this->safely(static fn(): array => Project::published($locale, null, 6)),
            static fn(array $p): bool => (int) $p['is_demo'] !== 1
        ));
        return $this->view('public/about', [
            'meta' => $this->meta($page, 'about', 'about'),
            'page' => $page,
            'projects' => array_slice($projects, 0, 3),
            'certifications' => $this->safely(static fn(): array => Certification::published($locale)),
        ]);
    }

    public function services(Request $request, array $params): Response
    {
        $page = $this->page('services');
        $services = Service::localized(Lang::locale());
        $meta = $this->meta($page, 'services', 'services');
        if ($services) {
            $meta['jsonld']['@graph'][] = Seo::serviceList(
                array_map(static fn(array $s): array => [$s['t']['title'], (string) $s['t']['summary']], $services)
            );
        }
        return $this->view('public/services', [
            'meta' => $meta,
            'page' => $page,
            'services' => $services,
        ]);
    }

    public function service(Request $request, array $params): Response
    {
        $locale = Lang::locale();
        $parentSlug = isset($params['parent']) ? (string) $params['parent'] : null;
        $service = Service::pageBySlug((string) $params['slug'], $locale, $parentSlug);
        if ($service === null) {
            // Service devenu sous-service : son ancienne adresse renvoie vers la nouvelle.
            $moved = $parentSlug === null ? Service::movedPath((string) $params['slug']) : null;
            if ($moved !== null) {
                return $this->redirect(lurl($moved), 301);
            }
            $this->abort(404);
        }
        $t = $service['t'];
        $path = $service['path'];
        $crumbs = [[t('nav.home'), abs_url(lurl(''))], [t('nav.services'), abs_url(lurl('services'))]];
        if (!empty($service['parent']) && $service['parent']['title'] !== '') {
            $crumbs[] = [$service['parent']['title'], abs_url(lurl($service['parent']['has_page'] ? $service['parent']['path'] : 'services'))];
        }
        $crumbs[] = [(string) $t['title'], abs_url(lurl($path))];
        $project = null;
        if (!empty($service['project_id'])) {
            $project = Project::publishedById((int) $service['project_id'], $locale);
            if ($project !== null && (int) $project['is_demo'] === 1) {
                $project = null;
            }
        }
        $faq = parse_faq((string) $t['faq']);
        $meta = [
            'title' => trim((string) $t['meta_title']) !== '' ? (string) $t['meta_title'] : (string) $t['title'],
            'description' => trim((string) $t['meta_description']) !== '' ? (string) $t['meta_description'] : truncate((string) $t['summary']),
            'path' => $path,
            'nav' => 'services',
            'jsonld' => Seo::graph([Seo::breadcrumbs($crumbs)]),
        ];
        $meta['jsonld']['@graph'][] = Seo::service((string) $t['title'], (string) $meta['description'], abs_url(lurl($path)));
        if ($faq) {
            $meta['jsonld']['@graph'][] = Seo::faqPage($faq, abs_url(lurl($path)));
        }
        return $this->view('public/service', ['meta' => $meta, 'service' => $service, 'project' => $project, 'faq' => $faq]);
    }

    public function portfolio(Request $request, array $params): Response
    {
        $locale = Lang::locale();
        $page = $this->page('portfolio');
        $categories = Category::localized($locale);
        $selected = $request->query('category');
        $validSlugs = array_column($categories, 'slug');
        $selected = in_array($selected, $validSlugs, true) ? $selected : null;

        $projects = Project::published($locale, $selected);
        $usedCategories = array_column(Project::published($locale), 'category_slug');
        $categories = array_values(array_filter(
            $categories,
            static fn(array $c): bool => in_array($c['slug'], $usedCategories, true)
        ));

        return $this->view('public/portfolio', [
            'meta' => $this->meta($page, 'portfolio', 'portfolio'),
            'page' => $page,
            'projects' => $projects,
            'categories' => $categories,
            'selected' => $selected,
        ]);
    }

    public function project(Request $request, array $params): Response
    {
        $project = Project::publishedBySlug((string) $params['slug'], Lang::locale());
        if ($project === null) {
            $this->abort(404);
        }
        $t = $project['t'];
        return $this->view('public/project', [
            'meta' => [
                'title' => $t['title'],
                'description' => truncate($t['summary'] !== '' ? $t['summary'] : (string) $t['description']),
                'path' => 'portfolio/' . $project['slug'],
                'nav' => 'portfolio',
                'image' => $project['main_image'] ? '/uploads/projects/' . $project['main_image'] : null,
                'type' => 'article',
                'jsonld' => Seo::graph([
                    Seo::creativeWork(
                        (string) $t['title'],
                        truncate($t['summary'] !== '' ? $t['summary'] : (string) $t['description']),
                        abs_url(lurl('portfolio/' . $project['slug'])),
                        $project['main_image'] ? abs_url('/uploads/projects/' . $project['main_image']) : null,
                        !empty($project['website_url']) ? (string) $project['website_url'] : null,
                        $t['_locale'] ?? null
                    ),
                    Seo::breadcrumbs([
                        [t('nav.home'), abs_url(lurl(''))],
                        [t('nav.portfolio'), abs_url(lurl('portfolio'))],
                        [$t['title'], abs_url(lurl('portfolio/' . $project['slug']))],
                    ]),
                ]),
            ],
            'project' => $project,
            'testimonial' => $this->safely(static fn(): array => array_filter([Testimonial::forProject((int) $project['id'])]))[0] ?? null,
        ]);
    }

    public function blog(Request $request, array $params): Response
    {
        $locale = Lang::locale();
        $page = Page::get('blog', $locale) ?? [
            'title' => t('blog.title'),
            'intro' => t('blog.intro'),
            'meta_title' => '',
            'meta_description' => '',
            'content' => '',
        ];

        $categories = BlogCategory::withPublishedPosts($locale);
        $selected = $request->query('category');
        $selected = in_array($selected, array_column($categories, 'slug'), true) ? $selected : null;

        $total = BlogPost::countPublished($selected);
        $pages = max(1, (int) ceil($total / self::POSTS_PER_PAGE));
        $current = min($pages, max(1, (int) $request->query('page')));
        $posts = BlogPost::published($locale, $selected, self::POSTS_PER_PAGE, ($current - 1) * self::POSTS_PER_PAGE);

        // Canonical propre à chaque page filtrée/paginée ; titre distinct dès la page 2.
        $meta = $this->meta($page, 'blog', 'blog');
        if (!blog_enabled()) {
            $meta['noindex'] = true; // moins de BLOG_MIN_POSTS articles : page non indexée
        }
        $meta['query'] = http_build_query(array_filter(
            ['category' => $selected, 'page' => $current > 1 ? $current : null],
            static fn($v): bool => $v !== null
        ));
        if ($current > 1) {
            $meta['title'] .= ' — ' . t('blog.page', ['n' => $current, 'total' => $pages]);
        }

        return $this->view('public/blog', [
            'meta' => $meta,
            'page' => $page,
            'posts' => $posts,
            'categories' => $categories,
            'selected' => $selected,
            'current' => $current,
            'pages' => $pages,
        ]);
    }

    public function blogPost(Request $request, array $params): Response
    {
        $locale = Lang::locale();
        $post = BlogPost::publishedBySlug((string) $params['slug'], $locale);
        if ($post === null) {
            $this->abort(404);
        }
        $t = $post['t'];
        $path = 'blog/' . $post['slug'];
        $description = $t['meta_description'] !== ''
            ? $t['meta_description']
            : truncate($t['excerpt'] !== '' ? $t['excerpt'] : (string) preg_replace('/[#*\[\]()\-]+/u', ' ', (string) $t['content']));
        $image = $post['cover_image'] ? '/uploads/blog/' . $post['cover_image'] : null;
        $siteName = (string) setting('site_name', 'Persomy');
        $author = trim((string) $post['author']);

        $jsonld = [
            '@type' => 'BlogPosting',
            'headline' => $t['title'],
            'description' => $description,
            'inLanguage' => $t['_locale'] ?? $locale,
            'datePublished' => date('c', (int) strtotime((string) $post['published_at'])),
            'dateModified' => date('c', (int) strtotime((string) ($post['updated_at'] ?? $post['published_at']))),
            'mainEntityOfPage' => abs_url(lurl($path)),
            'author' => $author !== '' ? ['@type' => 'Person', 'name' => $author] : ['@type' => 'Organization', 'name' => $siteName],
            'publisher' => Seo::orgRef(),
        ];
        if ($image !== null) {
            $jsonld['image'] = abs_url($image);
        }
        $jsonld = Seo::graph([$jsonld, Seo::breadcrumbs([
            [t('nav.home'), abs_url(lurl(''))],
            [t('nav.blog'), abs_url(lurl('blog'))],
            [$t['title'], abs_url(lurl($path))],
        ])]);

        return $this->view('public/blog_post', [
            'meta' => [
                'title' => $t['meta_title'] !== '' ? $t['meta_title'] : $t['title'],
                'description' => $description,
                'path' => $path,
                'nav' => 'blog',
                'image' => $image,
                'type' => 'article',
                'published_time' => $post['published_at'],
                'jsonld' => $jsonld,
            ],
            'post' => $post,
            'related' => BlogPost::related($post, $locale, 3),
        ]);
    }

    public function blogFeed(Request $request, array $params): Response
    {
        $locale = Lang::locale();
        $siteName = (string) setting('site_name', 'Persomy');
        $selfUrl = abs_url(lurl('blog/rss.xml'));

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">' . "\n<channel>\n"
            . '  <title>' . $this->xml($siteName . ' — ' . t('blog.title')) . "</title>\n"
            . '  <link>' . $this->xml(abs_url(lurl('blog'))) . "</link>\n"
            . '  <description>' . $this->xml(t('blog.intro')) . "</description>\n"
            . '  <language>' . $this->xml($locale) . "</language>\n"
            . '  <atom:link href="' . $this->xml($selfUrl) . '" rel="self" type="application/rss+xml"/>' . "\n";

        foreach (BlogPost::published($locale, null, 20) as $post) {
            $t = $post['t'];
            $url = $this->xml(abs_url(lurl('blog/' . $post['slug'])));
            $xml .= "  <item>\n"
                . '    <title>' . $this->xml($t['title']) . "</title>\n"
                . '    <link>' . $url . "</link>\n"
                . '    <guid isPermaLink="true">' . $url . "</guid>\n"
                . '    <pubDate>' . date(DATE_RSS, (int) strtotime((string) $post['published_at'])) . "</pubDate>\n"
                . '    <description>' . $this->xml($t['excerpt'] !== '' ? $t['excerpt'] : truncate((string) $t['content'], 300)) . "</description>\n"
                . "  </item>\n";
        }

        return Response::text($xml . "</channel>\n</rss>\n", 'application/rss+xml; charset=UTF-8');
    }

    public function legal(Request $request, array $params): Response
    {
        return $this->legalPage('legal');
    }

    public function privacy(Request $request, array $params): Response
    {
        return $this->legalPage('privacy');
    }

    /** Pages légales : tant qu'elles sont incomplètes, aucun marqueur n'est affiché et elles ne sont pas indexées. */
    private function legalPage(string $slug): Response
    {
        $page = $this->page($slug);
        $meta = $this->meta($page, $slug, '');
        $pending = page_pending($page);
        if ($pending) {
            $meta['noindex'] = true;
            $meta['description'] = '';
        }
        return $this->view('public/page', ['meta' => $meta, 'page' => $page, 'pending' => $pending]);
    }

    public function sitemap(Request $request, array $params): Response
    {
        $locales = Lang::supported();
        $default = Lang::defaultLocale();
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";

        $entries = [];
        foreach (self::SITEMAP_PAGES as $slug => $path) {
            if ($slug === 'blog' && !blog_enabled()) {
                continue;
            }
            $sitemapPage = Page::get($slug, $default);
            if ($sitemapPage === null || (in_array($slug, ['legal', 'privacy'], true) && page_pending($sitemapPage))) {
                continue;
            }
            $entries[] = [$path, $sitemapPage['updated_at'] ?? null];
        }
        // Pages services publiées (contenu renseigné) : date réelle de dernière modification du service.
        foreach ($this->safely(static fn(): array => Service::publishedPages($default)) as $service) {
            $entries[] = [$service['path'], $service['updated_at']];
        }
        foreach (Project::published($default) as $project) {
            $entries[] = ['portfolio/' . $project['slug'], $project['updated_at']];
        }
        foreach (blog_enabled() ? $this->safely(static fn(): array => BlogPost::sitemapEntries()) : [] as $post) {
            $entries[] = ['blog/' . $post['slug'], $post['updated_at']];
        }

        foreach ($entries as [$path, $lastmod]) {
            foreach ($locales as $locale) {
                $xml .= "  <url>\n    <loc>" . $this->xml(abs_url(lurl($path, $locale))) . "</loc>\n";
                if ($lastmod) {
                    $xml .= '    <lastmod>' . $this->xml(date('Y-m-d', (int) strtotime((string) $lastmod))) . "</lastmod>\n";
                }
                foreach ($locales as $alt) {
                    $xml .= '    <xhtml:link rel="alternate" hreflang="' . $alt . '" href="' . $this->xml(abs_url(lurl($path, $alt))) . "\"/>\n";
                }
                $xml .= '    <xhtml:link rel="alternate" hreflang="x-default" href="' . $this->xml(abs_url(lurl($path, $default))) . "\"/>\n";
                $xml .= "  </url>\n";
            }
        }
        return Response::text($xml . '</urlset>' . "\n", 'application/xml; charset=UTF-8');
    }

    private function xml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function page(string $slug): array
    {
        $page = Page::get($slug, Lang::locale());
        if ($page === null) {
            $this->abort(404);
        }
        return $page;
    }

    private function meta(array $page, string $path, string $nav, bool $fullTitle = false): array
    {
        $description = $page['meta_description'] !== '' ? $page['meta_description'] : truncate((string) $page['intro']);
        $meta = [
            'title' => $page['meta_title'] !== '' ? $page['meta_title'] : $page['title'],
            'full_title' => $fullTitle && $page['meta_title'] !== '',
            'description' => $description,
            'path' => $path,
            'nav' => $nav,
        ];
        if ($path !== '') {
            $meta['jsonld'] = Seo::graph([Seo::breadcrumbs([
                [t('nav.home'), abs_url(lurl(''))],
                [$page['title'], abs_url(lurl($path))],
            ])]);
        }
        return $meta;
    }

    /** Organisation + site web (données structurées de la page d'accueil). */
    private function siteNodes(string $description, array $services): array
    {
        $clean = static fn(?string $v): ?string => is_placeholder($v) ? null : trim((string) $v);
        $linkedin = $clean(setting('linkedin_url'));
        return Seo::siteNodes([
            'name' => (string) setting('site_name', 'Persomy'),
            'url' => abs_url('/'),
            'logo' => abs_url('/assets/img/icon-512.png'),
            'description' => has_placeholder($description) ? '' : $description,
            'locales' => Lang::supported(),
            'email' => $clean(setting('contact_email')),
            'phone' => $clean(setting('contact_phone')),
            'linkedin' => $linkedin !== null && str_starts_with($linkedin, 'https://') ? $linkedin : null,
            'legal_name' => $clean(setting('legal_name')),
            'founder' => $clean(setting('founder_name')),
            'founding_date' => $clean(setting('founding_date')),
            'services' => array_map(static fn(array $s): string => $s['t']['title'], $services),
            'offices' => [
                ['Paris', 'FR', $clean(setting('address_paris'))],
                ['Tunis', 'TN', $clean(setting('address_tunis'))],
            ],
        ]);
    }

    /** Exécute une lecture non essentielle (ex. blog avant migration) sans casser la page. */
    private function safely(callable $read): array
    {
        try {
            return $read();
        } catch (\Throwable $e) {
            Logger::error('Lecture optionnelle indisponible', ['error' => get_class($e)]);
            return [];
        }
    }
}
