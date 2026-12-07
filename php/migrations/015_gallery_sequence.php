<?php
declare(strict_types=1);

return [
    'up' => static function (PDO $db): void {
        $row = $db->query("SELECT id,content FROM profiles WHERE id IN (
            SELECT content_id FROM original_paths WHERE kind='profiles' AND path='/gallery/'
        )")->fetch(PDO::FETCH_ASSOC);
        if (!$row) return;
        $blocks = json_decode($row['content'], true, 512, JSON_THROW_ON_ERROR);
        $oldSequence = [
            '4225318b9da33df2fc8d95f87cc937fb.webp', '558d9e291b12b334dac6025fe4c510ec.webp',
            '9e18c19f8937c513f0310704ddfa52e8.webp', '3b39a7e674d6ada092d8d1126f0763ad.webp',
            '4b2f33f08f23e732962e4c0a0796107f.webp',
        ];
        $files = array_map(static fn($block) => basename($block['props']['url'] ?? ''), $blocks);
        if ($files !== $oldSequence) return;
        $update = $db->prepare('UPDATE profiles SET content=? WHERE id=? AND content=?');
        $update->execute([json_encode(array_reverse($blocks), JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), $row['id'], $row['content']]);
    },
    'down' => static function (PDO $db): void {
        // Editorial photo ordering survives application rollback.
    },
];
