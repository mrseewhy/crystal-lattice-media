<?php
declare(strict_types=1);
require_once __DIR__ . "/blocks.php";
require_once __DIR__ . "/../models/Content.php";
require_once __DIR__ . "/../models/Media.php";
require_once __DIR__ . "/../models/SeoMetadata.php";
final class PageData
{
    public array $config;
    private SeoMetadata $metadata;
    private array $routes;
    private PDO $db;
    private array $imageCache = [];
    public function __construct()
    {
        $this->config = require __DIR__ . "/../seo.config.php";
        $db = require __DIR__ . "/../db.php";
        $this->db = $db;
        $this->metadata = new SeoMetadata($db);
        $this->routes = SeoMetadata::routes();
        $settings = $this->metadata->settings();
        if ($settings) {
            foreach (
                [
                    "site_name" => "name",
                    "description" => "description",
                    "default_image" => "default_image",
                    "language" => "language",
                    "locale" => "locale",
                ]
                as $from => $to
            ) {
                if ($settings[$from] !== "") {
                    $this->config[$to] = $settings[$from];
                }
            }
            $this->config["allow_indexing"] =
                $this->config["allow_indexing"] && !$settings["noindex"];
        }
        if (
            !filter_var($this->config["site_url"], FILTER_VALIDATE_URL) ||
            !in_array(
                parse_url($this->config["site_url"], PHP_URL_SCHEME),
                ["http", "https"],
                true,
            )
        ) {
            throw new RuntimeException(
                "Configure a valid site_url in php/seo.config.php.",
            );
        }
    }
    public function url(string $path): string
    {
        return $this->config["site_url"] . $path;
    }
    public function indexable(): bool
    {
        return $this->config["allow_indexing"] &&
            !in_array(
                strtolower(
                    parse_url($this->config["site_url"], PHP_URL_HOST) ?? "",
                ),
                ["localhost", "127.0.0.1", "::1"],
                true,
            );
    }
    private function base(
        string $path,
        string $title,
        string $description,
        int $status = 200,
    ): array {
        $private = (bool) preg_match(
            '#^/(site-admin|admin|dashboard)(/|$)#',
            $path,
        );
        $displayTitle = $title;
        $intro = $description;
        $metadata =
            !$private && $status === 200 && isset($this->routes[$path])
                ? $this->metadata->page($path)
                : null;
        $title = $metadata["title"] ?? "" ?: $title;
        $description =
            $metadata["description"] ?? "" ?:
            ($description ?:
            $this->config["description"]);
        $index =
            $this->indexable() &&
            !$private &&
            $status === 200 &&
            !($metadata["noindex"] ?? false) &&
            !($this->routes[$path]["noindex"] ?? false);
        return [
            "status" => $status,
            "type" => $private ? "private" : "static",
            "path" => $path,
            "heading" => $displayTitle,
            "intro" => $intro,
            "seo" => [
                "title" => $title,
                "description" => $description,
                "canonical" =>
                    $private || $status !== 200 ? null : $this->url($path),
                "robots" => $index
                    ? "index, follow, max-image-preview:large"
                    : "noindex, " . ($private ? "nofollow" : "follow"),
                "image" =>
                    $metadata["image"] ?? "" ?: $this->config["default_image"],
                "siteName" => $this->config["name"],
                "locale" => $this->config["locale"],
                "language" => $this->config["language"],
                "ogType" => "website",
                "schema" => [],
            ],
        ];
    }
    private function organization(): array
    {
        return [
            "@type" => "Organization",
            "@id" => $this->url("/#organization"),
            "name" => $this->config["name"],
            "url" => $this->url("/"),
        ];
    }
    private function schema(
        array &$page,
        string $type = "WebPage",
        array $extra = [],
    ): void {
        if (!$page["seo"]["canonical"]) {
            return;
        }
        $canonical = $page["seo"]["canonical"];
        $graph = [
            $this->organization(),
            [
                "@type" => "WebSite",
                "@id" => $this->url("/#website"),
                "url" => $this->url("/"),
                "name" => $this->config["name"],
                "publisher" => ["@id" => $this->url("/#organization")],
            ],
            array_merge(
                [
                    "@type" => $type,
                    "@id" => $canonical . "#page",
                    "url" => $canonical,
                    "name" => $page["seo"]["title"],
                    "description" => $page["seo"]["description"],
                    "isPartOf" => ["@id" => $this->url("/#website")],
                ],
                $extra,
            ),
        ];
        if ($type === "Event") {
            $graph[2] = [
                "@type" => "WebPage",
                "@id" => $canonical . "#page",
                "url" => $canonical,
                "name" => $page["seo"]["title"],
                "description" => $page["seo"]["description"],
                "isPartOf" => ["@id" => $this->url("/#website")],
                "mainEntity" => ["@id" => $canonical . "#event"],
            ];
            $graph[] = array_merge(
                [
                    "@type" => "Event",
                    "@id" => $canonical . "#event",
                    "url" => $canonical,
                    "description" => $page["seo"]["description"],
                ],
                $extra,
            );
        }
        $crumbs = [
            [
                "@type" => "ListItem",
                "position" => 1,
                "name" => "Home",
                "item" => $this->url("/"),
            ],
        ];
        if ($page["path"] !== "/") {
            $segments = explode("/", trim($page["path"], "/"));
            $labels = ["about" => "About us", "contact" => "Contact"];
            foreach (ContentModules::all() as $module) {
                $labels[$module["path"]] = $module["label"];
            }
            $base = "/" . $segments[0];
            $crumbs[] = [
                "@type" => "ListItem",
                "position" => 2,
                "name" => $labels[$segments[0]] ?? $page["heading"],
                "item" => count($segments) > 1 ? $this->url($base) : $canonical,
            ];
            if (count($segments) > 1) {
                $crumbs[] = [
                    "@type" => "ListItem",
                    "position" => 3,
                    "name" => $page["heading"],
                    "item" => $canonical,
                ];
            }
        }
        $graph[] = ["@type" => "BreadcrumbList", "itemListElement" => $crumbs];
        $page["seo"]["schema"] = [
            "@context" => "https://schema.org",
            "@graph" => $graph,
        ];
    }
    private function loadImages(PDO $db, array $ids): void
    {
        $ids = array_values(
            array_unique(
                array_filter(
                    array_map("intval", $ids),
                    fn($id) => $id > 0 &&
                        !array_key_exists($id, $this->imageCache),
                ),
            ),
        );
        if (!$ids) {
            return;
        }
        $query = $db->prepare(
            "SELECT id,filename,alt_text,title,width,height FROM media WHERE id IN (" .
                implode(",", array_fill(0, count($ids), "?")) .
                ")",
        );
        $query->execute($ids);
        foreach ($ids as $id) {
            $this->imageCache[$id] = null;
        }
        foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $this->imageCache[(int) $row["id"]] = [
                "url" => "/uploads/" . $row["filename"],
                "alt" => $row["alt_text"],
                "width" => (int) $row["width"],
                "height" => (int) $row["height"],
            ];
        }
    }
    private function profileCover(string $path, ?int $mediaId): ?array
    {
        $image = $this->image($this->db, $mediaId);
        $filename = basename($image['url'] ?? '');
        if ($path === '/' && (!$image || $filename === '72bc20fa8cb7658796e87035a039afbb.webp')) {
            return [
                'url'=>'/brand/speaker.webp', 'width'=>1536, 'height'=>1024,
                'alt'=>'A speaker in an ivory blazer gestures while holding a microphone on a purple-lit stage',
            ];
        }
        if ($path !== '/about-lead-trainer/' || $filename !== '245324f2a4e2beb9994cf13df1ea9b47.webp') return $image;
        $alt = 'Oludolapo Adewale, lead trainer';
        $query = $this->db->prepare('SELECT id FROM media WHERE filename=?');
        $query->execute(['72bc20fa8cb7658796e87035a039afbb.webp']);
        $cover = $this->image($this->db, (int)$query->fetchColumn());
        return $cover ? [...$cover, 'alt'=>$cover['alt'] ?: $alt] : $image;
    }

    private function publishedSummary(string $path, bool $includeBlocks = false): ?array
    {
        $stmt = $this->db->prepare("SELECT kind,content_id FROM original_paths WHERE path=?");
        $stmt->execute([$path]);
        $ref = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$ref) return null;
        $record = (new Content($this->db,$ref['kind']))->find((int)$ref['content_id']);
        if (!$record || $record['effective_status'] !== 'published') return null;
        return [...($includeBlocks ? ['blocks'=>$record['content']] : []), 'url'=>$path, 'title'=>$record['title'], 'excerpt'=>$record['excerpt'],
            'image'=>$this->profileCover($path,$record['featured_media_id']), 'html'=>seoBlocks($record['content'])];
    }

    private function image(PDO $db, ?int $id): ?array
    {
        if (!$id) {
            return null;
        }
        $this->loadImages($db, [$id]);
        return $this->imageCache[$id];
    }
    public function resolve(string $requestPath, string $query = ""): array
    {
        if (
            strlen($requestPath) > 1000 ||
            !str_starts_with($requestPath, "/")
        ) {
            return $this->base(
                "/not-found",
                "Page not found | " . $this->config["name"],
                "The page you requested could not be found.",
                404,
            );
        }
        $path = rtrim($requestPath, "/") ?: "/";
        $brand = $this->config["name"];
        if (preg_match('#^/(site-admin|admin|dashboard)(/|$)#', $path)) {
            return $this->base(
                $path,
                "Sign in | " . $brand,
                "Private site administration.",
            );
        }
        if ($path === '/') {
            parse_str($query, $params);
            $id = filter_var($params['p'] ?? $params['page_id'] ?? null, FILTER_VALIDATE_INT);
            if ($id) {
                $statement = $this->db->prepare("SELECT path FROM imported_sources WHERE source_id=?");
                $statement->execute([$id]);
                if ($target = $statement->fetchColumn()) return [...$this->base($path,'Redirect','',301),'redirect'=>$target];
            }
        }
        if (str_starts_with($path,'/wp-content/uploads/')) {
            $statement = $this->db->prepare("SELECT filename FROM media_permalinks JOIN media ON media.id=media_id WHERE source_path IN (?,?) ORDER BY CASE WHEN source_path=? THEN 0 ELSE 1 END LIMIT 1");
            $statement->execute([$path,preg_replace('/-\d+x\d+(?=\.[a-z]+$)/i','',$path),$path]);
            if ($file = $statement->fetchColumn()) return [...$this->base($path,'Redirect','',301),'redirect'=>'/uploads/'.$file];
        }
        $aliases = ['/blog'=>'/news', '/contact'=>'/contact-us/', '/about'=>'/about-us/', '/home-page'=>'/', '/sitemap_index.xml'=>'/sitemap.xml', '/wp-sitemap.xml'=>'/sitemap.xml'];
        if (isset($aliases[$path])) {
            return [...$this->base($path, 'Redirect', '', 301), 'redirect' => $aliases[$path] . ($query ? '?' . $query : '')];
        }
        if (preg_match('#^(.+)/page/([1-9][0-9]*)$#D', $path, $paging)) {
            $target = $this->resolve($paging[1], 'page=' . $paging[2]);
            if ($target['status'] === 200 && $target['type'] === 'listing')
                return [...$this->base($path, 'Redirect', '', 301), 'redirect'=>$paging[1].'?page='.$paging[2]];
        }
        $statement = $this->db->prepare("SELECT kind,content_id,path FROM original_paths WHERE path=?");
        $statement->execute([$path === '/' ? '/' : $path . '/']);
        $legacy = $statement->fetch(PDO::FETCH_ASSOC);
        $archive = null;
        $routePath = $path;
        if ($legacy) {
            $kind = $legacy['kind'];
            $item = (new Content($this->db, $kind))->find((int)$legacy['content_id']);
            if (!$item) return $this->base($path, 'Page not found', '', 404);
            $routePath = '/' . ContentModules::get($kind)['path'] . '/' . $item['slug'];
            $path = $legacy['path'];
        } else {
            $statement = $this->db->prepare("SELECT label FROM article_archives WHERE path=? LIMIT 1");
            $statement->execute([$path]);
            $archive = $statement->fetchColumn() ?: null;
            if ($archive) $routePath = '/news';
        }
        if (
            !$legacy && !$archive && isset($this->routes[$path]) &&
            !in_array(ltrim($path, "/"), ContentModules::paths(), true)
        ) {
            $route = $this->routes[$path];
            $title = str_replace(
                "{siteName}",
                $brand,
                $route["title"] ?? $route["label"] . " | " . $brand,
            );
            $description =
                $route["description"] ?? $this->config["description"];
            $page = $this->base($path, $title, $description);
            $page["heading"] = $route["heading"] ?? $route["label"];
            $this->schema($page, $route["schema"] ?? "WebPage");
            return $page;
        }
        $kinds = array_flip(ContentModules::paths());
        if (
            preg_match(
                '#^/([a-z][a-z0-9-]*)(?:/([a-z0-9]+(?:-[a-z0-9]+)*))?$#D',
                $routePath,
                $match,
            ) &&
            isset($kinds[$match[1]])
        ) {
            $kind = $kinds[$match[1]];
            $definition = ContentModules::get($kind);
            $label = $definition["label"];
            $profile = $definition["profile"];
            $db = $this->db;
            $table = crudIdentifier($db, $kind);
            if (!isset($match[2])) {
                if (!$archive && !isset($this->routes[$path])) {
                    return $this->base(
                        $path,
                        "Page not found | " . $brand,
                        "This page does not exist.",
                        404,
                    );
                }
                parse_str($query, $params);
                $number = filter_var($params["page"] ?? 1, FILTER_VALIDATE_INT);
                if ($number === false || $number < 1) {
                    return $this->base(
                        $path,
                        "Page not found | " . $brand,
                        "This page does not exist.",
                        404,
                    );
                }
                $visible =
                    "status IN ('published','scheduled') AND publish_at<=?";
                $now = gmdate("Y-m-d H:i:s");
                $arguments = [$now];
                if ($archive) {
                    $visible .= " AND id IN (SELECT article_id FROM article_archives WHERE path=?)";
                    $arguments[] = $path;
                    $label = $archive;
                }
                $stmt = $db->prepare(
                    "SELECT COUNT(*) FROM {$table} WHERE {$visible}",
                );
                $stmt->execute($arguments);
                $total = (int) $stmt->fetchColumn();
                $perPage = in_array($path, ['/education','/health','/sports','/others'], true) ? 10 : 12;
                $pages = max(1, (int) ceil($total / $perPage));
                if ($number > $pages) {
                    return $this->base(
                        $path,
                        "Page not found | " . $brand,
                        "This page does not exist.",
                        404,
                    );
                }
                $offset = ($number - 1) * $perPage;
                $stmt = $db->prepare(
                    "SELECT *, (SELECT path FROM original_paths WHERE kind=? AND content_id={$table}.id) AS original_path FROM {$table} WHERE {$visible} ORDER BY publish_at DESC,id DESC LIMIT {$perPage} OFFSET {$offset}",
                );
                $stmt->execute([$kind, ...$arguments]);
                $rows = [];
                $model = new Content($db, $kind);
                $entries = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $this->loadImages(
                    $db,
                    array_column($entries, "featured_media_id"),
                );
                foreach ($entries as $entry) {
                    $item = $model->decode($entry);
                    $item["image"] = $this->image(
                        $db,
                        $item["featured_media_id"],
                    );
                    $item["url"] = $item["original_path"] ?? "/" . $match[1] . "/" . $item["slug"];
                    unset($item["content"]);
                    $rows[] = $item;
                }
                $page = $this->base(
                    $path,
                    $label .
                        ($number > 1 ? " – Page " . $number : "") .
                        " | " .
                        $brand,
                    $definition["description"] ?: $this->config["description"],
                );
                $page["seo"]["canonical"] =
                    $this->url($path) . ($number > 1 ? "?page=" . $number : "");
                $page["heading"] = $label;
                $page["type"] = "listing";
                $page["kind"] = $kind;
                $page["items"] = $rows;
                $page["pagination"] = [
                    "page" => $number,
                    "pages" => $pages,
                    "total" => $total,
                    "perPage" => $perPage,
                ];
                $this->schema($page, "CollectionPage", [
                    "mainEntity" => [
                        "@type" => "ItemList",
                        "itemListElement" => array_map(
                            fn($item, $index) => [
                                "@type" => "ListItem",
                                "position" => $offset + $index + 1,
                                "url" => $this->url($item["url"]),
                                "name" => $item["title"],
                            ],
                            $rows,
                            array_keys($rows),
                        ),
                    ],
                ]);
                return $page;
            }
            $model = new Content($db, $kind);
            $item = $model->publicBySlug($match[2]);
            if (!$item) {
                $stmt = $db->prepare(
                    "SELECT new_slug FROM seo_redirects WHERE kind=? AND old_slug=?",
                );
                $stmt->execute([$kind, $match[2]]);
                $new = $stmt->fetchColumn();
                if ($new && $model->publicBySlug($new)) {
                    $page = $this->base($path, "Redirect", "", 301);
                    $page["redirect"] = "/" . $match[1] . "/" . $new;
                    return $page;
                }
                return $this->base(
                    $path,
                    "Page not found | " . $brand,
                    "This page does not exist or is not published.",
                    404,
                );
            }
            if (!$legacy) {
                $statement = $db->prepare('SELECT path FROM original_paths WHERE kind=? AND content_id=?');
                $statement->execute([$kind,$item['id']]);
                if ($canonical = $statement->fetchColumn()) return [...$this->base($path,'Redirect','',301),'redirect'=>$canonical];
            }
            $html = seoBlocks($item["content"]);
            $description =
                $item["seo_description"] ?:
                seoShort(
                    $item["excerpt"] ?:
                    html_entity_decode(strip_tags($html), ENT_QUOTES, "UTF-8"),
                    160,
                );
            if (!$description) {
                $description = $this->config["description"];
            }
            $page = $this->base(
                $path,
                $item["seo_title"] ?:
                seoShort($item["title"], 45) . " | " . $brand,
                $description,
            );
            $page["heading"] = $item["title"];
            $page["type"] = "detail";
            $page["kind"] = $kind;
            $page["html"] = $html;
            $page["item"] = $item;
            $this->loadImages($db, [
                $item["featured_media_id"],
                ...$item["details"]["gallery_ids"] ?? [],
            ]);
            $page["image"] = $this->profileCover($path, $item["featured_media_id"]);
            $page["gallery"] = [];
            foreach ($item["details"]["gallery_ids"] ?? [] as $id) {
                $image = $this->image($db, $id);
                if ($image) {
                    $page["gallery"][] = $image;
                }
            }
            if ($page["image"]) {
                $page["seo"]["image"] = $this->url($page["image"]["url"]);
            }
            if ($item["seo_noindex"]) {
                $page["seo"]["robots"] = "noindex, follow";
            }
            $date = fn($value) => str_replace(" ", "T", $value) . "Z";
            $extra = [];
            $type = match ($path) { "/about-us/" => "AboutPage", "/contact-us/" => "ContactPage", default => "WebPage" };
            if ($profile === "service") {
                $extra = [
                    "mainEntity" => [
                        "@type" => "Service",
                        "@id" => $page["seo"]["canonical"] . "#service",
                        "name" => $item["title"],
                        "description" => $page["seo"]["description"],
                        "url" => $page["seo"]["canonical"],
                        "provider" => ["@id" => $this->url("/#organization")],
                    ],
                ];
            }
            if ($profile === "article") {
                $type = "Article";
                $page["seo"]["ogType"] = "article";
                $extra = [
                    "headline" => $item["title"],
                    "image" => [$page["seo"]["image"]],
                    "datePublished" => $date($item["publish_at"]),
                    "dateModified" => $date(
                        max($item["updated_at"], $item["publish_at"]),
                    ),
                    "author" => ["@type" => "Person", "name" => $item["details"]["byline"] ?? $brand],
                    "publisher" => ["@id" => $this->url("/#organization")],
                ];
            }
            if ($profile === "event") {
                $type = "Event";
                $extra = [
                    "name" => $item["title"],
                    "eventStatus" => "https://schema.org/EventScheduled",
                    "eventAttendanceMode" =>
                        "https://schema.org/OfflineEventAttendanceMode",
                    "image" => [$page["seo"]["image"]],
                    "location" => [
                        "@type" => "Place",
                        "name" => $item["details"]["location"],
                        "address" => $item["details"]["location"],
                    ],
                    "organizer" => ["@id" => $this->url("/#organization")],
                ];
                if ($item["details"]["starts_at"]) {
                    $extra["startDate"] = $date($item["details"]["starts_at"]);
                }
                if ($item["details"]["ends_at"]) {
                    $extra["endDate"] = $date($item["details"]["ends_at"]);
                }
            }
            if ($profile === "property") {
                $type = "RealEstateListing";
                $d = $item["details"];
                $extra = [
                    "datePosted" => $date($item["publish_at"]),
                    "image" => [$page["seo"]["image"]],
                    "about" => [
                        "@type" => "Accommodation",
                        "name" => $item["title"],
                        "address" => $d["location"],
                        "numberOfBedrooms" => $d["bedrooms"],
                        "numberOfBathroomsTotal" => $d["bathrooms"],
                    ],
                    "offers" => [
                        "@type" => "Offer",
                        "url" => $page["seo"]["canonical"],
                        "price" => $d["price"],
                        "priceCurrency" => $d["currency"],
                        "availability" => in_array(
                            $d["availability"],
                            ["sold", "rented"],
                            true,
                        )
                            ? "https://schema.org/SoldOut"
                            : "https://schema.org/InStock",
                        "businessFunction" =>
                            $d["listing_type"] === "rent"
                                ? "http://purl.org/goodrelations/v1#LeaseOut"
                                : "http://purl.org/goodrelations/v1#Sell",
                    ],
                ];
            }
            if ($kind === 'posts') {
                $related = $db->prepare("SELECT p.title, p.slug, p.publish_at, p.featured_media_id, op.path FROM posts p
                    LEFT JOIN original_paths op ON op.kind='posts' AND op.content_id=p.id
                    WHERE p.id<>? AND p.status IN ('published','scheduled') AND p.publish_at<=?
                    AND EXISTS (SELECT 1 FROM article_archives a JOIN article_archives b ON b.path=a.path
                        WHERE a.article_id=? AND b.article_id=p.id AND a.path LIKE '/category/%')
                    ORDER BY p.publish_at DESC,p.id DESC LIMIT 3");
                $related->execute([$item['id'],gmdate('Y-m-d H:i:s'),$item['id']]);
                $page['relatedArticles'] = [];
                $stories = $related->fetchAll(PDO::FETCH_ASSOC);
                $this->loadImages($db, array_column($stories, 'featured_media_id'));
                foreach ($stories as $story) {
                    $page['relatedArticles'][] = [
                        'title' => $story['title'],
                        'url' => $story['path'] ?? '/news/'.$story['slug'],
                        'date' => $story['publish_at'],
                        'image' => $this->image($db, (int)$story['featured_media_id']),
                    ];
                }
            }
            if ($path === '/about-us/' || $path === '/about-lead-trainer/') {
                $page['companion'] = $this->publishedSummary($path === '/about-us/' ? '/about-lead-trainer/' : '/about-us/');
            }
            if ($path === '/') {
                $page['company'] = $this->publishedSummary('/about-us/');
                $page['ownerPortrait'] = $this->publishedSummary('/about-lead-trainer/')['image'] ?? null;
                $page['galleryPreview'] = $this->publishedSummary('/gallery/', true);
                foreach (['programmes'=>'/courses','services'=>'/services'] as $key=>$listPath) {
                    $page[$key] = $this->resolve($listPath)['items'] ?? [];
                }
                require_once __DIR__.'/home.php';
                $page['interiorHtml'] = homeView($page);
            }
            $this->schema($page, $type, $extra);
            return $page;
        }
        return $this->base(
            $path,
            "Page not found | " . $brand,
            "The page you requested could not be found.",
            404,
        );
    }
}
