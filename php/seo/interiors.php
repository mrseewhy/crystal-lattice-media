<?php
declare(strict_types=1);
require_once __DIR__.'/PageHeader.php';

function editorialPhoto(?array $image, bool $lead=false): string
{
    if (!$image) return '';
    return '<img loading="'.($lead?'eager':'lazy').'" decoding="async" src="'.seoEscape($image['url']).'" width="'.(int)$image['width'].'" height="'.(int)$image['height'].'" alt="'.seoEscape($image['alt']).'">';
}
function editorialLink(string $url,string $label,string $class='ink-link'): string
{
    return '<a class="'.$class.'" href="'.seoEscape($url).'">'.seoEscape($label).'</a>';
}
function serviceContactCta(string $url, string $heading = 'Interested in this service?'): string
{
    return '<section class="service-contact-cta"><div><h2>'.$heading.'</h2>'
        . '<p>Tell us what you have in mind and when you need it.</p></div>'
        . editorialLink($url, 'Contact us', 'stage-action stage-services').'</section>';
}
function editorialDate(?string $stamp): string
{
    return $stamp ? gmdate('j F Y',strtotime($stamp.' UTC')) : '';
}
function editorialIndex(array $items): string
{
    $html='<div class="editorial-index">';
    foreach($items as $item) $html.=editorialLink($item['url'],$item['title'],'index-entry');
    return $html.'</div>';
}
function newsSections(string $path): string
{
    $links=['/news'=>'News','/education'=>'Education','/health'=>'Health','/sports'=>'Sports','/others'=>'Others'];
    $html='<nav class="press-sections" aria-label="News sections">';
    foreach ($links as $url=>$label) $html.='<a href="'.$url.'"'.(rtrim($path,'/')===$url?' aria-current="page"':'').'>'.$label.'</a>';
    return $html.'</nav>';
}
function interiorView(array $p): string
{
    $e='seoEscape';
    $kind=$p['kind']??'';
    $path=$p['path'];
    $photo=$p['image']??null;
    $body=$p['html']??'';
    $programmeLinks = [];
    if ($kind === 'services' && $p['type'] === 'detail') {
        $menu = json_decode(file_get_contents(__DIR__.'/../config/site-navigation.json'), true, 512, JSON_THROW_ON_ERROR);
        foreach ($menu as $group) {
            if (($group['url'] ?? '') !== '/services') continue;
            foreach ($group['children'] as $service) {
                if ($service['url'] !== $path) continue;
                foreach ($service['children'] ?? [] as $child) {
                    $programmeLinks[$child['url']] = $child['label'];
                }
            }
        }
    }
    if ($path === '/elocution-and-public-speaking-training/') {
        $blocks = $p['item']['content'];
        foreach ($blocks as $i => $block) {
            if ($block['type'] !== 'heading' || seoInline($block['content']) !== 'Our Courses') continue;
            $remaining = array_slice($blocks, $i + 1);
            foreach ($remaining as $key => $entry) {
                $parts = $entry['content'] ?? [];
                if ($entry['type'] !== 'paragraph' || !is_array($parts) || count($parts) !== 1) continue;
                $link = $parts[0];
                if (($link['type'] ?? '') !== 'link' || !preg_match('#^/[^/]+/$#D', $link['href'])) continue;
                $programmeLinks[$link['href']] = html_entity_decode(strip_tags(seoInline($link['content'])), ENT_QUOTES, 'UTF-8');
                unset($remaining[$key]);
            }
            $body = seoBlocks(array_slice($blocks, 0, $i))
                . seoBlocks($remaining);
            break;
        }
    }
    ob_start();
    if($p['status']!==200): ?>
      <section class="folio frame"><?=editorialLink('/','Home')?></section>
    <?php elseif($p['type']==='listing'):
      $items=$p['items'];
      $pressLayout=in_array($kind, ['posts','programmes'], true); ?>
      <section class="frame folio<?=$pressLayout ? ' press-index max-w-7xl' : ''?>">
      <?php if($pressLayout): ?>
        <?php if($kind==='posts') echo newsSections($path); ?>
        <div class="press-grid">
        <?php foreach($items as $i=>$item):
          $lead = $i === 0;
          $section = trim($item['details'][$kind === 'posts' ? 'section' : 'format'] ?? '');
          $date = $kind === 'posts' ? editorialDate($item['publish_at']) : '';
        ?>
          <article class="press-story"><a href="<?=$e($item['url'])?>">
            <?=editorialPhoto($item['image'], $lead)?>
            <div class="press-story-copy">
              <?php if ($date || $section): ?><p class="press-story-meta"><?php if ($section !== ''): ?><span><?=$e($section)?></span><?php endif ?>
                <?php if ($date !== ''): ?><time><?=$e($date)?></time><?php endif ?></p><?php endif ?>
              <h2><?=$e($item['title'])?></h2>
              <?php if ($lead && !empty($item['excerpt'])): ?><p class="press-summary"><?=$e($item['excerpt'])?></p><?php endif ?>
            </div>
          </a></article>
        <?php endforeach ?></div>
      <?php elseif($kind==='services'): ?>

        <div class="service-portfolio"><?php foreach($items as $i=>$item): ?><a href="<?=$e($item['url'])?>">
          <figure><?=editorialPhoto($item['image'],$i<2)?></figure><div><h2><?=$e($item['title'])?></h2><p><?=$e($item['excerpt'])?></p></div>
        </a><?php endforeach ?></div>
      <?php else: ?><?=editorialIndex($items)?><?php endif ?>
      <?php if(!$items): ?><p>No published entries yet.</p><?php endif ?>
      <?php if($p['pagination']['pages']>1): ?><nav class="paging" aria-label="Pagination">
        <?php if($p['pagination']['page']>1): ?><a href="?page=<?=$p['pagination']['page']-1?>">← Previous</a><?php endif ?>
        <span>Page <?=$p['pagination']['page']?> of <?=$p['pagination']['pages']?></span>
        <?php if($p['pagination']['page']<$p['pagination']['pages']): ?><a href="?page=<?=$p['pagination']['page']+1?>">Next →</a><?php endif ?>
      </nav><?php endif ?><?php if($kind==='services'): ?><?=serviceContactCta('/contact-us/', 'Which service do you need?')?><?php endif ?></section>
    <?php elseif(in_array($kind, ['posts','programmes'], true)): $item=$p['item']; ?>
      <article class="frame folio press-article max-w-7xl">
        <?php if($kind === 'posts'): ?><header>
        <p class="press-byline"><?=$e($item['details']['byline']??'')?> <time><?=$e(editorialDate($item['publish_at']))?></time> <?=$e($item['details']['section']??'')?></p></header><?php else: ?><?=editorialLink('/courses', '← All courses')?><?php endif ?>
        <?php if($photo && !str_contains($body,$photo['url'])): ?><figure class="article-photo"><?=editorialPhoto($photo,true)?></figure><?php endif ?>
        <div class="report-copy site-prose"><?=$body?></div>
        <?php if(!empty($p['relatedArticles'])): ?><section class="archive-shelf related-news" aria-labelledby="related-news-heading">
          <h2 id="related-news-heading">You might also like</h2>
          <div class="related-news-grid">
            <?php foreach ($p['relatedArticles'] as $story): ?>
              <a class="related-news-card" href="<?=$e($story['url'])?>">
                <?php if ($story['image']): ?><div class="related-news-photo"><?=editorialPhoto($story['image'])?></div><?php endif ?>
                <div class="related-news-text">
                  <time datetime="<?=$e(substr($story['date'], 0, 10))?>"><?=$e(editorialDate($story['date']))?></time>
                  <h3><?=$e($story['title'])?></h3>
                  <span class="related-news-action">Read story <span aria-hidden="true">→</span></span>
                </div>
              </a>
            <?php endforeach ?>
          </div>
        </section><?php endif ?>
        <?php if ($kind === 'programmes'): ?><dl class="service-facts"><?php foreach (['audience'=>'Audience','format'=>'Format','availability_note'=>'Availability'] as $key=>$label):
          if (empty($p['item']['details'][$key])) continue; ?><div><dt><?=$label?></dt><dd><?=$e($p['item']['details'][$key])?></dd></div><?php endforeach ?></dl><?php endif ?>
        <?php if ($kind === 'programmes'): ?><?=serviceContactCta('/contact-us/?programme='.rawurlencode($p['heading']), 'Interested in this course?')?><?php else: ?><?=newsSections('')?><?php endif ?>
      </article>
    <?php elseif($kind==='services'):
      $url='/contact-us/?service='.rawurlencode($p['heading']); ?>
      <article class="frame service-detail">
        <?php if ($body): ?><div class="site-prose service-body"><?=$body?></div><?php endif ?>
        <?php if ($programmeLinks): ?><section class="service-related">
          <h2>Related programmes</h2><ul><?php foreach ($programmeLinks as $href=>$label): ?>
            <li><a href="<?=$e($href)?>"><?=$e($label)?><span aria-hidden="true">→</span></a></li>
          <?php endforeach ?></ul></section><?php endif ?>
        <?=serviceContactCta($url)?>
      </article>
    <?php elseif($path==='/gallery/'): ?>
      <section class="frame folio"><div class="photo-essay"><?=seoBlocks($p['item']['content'], linkImages: true)?></div></section>
    <?php elseif($path==='/contact-us/'): ?>
      <aside class="contact-directory"><img src="/brand/contact-bookings.webp" alt="" width="560" height="280"><div class="contact-channels"><?=$body?></div></aside>
    <?php elseif ($path === '/about-lead-trainer/'):
      $biography = $p['item']['content'];
      foreach ($biography as $index => $block) {
          if ($block['type'] === 'heading' && strcasecmp(trim(seoInline($block['content'])), 'Follow us on social media') === 0) {
              $end = $index + 1;
              while (isset($biography[$end]) && $biography[$end]['type'] === 'paragraph') {
                  $content = $biography[$end]['content'] ?? [];
                  if (!is_array($content) || count($content) !== 1 || ($content[0]['type'] ?? '') !== 'link') break;
                  ++$end;
              }
              array_splice($biography, $index, $end - $index);
              break;
          }
      } ?>
      <article class="frame folio biography trainer-profile">
        <div class="trainer-overview">
          <?php if ($photo || !empty($p['companion'])): ?>
          <div class="trainer-portrait-column">
            <?php if ($photo): ?><figure class="trainer-photo"><?=editorialPhoto($photo,true)?></figure><?php endif ?>
            <?php if (!empty($p['companion'])): ?>
            <p class="trainer-return"><?=editorialLink($p['companion']['url'], 'Read More about Crystal Lattice Media')?></p>
            <?php endif ?>
          </div>
          <?php endif ?>
          <div class="trainer-copy site-prose"><?=seoBlocks($biography)?></div>
        </div>
      </article>
      <?php include __DIR__.'/contact-bookings.php'; ?>
    <?php elseif ($path === '/about-us/'): $companion=$p['companion']??null; ?>
      <article class="frame folio biography company-biography">
        <div class="bio-spread">
          <div class="bio-photos"><?=editorialPhoto($photo,true)?></div>
          <div>
            <div class="site-prose">
              <?=$body?>
              <p>Crystal Lattice Media is led by Oludolapo Adewale, the lead trainer. She is a sought-after trainer and faculty member at the City Media Academy and is known for her creativity during the sessions she facilitates.</p>
            </div>
            <?php if ($companion): ?>
            <p class="offer-enquiry"><a class="stage-action stage-services" href="<?=seoEscape($companion['url'])?>" aria-label="Read More about lead trainer Oludolapo Adewale">Read More</a></p>
            <?php endif ?>
          </div>
        </div>
      </article>
      <section class="frame about-values">
        <h2>Our Core Values</h2>
        <div class="value-cards">
          <article><h3>Clarity</h3><p>We help speakers find the words, pace and tone that make their message easy to follow.</p></article>
          <article><h3>Excellence</h3><p>We bring the same care to a learner’s first practice session as we bring to a live broadcast.</p></article>
          <article><h3>Integrity</h3><p>We check the facts and take care to represent the people whose stories we tell.</p></article>
          <article><h3>Creativity</h3><p>We shape each script, lesson and recording around the audience it needs to reach.</p></article>
        </div>
      </section>
      <?php include __DIR__.'/contact-bookings.php'; ?>
    <?php else: ?>
      <article class="frame folio"><div class="report-copy site-prose"><?=$body?></div>
      </article>
    <?php endif;
    return (string)ob_get_clean();
}
