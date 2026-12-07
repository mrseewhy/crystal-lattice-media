<?php
declare(strict_types=1);
require_once __DIR__ . '/blocks.php';
function siteMenu(array $entries, string $group): string
{
    ob_start();
    foreach ($entries as $entry):
        $label = seoEscape($entry['label']);
        if (isset($entry['children'])):
            $split = in_array($group, ['desktop', 'mobile'], true) && isset($entry['url']); ?>
          <?php if ($split): ?><div class="nav-split"><a href="<?=seoEscape($entry['url'])?>"><?=$label?></a><?php endif ?>
          <details class="nav-group" name="<?=seoEscape($group)?>"><summary<?=$split ? ' aria-label="'.$label.' submenu"' : ''?>><?=$split ? '' : $label?></summary>
            <div class="nav-panel<?=$entry['label'] === 'Services' ? ' service-menu' : ''?>">
              <?php if (!$split && isset($entry['url'])): ?><a href="<?=seoEscape($entry['url'])?>"><?=$label?> overview</a><?php endif ?>
              <?=siteMenu($entry['children'], $group.'-'.$entry['label'])?>
            </div>
          </details>
          <?php if ($split): ?></div><?php endif ?>
        <?php else: ?><a href="<?=seoEscape($entry['url'])?>"><?=$label?></a><?php endif;
    endforeach;
    return (string) ob_get_clean();
}

function seoBody(array $page): string
{
    if ($page['type'] === 'private') return '<main><h1>Site administration</h1><a href="/site-admin/login">Sign in</a></main>';
    $menu = json_decode(file_get_contents(__DIR__.'/../config/site-navigation.json'), true, 512, JSON_THROW_ON_ERROR);
    ob_start(); ?>
    <div class="clm"><header class="mast">
      <a class="skip" href="#main">Skip to content</a>
      <div class="contact-strip"><address class="frame">
        <a href="mailto:crystallatticemedia@gmail.com">crystallatticemedia@gmail.com</a>
        <a href="tel:+2348093507355">+234 809 350 7355</a>
      </address></div>
      <div class="frame mast-inner">
      <a href="/" class="identity"><img class="brand-logo" src="/brand/mark.png" alt=""><span>Crystal Lattice <b>Media</b></span></a>
      <nav class="wide-navigation" aria-label="Main navigation"><?=siteMenu($menu, 'desktop')?></nav>
      <a class="stage-action stage-services desktop-courses" href="/courses">Courses</a>
      <details class="phone-navigation"><summary aria-label="Main menu"><i aria-hidden="true"></i></summary>
        <nav aria-label="Main navigation"><?=siteMenu($menu, 'mobile')?><a class="stage-action stage-services" href="/courses">Courses</a></nav>
      </details>
    </div></header>
    <main id="main">
      <?=$page['headerHtml']??''?>
      <?php if ($page['path']==='/contact-us/'): ?><article class="frame folio contact-grid"><div><?=$page['interiorHtml']??''?></div></article>
      <?php else: ?><?=$page['interiorHtml']??''?><?php endif ?>
    </main><footer class="colophon">
      <p class="frame compact-foot">© <?=date('Y')?> <a href="/" target="_blank" rel="noopener">Crystal Lattice Media</a>. All Rights Reserved! Developed by <a href="https://bigyarddigital.com/" target="_blank" rel="noopener">Bigyard Digital</a></p>
    </footer>
    <a
        class="whatsapp-float"
        href="https://wa.me/2348093507355?text=Hello%20Crystal%20Lattice%20Media%2C%20I%20have%20an%20enquiry."
        target="_blank"
        rel="noopener noreferrer"
        aria-label="Chat with Crystal Lattice Media on WhatsApp"
      >
        <img src="/brand/whatsapp.svg" width="32" height="32" alt="" />
      </a>
    </div>
    <?php return (string)ob_get_clean();
}
