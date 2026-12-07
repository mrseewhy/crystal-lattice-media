<?php
declare(strict_types=1);
$auth = require __DIR__ . "/auth.config.php";
$config = [
    "site_url" => rtrim(getenv("SITE_URL") ?: $auth["app_url"], "/"),
    "name" => "Crystal Lattice Media",
    "language" => "en",
    "locale" => "en_NG",
    "description" =>
        "Communication training, media services and reporting from Crystal Lattice Media.",
    "default_image" =>
        rtrim(getenv("SITE_URL") ?: $auth["app_url"], "/") . "/brand/mark.png",
    // Set SEO_INDEXING=0 for staging. Localhost is always noindex.
    "allow_indexing" => getenv("SEO_INDEXING") !== "0",
];

$local = __DIR__ . '/seo.config.local.php';
return is_file($local) ? array_replace($config, require $local) : $config;
