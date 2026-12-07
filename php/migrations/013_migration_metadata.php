<?php
declare(strict_types=1);
return [
    'up' => function (PDO $db): void {
        $driver = $db->getAttribute(PDO::ATTR_DRIVER_NAME);
        foreach (['posts','services','programmes','profiles','testimonials'] as $table) {
            if ($driver === 'mysql') $db->exec("ALTER TABLE $table MODIFY seo_title VARCHAR(200) NOT NULL DEFAULT '', MODIFY seo_description VARCHAR(1000) NOT NULL DEFAULT ''");
            if ($driver === 'pgsql') $db->exec("ALTER TABLE $table ALTER COLUMN seo_title TYPE VARCHAR(200), ALTER COLUMN seo_description TYPE VARCHAR(1000)");
        }
        $db->exec("CREATE TABLE imported_sources (source_id INTEGER PRIMARY KEY, path VARCHAR(255) NOT NULL)");
        $db->exec("CREATE TABLE media_permalinks (source_path VARCHAR(500) PRIMARY KEY, media_id INTEGER NOT NULL)");
    },
    'down' => function (PDO $db): void {
        $db->exec("DROP TABLE imported_sources");
        $db->exec("DROP TABLE media_permalinks");
        // Preserve the wider metadata columns so rollback cannot truncate saved SEO copy.
    }
];
