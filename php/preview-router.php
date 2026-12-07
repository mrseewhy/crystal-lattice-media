<?php
// Production-like local preview: php -S 127.0.0.1:8001 -t dist php/preview-router.php
$root = realpath(__DIR__ . "/../dist");
if (!$root) {
    http_response_code(503);
    exit("Run npm run build first.");
}
$path = rawurldecode(parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH) ?: "/");
if (preg_match("#(?:^|/)\.#", $path)) {
    http_response_code(404);
    return;
}
if (preg_match('#^/api(?:/|$)#', $path)) {
    require $root . "/api/index.php";
    return;
}
// The development CMS writes to its configured uploads directory between builds.
if (str_starts_with($path, '/uploads/')) {
    if (!preg_match('#^/uploads/[a-f0-9]{32}\.(jpg|png|webp|gif)$#D', $path)) {
        http_response_code(404);
        return;
    }
    $paths = require __DIR__ . '/paths.config.php';
    $image = rtrim($paths['public_directory'], '/') . $path;
    if (!is_file($image)) { require $root . "/index.php"; return; }
    header('X-Content-Type-Options: nosniff');
    header('Content-Type: ' . (new finfo(FILEINFO_MIME_TYPE))->file($image));
    readfile($image);
    return;
}
$file = realpath($root . $path);
if (
    $file &&
    str_starts_with($file, $root . DIRECTORY_SEPARATOR) &&
    is_file($file) &&
    !str_ends_with($file, ".php") &&
    !str_ends_with($file, "index.html")
) {
    return false;
}
require $root . "/index.php";
