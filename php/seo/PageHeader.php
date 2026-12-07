<?php
declare(strict_types=1);
require_once __DIR__ . '/blocks.php';

function pageHeader(string $title, string $description, bool $home = false, bool $article = false): string
{
    $heading = seoEscape($title);
    if ($home && $title === 'We train you to speak so the room listens.') {
        $heading = 'We train you to speak so <span>the room listens.</span>';
    }
    $copy = '<h1>'.$heading.'</h1>';
    if ($description !== '') $copy .= '<p>'.seoEscape($description).'</p>';
    if ($home) return '<header class="page-header page-header-home">'.$copy.'</header>';
    return '<header class="page-header page-banner'.($article ? ' page-banner-article' : '').'"><div class="frame">'.$copy.'</div></header>';
}

function interiorPageHeader(array $page): string
{
    if ($page['status'] !== 200) return pageHeader('Page unavailable', $page['intro'] ?: 'Return to the homepage to continue exploring Crystal Lattice Media.');
    $descriptions = [
        '/about-us' => 'Meet the team behind our communication training and media services.',
        '/about-lead-trainer' => 'Meet Oludolapo Adewale, the voice and diction coach who leads our training.',
        '/contact-us' => 'Get in touch about a course, a media project or an event booking.',
        '/gallery' => 'See moments from City Media Academy training sessions and events.',
        '/resources' => 'Explore resources for diction, public speaking and media practice.',
        '/news' => 'Read our latest reporting on education, health, sport and public life.',
        '/education' => 'Read the latest stories on schools, students and education policy.',
        '/health' => 'Follow our coverage of healthcare, research and public health.',
        '/sports' => 'Catch up on teams, athletes and competitions in Nigeria and beyond.',
        '/others' => 'Explore more stories from our newsroom on community and public life.',
        '/kids-diction-public-speaking-and-voiceover-course' => 'Help young speakers build confidence with diction, presentation and voiceover practice.',
        '/elocution-public-speaking-for-corporate-organisations' => 'Build clearer speech and more confident presentations across your team.',
        '/ielts-coaching' => 'Prepare for the English language skills assessed in the IELTS exam.',
        '/mini-personalised-course-public-speaking' => 'Work on your speaking goals in a focused, personalised course.',
        '/personalised-monthly-diction-class' => 'Refine your pronunciation through personalised diction practice.',
        '/confidence-building-workshop' => 'Practise speaking up and connecting with an audience.',
        '/media-training-for-tv-radio-presenters' => 'Develop your delivery for the camera and the microphone.',
        '/exclusive-coaching-for-public-government-officials' => 'Prepare for speeches, interviews and public engagements.',
        '/public-speaking-course-intensive' => 'Strengthen your delivery through intensive public speaking practice.',
        '/diction-public-speaking-and-grammar-course' => 'Develop clearer pronunciation, stronger grammar and confident speech.',
    ];
    $path = rtrim($page['path'], '/');
    $title = match ($path) {
        '/about-lead-trainer' => 'Lead Trainer',
        '/services' => 'Our Services',
        '/courses' => 'Our Courses',
        default => $page['heading'],
    };
    $description = $descriptions[$path] ?? (($page['item']['excerpt'] ?? '') ?: $page['intro']);
    if (($page['kind'] ?? '') === 'programmes' && !empty($page['item']['excerpt'])) {
        $description = $page['item']['excerpt'];
    }
    $article = ($page['kind'] ?? '') === 'posts' && $page['type'] === 'detail';
    if ($article) {
        // Imported excerpts can join a subheading and the first paragraph.
        foreach ($page['item']['content'] as $block) {
            if ($block['type'] !== 'paragraph') continue;
            $lead = trim(html_entity_decode(strip_tags(seoInline($block['content'] ?? '')), ENT_QUOTES, 'UTF-8'));
            if ($lead !== '' && $lead !== $title) {
                $description = $lead;
                break;
            }
        }
    }
    if ($page['type'] === 'detail' && $page['kind'] === 'services') {
        $image = $page['image'] ?? null;
        $url = '/contact-us/?service='.rawurlencode($title);
        ob_start(); ?>
        <?=pageHeader($title, '')?>
        <div class="service-intro"><div class="frame service-intro-layout">
          <?php if ($image): ?><figure><?=editorialPhoto($image, true)?></figure><?php endif ?>
          <div class="service-intro-copy">
            <a class="service-back" href="/services"><span aria-hidden="true">← </span>Go back to all services</a>
            <?php if ($description !== ''): ?><p><?=seoEscape($description)?></p><?php endif ?>
            <?=editorialLink($url, 'Enquire about this service', 'stage-action stage-services')?>
          </div>
        </div></div>
        <?php return (string)ob_get_clean();
    }
    $description = trim(preg_replace('/\s+/u', ' ', $description) ?? '');
    if (preg_match('/^(.{1,155}[.!?])(?:\s|$)/u', $description, $sentence)) {
        $description = $sentence[1];
    } elseif (preg_match('/^(.{1,145})\s+.{10,}$/u', $description, $short)) {
        $description = rtrim($short[1], ' ,:;').'…';
    }
    return pageHeader($title, $description, article: $article || (($page['kind'] ?? '') === 'programmes' && $page['type'] === 'detail'));
}
