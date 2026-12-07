<?php
declare(strict_types=1);

return [
    'up' => static function (PDO $db): void {
        $load = static fn(string $name) => json_decode(file_get_contents(__DIR__."/../import/$name.json"), true, 512, JSON_THROW_ON_ERROR);
        $assets = array_column($load('media'), 'alt', 'filename');
        $nav = json_decode(file_get_contents(__DIR__.'/../config/site-navigation.json'), true, 512, JSON_THROW_ON_ERROR);
        $services = array_column($nav, null, 'url')['/services']['children'];
        $courses = array_column(array_column($services, null, 'url')['/elocution-and-public-speaking-training/']['children'], 'label', 'url');
        $lookup = $db->prepare('SELECT id FROM media WHERE filename=?');
        $assign = $db->prepare('UPDATE programmes SET featured_media_id=? WHERE id=? AND featured_media_id IS NULL');
        $programme = $db->prepare("SELECT content_id FROM original_paths WHERE kind='programmes' AND path=?");
        $usage = $db->prepare("SELECT 1 FROM content_media WHERE content_kind='programmes' AND content_id=? AND media_id=?");
        $link = $db->prepare("INSERT INTO content_media(content_kind,content_id,media_id) VALUES ('programmes',?,?)");
        $alt = $db->prepare("UPDATE media SET alt_text=? WHERE id=? AND (alt_text='' OR alt_text IS NULL)");
        foreach ($load('content') as $row) {
            if (!isset($courses[$row['path']]) || !$row['featured']) continue;
            $programme->execute([$row['path']]);
            $id = $programme->fetchColumn();
            $lookup->execute([$row['featured']]);
            $media = $lookup->fetchColumn();
            if (!$id || !$media) continue;
            $assign->execute([$media, $id]);
            if (!$assign->rowCount()) continue;
            $usage->execute([$id, $media]);
            if (!$usage->fetchColumn()) $link->execute([$id, $media]);
            $alt->execute([$assets[$row['featured']], $media]);
        }
    },
    'down' => static function (PDO $db): void {
        // Preserve subsequent editorial image selections.
    },
];
