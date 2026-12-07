<?php
declare(strict_types=1);
// Run immediately after importing the bundled snapshot into a fresh staging database.
if (PHP_SAPI !== 'cli') exit(1);
require_once __DIR__ . '/../php/seo/PageData.php';
$site = new PageData();
$root = (require __DIR__ . '/../php/paths.config.php')['public_directory'];
$bundle = __DIR__ . '/../php/import';
$rows = json_decode(file_get_contents("$bundle/content.json"),true,512,JSON_THROW_ON_ERROR);
$media = json_decode(file_get_contents("$bundle/media.json"),true,512,JSON_THROW_ON_ERROR);
$check = static function(bool $ok, string $message): void {
    if (!$ok) throw new RuntimeException($message);
};
foreach ($rows as $row) {
    $page = $site->resolve($row['path']);
    $check($page['status']===200 && $page['kind']===$row['kind'], 'Missing '.$row['path']);
    $check($page['seo']['canonical']===$site->url($row['path']), 'Canonical '.$row['path']);
    $check($page['heading']===$row['title'] && $page['item']['content']===$row['content'], 'Content mismatch '.$row['path']);
    if ($row['seo_title']!=='') $check($page['seo']['title']===$row['seo_title'],'Title '.$row['path']);
    if ($row['seo_description']!=='') $check($page['seo']['description']===$row['seo_description'],'Description '.$row['path']);
    if ($row['kind']==='posts') $check($page['item']['details']['byline']===$row['details']['byline'],'Byline '.$row['path']);
}
foreach ($media as $asset) {
    $page=$site->resolve(parse_url($asset['url'],PHP_URL_PATH));
    $check(($page['redirect']??'')==='/uploads/'.$asset['filename'],'Media path '.$asset['url']);
    $check(hash_file('sha256',"$root/uploads/".$asset['filename'])===hash_file('sha256',"$bundle/images/".$asset['filename']),'Media bytes '.$asset['filename']);
}
$check($site->resolve('/not-a-crystal-lattice-page')['status']===404,'Unknown path status');
echo count($rows)." content records and ".count($media)." media records verified.\n";
