<?php
declare(strict_types=1);
require_once __DIR__ . '/interiors.php';

function homeView(array $page): string
{
    $logos = [];
    $cta = [];
    foreach ($page['item']['content'] as $block) {
        if ($block['type'] === 'image') {
            $block['props']['caption'] = ($block['props']['caption'] ?? '') ?: ($block['props']['name'] ?? '');
            $logos[] = $block;
        } elseif ($block['type'] !== 'heading' || seoInline($block['content']) !== 'Clients') {
            $cta[] = $block;
        }
    }
    $logoStrip = '<figure><img loading="lazy" src="/brand/kpmg.svg" alt="KPMG"></figure>' . seoBlocks($logos);
    ob_start(); ?>
    <section class="speaker-stage">
      <img class="stage-image" src="<?=seoEscape($page['image']['url'])?>" alt="<?=seoEscape($page['image']['alt'])?>" fetchpriority="high">
      <div class="frame stage-copy">
        <?=pageHeader($page['heading'] === 'Elocution and public speaking' ? 'We train you to speak so the room listens.' : $page['heading'], $page['item']['excerpt'], true)?>
        <div class="stage-actions">
          <a class="stage-action stage-services" href="/services">Our Services</a>
          <a class="stage-action stage-contact" href="/contact-us/">Contact us</a>
        </div>
      </div>
    </section>
    <figure class="frame speaker-quote">
      <blockquote>“Nerves are meant to be eaten for breakfast!”</blockquote>
      <figcaption>Oludolapo Adewale</figcaption>
    </figure>
    <?php if ($page['company']): ?>
    <section class="frame home-company">
      <?php if (!empty($page['ownerPortrait'])): ?>
      <figure class="company-portrait">
        <div class="company-portrait-crop"><?=editorialPhoto([...$page['ownerPortrait'], 'alt'=>'Oludolapo Adewale'])?></div>
        <figcaption><strong>Oludolapo Adewale</strong> <span>Lead trainer</span></figcaption>
      </figure>
      <?php endif ?>
      <div class="company-introduction">
        <h2>About us</h2>
        <div class="site-prose"><?=$page['company']['html']?></div>
        <?=editorialLink($page['company']['url'],'Learn more','stage-action stage-services')?>
      </div>
    </section>
    <?php endif ?>
    <section class="home-offerings"><div class="frame">
      <div class="section-top"><h2>Our Services</h2><?=editorialLink('/services','View All Services','ink-link section-link')?></div>
      <div class="offering-list"><?php foreach ($page['services'] as $service): ?>
        <article class="offering-card"><a href="<?=seoEscape($service['url'])?>">
          <?=editorialPhoto($service['image'] ?? null)?>
          <div><h3><?=seoEscape($service['title'] === 'Voice Recording & Production' ? 'Voiceover Recording & Production' : $service['title'])?></h3><p><?=seoEscape($service['excerpt'])?></p></div>
        </a></article>
      <?php endforeach ?></div>
    </div></section>
    <section class="speaking-cta"><div class="frame"><?=seoBlocks($cta)?></div></section>
    <section id="they-trust-us" class="client-band" aria-labelledby="client-heading"><div class="frame">
      <div class="client-feature">
        <div class="client-feature-copy">
          <h2 id="client-heading">They Trust Us</h2>
          <p>Hear from our clients.</p>
        </div>
        <figure class="client-film">
          <video controls playsinline preload="none" poster="/brand/speaker-at-lectern.webp" aria-label="Testimonial video">
            <source src="/brand/testimonial-preview.mp4" type="video/mp4">
          </video>
        </figure>
      </div>
      <div class="client-window" tabindex="0" role="region" aria-label="Client logos"><div class="client-track">
        <div class="client-set"><?=$logoStrip?></div>
        <div class="client-set" aria-hidden="true"><?=$logoStrip?></div>
      </div></div>
    </div></section>
    <?php if ($page['galleryPreview']): ?>
    <section class="frame home-events">
      <div class="section-top"><h2>Recent Events</h2><?=editorialLink('/gallery/','View Gallery','ink-link section-link')?></div>
      <p><?=seoEscape($page['galleryPreview']['excerpt'])?></p>
      <div class="event-mosaic">
        <?php foreach ($page['galleryPreview']['blocks'] as $i=>$block):
          if ($block['type'] !== 'image') continue;
          $photo = $block['props'];
          if (!preg_match('#^/uploads/[a-f0-9]{32}\.(jpg|png|webp|gif)$#D', $photo['url'] ?? '')) continue;
          $src = seoEscape($photo['url']);
          $caption = seoEscape(($photo['caption'] ?? '') ?: 'City Media Academy event');
          $id = 'event-photo-'.(int)$i; ?>
          <button class="event-thumb" popovertarget="<?=$id?>" aria-label="View full photo: <?=$caption?>">
            <img loading="lazy" src="<?=$src?>" alt=""><span aria-hidden="true">⤢</span>
          </button>
          <div class="event-viewer" id="<?=$id?>" popover role="dialog" aria-labelledby="<?=$id?>-caption">
            <button popovertarget="<?=$id?>" popovertargetaction="hide" autofocus>Close</button>
            <figure><img loading="lazy" src="<?=$src?>" alt="<?=$caption?>"><figcaption id="<?=$id?>-caption"><?=$caption?></figcaption></figure>
          </div>
        <?php endforeach ?>
      </div>
    </section>
    <?php endif ?>
    <section class="home-courses"><div class="frame">
      <div class="courses-heading"><h2>Our Courses</h2><?=editorialLink('/courses','Explore all courses','ink-link section-link')?></div>
      <div class="courses-layout">
      <div class="courses-cover">
        <a class="lesson-preview" href="https://www.youtube.com/watch?v=1KR3_jAkpcA">
          <img loading="lazy" src="https://i.ytimg.com/vi/1KR3_jAkpcA/hqdefault.jpg" alt="" width="480" height="360">
          <span class="lesson-play">Watch Lesson</span>
        </a>
      </div>
      <ul class="courses-directory"><?php foreach ($page['programmes'] as $programme): ?>
        <li><?=editorialLink($programme['url'],$programme['title'],'course-title')?></li>
      <?php endforeach ?></ul>
      </div>
    </div></section>
    <?php include __DIR__.'/contact-bookings.php'; ?>
    <?php return (string) ob_get_clean();
}
