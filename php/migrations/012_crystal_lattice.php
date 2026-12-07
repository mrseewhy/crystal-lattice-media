<?php
declare(strict_types=1);
require_once __DIR__.'/../database/content-schema.php';
return [
    'up' => function (PDO $db): void {
        foreach (['programmes','profiles','testimonials'] as $table) createContentTable($db, $table);
        $db->exec("CREATE TABLE original_paths (kind VARCHAR(20) NOT NULL, content_id INTEGER NOT NULL, path VARCHAR(255) NOT NULL UNIQUE, PRIMARY KEY(kind, content_id))");
        $db->exec("CREATE TABLE article_archives (path VARCHAR(255) NOT NULL, article_id INTEGER NOT NULL, label VARCHAR(200) NOT NULL, PRIMARY KEY(path,article_id))");
    },
    'down' => function (PDO $db): void {
        $db->exec("DROP TABLE article_archives");
        $db->exec("DROP TABLE original_paths");
        foreach (['programmes','profiles','testimonials'] as $table) dropContentTable($db, $table);
    }
];
