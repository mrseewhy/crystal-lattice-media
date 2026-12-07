<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
require_once __DIR__ . '/../validation/ContentValidation.php';
require_once __DIR__ . '/../database/crud.php';

// Global IDs in WordPress are source identifiers. The CMS allocates its own IDs.
$bundle = __DIR__ . '/../import';
$db = require __DIR__ . '/../db.php';
$owner = $db->query("SELECT id FROM users WHERE role='Admin' AND is_active=1 ORDER BY id LIMIT 1")->fetchColumn();
if (!$owner) { fwrite(STDERR, "Create the owner account before import.\n"); exit(1); }
$config = require __DIR__ . '/../paths.config.php';
$uploads = $config['public_directory'] . '/uploads';
$load = fn(string $name) => json_decode(file_get_contents("$bundle/$name.json"), true, 512, JSON_THROW_ON_ERROR);
$media = [];
$db->beginTransaction();
try {
    $db->exec("UPDATE content_lock SET id=id WHERE id=1");
    $seenMedia = $db->prepare('SELECT media_id FROM media_permalinks WHERE source_path=?');
    foreach ($load('media') as $asset) {
        $file = $asset['filename'];
        if (!preg_match('/^[a-f0-9]{32}\.webp$/D', $file)) throw new RuntimeException('Invalid media filename');
        $source = "$bundle/images/$file";
        $dest = "$uploads/$file";
        $existing = readRecord($db, 'media', ['id'], ['filename'=>$file]);
        if (!is_file($dest)) {
            $temp = tempnam($uploads, 'import-');
            if (!$temp || !copy($source, $temp) || !chmod($temp, 0644) || !rename($temp, $dest)) throw new RuntimeException("Cannot install $file");
        }
        if (!$existing) {
            [$width, $height] = getimagesize($source);
            createRecord($db, 'media', [
                'filename'=>$file, 'original_name'=>basename($asset['url']), 'mime_type'=>'image/webp',
                'size_bytes'=>filesize($source), 'width'=>$width, 'height'=>$height,
                'title'=>mb_strcut($asset['title'],0,200), 'alt_text'=>mb_strcut($asset['alt'],0,500),
                'caption'=>mb_strcut($asset['caption'],0,1000), 'uploaded_by'=>$owner, 'created_at'=>gmdate('Y-m-d H:i:s')
            ]);
        }
        $media[$file] = (int)($existing['id'] ?? $db->lastInsertId());
        $sourcePath = parse_url($asset['url'], PHP_URL_PATH);
        $seenMedia->execute([$sourcePath]);
        if (!$seenMedia->fetchColumn()) createRecord($db,'media_permalinks',['source_path'=>$sourcePath,'media_id'=>$media[$file]]);
    }
    $imported = $db->prepare('SELECT path FROM imported_sources WHERE source_id=?');
    $added = 0;
    foreach ($load('content') as $entry) {
        $kind = $entry['kind'];
        ContentModules::get($kind);
        $imported->execute([$entry['source_id']]);
        if ($imported->fetchColumn()) continue;
        $featured = $entry['featured'] ? $media[$entry['featured']] : null;
        $row = ContentValidation::validate([...$entry, 'status'=>'published', 'featured_media_id'=>$featured], $kind);
        $row['content'] = json_encode($row['content'], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $row['details'] = json_encode($row['details'], JSON_THROW_ON_ERROR);
        $row['publish_at'] = $entry['published'];
        $row['created_at'] = $entry['published'];
        $row['updated_at'] = $entry['updated'];
        $row['author_id'] = $owner;
        createRecord($db, $kind, $row);
        $id = (int)$db->lastInsertId();
        createRecord($db, 'original_paths', ['kind'=>$kind,'content_id'=>$id,'path'=>$entry['path']]);
        preg_match_all('#/uploads/([a-f0-9]{32}\.webp)#', $row['content'], $matches);
        $used = array_map(fn($file) => $media[$file], $matches[1]);
        if ($featured) $used[] = $featured;
        foreach (array_unique($used) as $mediaId) createRecord($db, 'content_media', ['content_kind'=>$kind,'content_id'=>$id,'media_id'=>$mediaId]);
        foreach ($entry['archives'] as $path=>$label) createRecord($db,'article_archives',['article_id'=>$id,'path'=>$path,'label'=>$label]);
        createRecord($db, 'imported_sources',['source_id'=>$entry['source_id'],'path'=>$entry['path']]);
        $added++;
    }
    $db->commit();
    echo count($media) . " media available. Added $added content records.\n";
} catch (Throwable $e) {
    $db->rollBack();
    fwrite(STDERR, "Import rolled back: " . $e->getMessage() . "\n");
    exit(1);
}
