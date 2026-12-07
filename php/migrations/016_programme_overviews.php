<?php
declare(strict_types=1);

return [
    'up' => static function (PDO $db): void {
        $records = json_decode(file_get_contents(__DIR__.'/../import/content.json'), true, 512, JSON_THROW_ON_ERROR);
        $posts = array_column(array_filter($records, static fn($r) => $r['kind'] === 'posts'), 'source_id', 'path');
        $read = $db->prepare('SELECT p.id,p.content FROM programmes p JOIN original_paths o ON o.content_id=p.id WHERE o.kind=\'programmes\' AND o.path=?');
        $write = $db->prepare('UPDATE programmes SET content=? WHERE id=? AND content=?');
        foreach ($records as $record) {
            if ($record['kind'] !== 'programmes') continue;
            $read->execute([$record['path']]);
            if (!$row = $read->fetch(PDO::FETCH_ASSOC)) continue;
            $blocks = json_decode($row['content'], true, 512, JSON_THROW_ON_ERROR);
            // Retain editor-authored material while dropping standalone imported story links.
            $keep = array_values(array_filter($blocks, static function ($block) use ($posts) {
                $parts = $block['content'] ?? null;
                return !(($block['type'] ?? '') === 'paragraph' && is_array($parts) && count($parts) === 1
                    && ($parts[0]['type'] ?? '') === 'link' && isset($posts[$parts[0]['href']]));
            }));
            if ($keep && $keep === $blocks) continue;
            $content = $keep ?: $record['content'];
            $write->execute([json_encode($content, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), $row['id'], $row['content']]);
        }
    },
    'down' => static function (PDO $db): void {
        // Preserve the current editorial copy.
    },
];
