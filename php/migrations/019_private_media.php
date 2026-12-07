<?php
declare(strict_types=1);

// Small rows keep uploads within database packet limits and in normal database backups.
return [
    'up' => static function (PDO $db): void {
        $db->exec('CREATE TABLE media_chunks (media_id INTEGER NOT NULL, part INTEGER NOT NULL, data TEXT NOT NULL, PRIMARY KEY(media_id, part), FOREIGN KEY(media_id) REFERENCES media(id) ON DELETE CASCADE)');
    },
    'down' => static function (PDO $db): void {
        if ($db->query('SELECT COUNT(*) FROM media_chunks')->fetchColumn() > 0) {
            throw new RuntimeException('Restore a backup before removing private media storage.');
        }
        $db->exec('DROP TABLE media_chunks');
    },
];
