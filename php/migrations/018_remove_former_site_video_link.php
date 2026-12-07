<?php
declare(strict_types=1);

return [
    'up' => static function (PDO $db): void {
        $read = $db->prepare("SELECT p.id,p.content FROM posts p JOIN original_paths o ON o.content_id=p.id WHERE o.kind='posts' AND o.path=?");
        $read->execute(['/subomi-ogundele-remo-stars-ladies-new-signing-scores-in-debut-game/']);
        if (!$row = $read->fetch(PDO::FETCH_ASSOC)) return;
        $blocks = json_decode($row['content'], true, 512, JSON_THROW_ON_ERROR);
        $keep = array_values(array_filter($blocks, static function ($block) {
            $parts = $block['content'] ?? [];
            return !(($block['type'] ?? '') === 'paragraph' && count($parts) === 1
                && ($parts[0]['type'] ?? '') === 'link'
                && ($parts[0]['href'] ?? '') === '/wp-content/uploads/2025/01/t_peqx4oa6MuodKv-1.mp4'
                && empty($block['children']));
        }));
        if ($keep === $blocks) return;
        $write = $db->prepare('UPDATE posts SET content=? WHERE id=? AND content=?');
        $write->execute([json_encode($keep, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), $row['id'], $row['content']]);
    },
    'down' => static function (PDO $db): void {
        // Preserve current article content.
    },
];
