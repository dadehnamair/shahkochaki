<?php
declare(strict_types=1);
require __DIR__ . '/app/lib/bootstrap.php';

$c = load_content();
$settings = $c['settings'] ?? [];
$defaultLang = in_array($settings['default_lang'] ?? 'en', LANGS, true) ? $settings['default_lang'] : 'en';

$lang = $_GET['lang'] ?? $defaultLang;
if (!in_array($lang, LANGS, true)) {
    http_response_code(404);
    $lang = $defaultLang;
}
if (isset($_GET['lang']) && $lang === $defaultLang) {
    header('Location: /', true, 301);
    exit;
}
$rtl = in_array($lang, RTL_LANGS, true);
$P = $c['profile'] ?? [];
$siteUrl = rtrim($settings['site_url'] ?? '', '/');
$langUrl = fn(string $l): string => $l === $defaultLang ? '/' : '/' . $l . '/';
$t = fn(string $k): string => ui($k, $lang);
$m = fn($v): string => ml($v, $lang);
$lines = fn($v): string => implode('<br />', array_map('e', preg_split('/\R/u', trim($m($v)))));
$skillBars = function (array $list) use ($m): void {
    foreach ($list as $s) {
        $p = max(0, min(100, (int) ($s['percent'] ?? 0)));
        echo '<div class="skill clearfix"><h4>' . e($m($s['name'] ?? '')) . '</h4><div class="skill-value">' . $p . '%</div></div>';
        echo '<div class="skill-container"><div class="skill-percentage" style="width:' . $p . '%"></div></div>';
    }
};

$title = $m($P['meta_title'] ?? $P['name'] ?? '');
$pageUrl = $siteUrl . $langUrl($lang);
$categories = $c['categories'] ?? [];
$portfolio = $c['portfolio'] ?? [];
$usedCats = array_flip(array_column($portfolio, 'category'));
$ogImage = (preg_match('~^https?://~i', asset($P['photo_about'] ?? '')) ? '' : $siteUrl) . asset($P['photo_about'] ?? '');
$sameAs = array_values(array_filter(array_map(fn($s) => safe_url($s['url'] ?? ''), $c['social'] ?? [])));
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= $rtl ? 'rtl' : 'ltr' ?>" class="no-js">
  <head>
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title><?= e($title) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1" />
    <meta name="description" content="<?= e($m($P['meta_description'] ?? '')) ?>" />
    <meta name="keywords" content="<?= e($m($P['meta_keywords'] ?? '')) ?>" />
    <meta name="author" content="<?= e($m($P['name'] ?? '')) ?>" />
    <link rel="canonical" href="<?= e($pageUrl) ?>" />
<?php foreach (LANGS as $l): ?>
    <link rel="alternate" hreflang="<?= $l ?>" href="<?= e($siteUrl . $langUrl($l)) ?>" />
<?php endforeach; ?>
    <link rel="alternate" hreflang="x-default" href="<?= e($siteUrl . '/') ?>" />
    <meta property="og:type" content="website" />
    <meta property="og:title" content="<?= e($title) ?>" />
    <meta property="og:description" content="<?= e($m($P['meta_description'] ?? '')) ?>" />
    <meta property="og:url" content="<?= e($pageUrl) ?>" />
    <meta property="og:locale" content="<?= e($lang) ?>" />
    <meta property="og:image" content="<?= e($ogImage) ?>" />
    <meta name="twitter:card" content="summary" />
    <meta name="twitter:title" content="<?= e($title) ?>" />
    <meta name="twitter:description" content="<?= e($m($P['meta_description'] ?? '')) ?>" />
    <meta name="twitter:image" content="<?= e($ogImage) ?>" />
    <meta name="theme-color" content="#1f1f1f" />
    <link rel="manifest" href="/manifest.webmanifest" />
    <link rel="shortcut icon" href="/favicon.ico" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&amp;display=swap" />
<?php if ($rtl): ?>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@300;400;500;700&display=swap" />
<?php endif; ?>
<?php if (is_file(__DIR__ . '/css/dark/bundle.css')): ?>
    <link rel="stylesheet" href="<?= e(versioned('css/dark/bundle.css')) ?>" type="text/css" />
<?php else: foreach (['reset', 'bootstrap-grid.min', 'animations', 'perfect-scrollbar', 'owl.carousel', 'magnific-popup', 'main'] as $css): ?>
    <link rel="stylesheet" href="<?= e(versioned("css/dark/$css.css")) ?>" type="text/css" />
<?php endforeach; endif; ?>
    <link rel="stylesheet" href="/css/fonts/linear-icons-font/style.css" type="text/css" />
    <link rel="stylesheet" href="/css/fonts/fontawesome-free-5.12.1-web/css/all.min.css" type="text/css" />
    <link rel="stylesheet" href="<?= e(versioned('css/site.css')) ?>" type="text/css" />
<?php if ($rtl): ?>
    <link rel="stylesheet" href="<?= e(versioned('css/rtl.css')) ?>" type="text/css" />
<?php endif; ?>
    <script type="application/ld+json"><?= json_encode([
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'WebSite',
                '@id' => $siteUrl . '/#website',
                'url' => $siteUrl . '/',
                'name' => $m($P['name'] ?? ''),
                'inLanguage' => $lang,
                'publisher' => ['@id' => $siteUrl . '/#person'],
            ],
            [
                '@type' => 'Person',
                '@id' => $siteUrl . '/#person',
                'name' => $m($P['name'] ?? ''),
                'jobTitle' => $m($P['headline'] ?? ''),
                'url' => $siteUrl . '/',
                'image' => $ogImage,
                'sameAs' => $sameAs,
            ],
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>

    <script src="/js/modernizr.custom.js"></script>
  </head>

  <body class="<?= $rtl ? 'rtl' : '' ?> lang-<?= e($lang) ?>">
    <div class="lm-animated-bg" style="background-image: url(/img/main_bg.png)"></div>

    <div class="preloader">
      <div class="preloader-animation"><div class="preloader-spinner"></div></div>
    </div>

    <div class="page">
      <div class="page-content">
        <header id="site_header" class="header mobile-menu-hide">
          <div class="header-content">
            <div class="header-photo">
              <img src="<?= e(asset($P['photo_header'] ?? '')) ?>" alt="<?= e($m($P['name'] ?? '')) ?>" />
            </div>
            <div class="header-titles">
              <h1><?= e($m($P['name'] ?? '')) ?></h1>
              <h4><?= e($m($P['headline'] ?? '')) ?></h4>
            </div>
          </div>

          <ul class="main-menu">
            <li class="active"><a href="#home" class="nav-anim"><span class="menu-icon lnr lnr-home"></span><span class="link-text"><?= e($t('menu_home')) ?></span></a></li>
            <li><a href="#about-me" class="nav-anim"><span class="menu-icon lnr lnr-user"></span><span class="link-text"><?= e($t('menu_about')) ?></span></a></li>
            <li><a href="#resume" class="nav-anim"><span class="menu-icon lnr lnr-graduation-hat"></span><span class="link-text"><?= e($t('menu_resume')) ?></span></a></li>
            <li><a href="#portfolio" class="nav-anim"><span class="menu-icon lnr lnr-briefcase"></span><span class="link-text"><?= e($t('menu_portfolio')) ?></span></a></li>
            <li><a href="#media" class="nav-anim"><span class="menu-icon lnr lnr-picture"></span><span class="link-text"><?= e($t('menu_media')) ?></span></a></li>
            <li><a href="#contact" class="nav-anim"><span class="menu-icon lnr lnr-envelope"></span><span class="link-text"><?= e($t('menu_contact')) ?></span></a></li>
          </ul>

          <div class="lang-switcher">
<?php foreach (LANGS as $l): ?>
            <a href="<?= e($langUrl($l)) ?>" hreflang="<?= $l ?>"<?= $l === $lang ? ' class="active"' : '' ?>><?= e(LANG_NAMES[$l]) ?></a>
<?php endforeach; ?>
          </div>

          <div class="social-links">
            <ul>
<?php foreach ($c['social'] ?? [] as $s): if (($u = safe_url($s['url'] ?? '')) === '') continue; ?>
              <li><a href="<?= e($u) ?>" target="_blank" rel="noopener"><i class="<?= e(valid_icon($s['icon'] ?? '') ? $s['icon'] : '') ?>"></i></a></li>
<?php endforeach; ?>
            </ul>
          </div>

          <div class="header-buttons">
            <a href="<?= e(asset($settings['cv_url'] ?? '/Resume.pdf')) ?>" target="_blank" class="btn btn-primary"><?= e($t('download_cv')) ?></a>
          </div>

          <div class="copyrights">© <?= e($settings['copyright_from'] ?? '2010') ?>-<?= date('Y') ?> <?= e($t('rights')) ?> <a href="<?= e(($lang === $defaultLang ? '' : '/' . $lang) . '/privacy') ?>"><?= e($t('privacy')) ?></a></div>
        </header>

        <div class="menu-toggle"><span></span><span></span><span></span></div>

        <div class="lmpixels-arrows-nav">
          <div class="lmpixels-arrow-right"><i class="lnr lnr-chevron-right"></i></div>
          <div class="lmpixels-arrow-left"><i class="lnr lnr-chevron-left"></i></div>
        </div>

        <div class="content-area">
          <div class="animated-sections">
            <!-- Home -->
            <section data-id="home" class="animated-section start-page">
              <div class="section-content vcentered">
                <div class="row">
                  <div class="col-sm-12 col-md-12 col-lg-12">
                    <div class="title-block">
                      <img src="<?= e(asset($P['logo'] ?? '')) ?>" class="logo" alt="<?= e($m($P['name'] ?? '')) ?>" />
                      <h2><?= e($m($P['home_title'] ?? '')) ?></h2>
                      <div class="owl-carousel text-rotation">
<?php foreach ($c['subtitles'] ?? [] as $s): ?>
                        <div class="item"><div class="sp-subtitle"><?= e($m($s['text'] ?? '')) ?></div></div>
<?php endforeach; ?>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </section>

            <!-- About Me -->
            <section data-id="about-me" class="animated-section">
              <div class="page-title"><h2><?= ui_span('title_about', $lang) ?></h2></div>

              <div class="section-content">
                <div class="row">
                  <div class="col-xs-12 col-sm-5">
                    <div class="header-photo"><img src="<?= e(asset($P['photo_about'] ?? '')) ?>" alt="<?= e($m($P['name'] ?? '')) ?>" /></div>
                  </div>

                  <div class="col-xs-12 col-sm-7">
                    <div class="info-list">
                      <ul>
                        <li><span class="title"><?= e($t('age')) ?></span><span class="value"><?= e($P['age'] ?? '') ?></span></li>
                        <li><span class="title"><?= e($t('residence')) ?></span><span class="value"><?= e($m($P['residence'] ?? '')) ?></span></li>
                        <li><span class="title"><?= e($t('email')) ?></span><span class="value" style="font-size: xx-small"><?= e($P['email'] ?? '') ?></span></li>
                        <li><span class="title"><?= e($t('phone')) ?></span><span class="value" dir="ltr"><?= e($P['phone'] ?? '') ?></span></li>
                      </ul>
                    </div>
                  </div>

                  <div class="col-xs-12 col-sm-12">
                    <p><?= $lines($c['about'] ?? '') ?></p>
                  </div>
                </div>

                <div class="white-space-50"></div>

                <div class="row">
                  <div class="col-xs-12 col-sm-12"><div class="block-title"><h3><?= ui_span('what_i_do', $lang) ?></h3></div></div>
                </div>

                <div class="row">
<?php foreach (array_chunk($c['services'] ?? [], 2) as $pair): ?>
                  <div class="col-xs-12 col-sm-6">
                    <div class="col-inner">
                      <div class="info-list-w-icon">
<?php foreach ($pair as $s): ?>
                        <div class="info-block-w-icon">
                          <div class="ci-icon"><i class="<?= e(valid_icon($s['icon'] ?? '') ? $s['icon'] : '') ?>"></i></div>
                          <div class="ci-text"><h4><?= e($m($s['title'] ?? '')) ?></h4></div>
                        </div>
<?php endforeach; ?>
                      </div>
                    </div>
                  </div>
<?php endforeach; ?>
                </div>

                <div class="white-space-30"></div>

                <div class="row">
                  <div class="col-xs-12 col-sm-12"><div class="block-title"><h3><?= e($t('testimonials')) ?></h3></div></div>
                </div>
                <div class="row">
                  <div class="col-xs-12 col-sm-12">
                    <div class="testimonials owl-carousel"><center><h3><?= e($t('coming_soon')) ?></h3></center></div>
                  </div>
                </div>

                <div class="white-space-50"></div>

                <div class="row">
                  <div class="col-xs-12 col-sm-12"><div class="block-title"><h3><?= e($t('best_clients')) ?> (<?= count($c['clients'] ?? []) ?>)</h3></div></div>
                </div>
                <div class="row">
                  <div class="col-xs-12 col-sm-12">
                    <div class="clients owl-carousel">
<?php foreach ($c['clients'] ?? [] as $cl): ?>
                      <div class="client-block">
                        <a href="<?= e(safe_url($cl['url'] ?? '')) ?>" rel="nofollow noopener" target="_blank" title="<?= e($cl['name'] ?? '') ?>">
                          <img src="<?= e(asset($cl['logo'] ?? '')) ?>" alt="<?= e($cl['name'] ?? '') ?>" />
                        </a>
                      </div>
<?php endforeach; ?>
                    </div>
                  </div>
                </div>

                <div class="white-space-50"></div>

                <div class="row">
                  <div class="col-xs-12 col-sm-12"><div class="block-title"><h3><?= ui_span('fun_facts', $lang) ?></h3></div></div>
                </div>
                <div class="row">
<?php foreach ($c['stats'] ?? [] as $s): ?>
                  <div class="col-xs-12 col-sm-4">
                    <div class="fun-fact gray-default">
                      <i class="<?= e(valid_icon($s['icon'] ?? '') ? $s['icon'] : '') ?>"></i>
                      <h4><?= e($m($s['label'] ?? '')) ?></h4>
                      <span class="fun-fact-block-value"><?= e($s['value'] ?? '') ?></span>
                      <span class="fun-fact-block-text"></span>
                    </div>
                  </div>
<?php endforeach; ?>
                </div>
              </div>
            </section>

            <!-- Resume -->
            <section data-id="resume" class="animated-section">
              <div class="page-title"><h2><?= e($t('title_resume')) ?></h2></div>

              <div class="section-content">
                <div class="row">
                  <div class="col-xs-12 col-sm-7">
                    <div class="block-title"><h3><?= e($t('summary')) ?></h3></div>
                    <div class="timeline timeline-second-style clearfix"><p><?= $lines($c['summary'] ?? '') ?></p></div>

                    <div class="white-space-50"></div>

                    <div class="block-title"><h3><?= e($t('experience')) ?></h3></div>
                    <div class="timeline timeline-second-style clearfix">
<?php foreach ($c['experience'] ?? [] as $x): ?>
                      <div class="timeline-item clearfix">
                        <div class="left-part">
                          <h5 class="item-period"><?= e($m($x['period'] ?? '')) ?></h5>
                          <span class="item-company"><?= e($m($x['company'] ?? '')) ?></span>
                        </div>
                        <div class="divider"></div>
                        <div class="right-part">
                          <h4 class="item-title"><?= e($m($x['title'] ?? '')) ?></h4>
                          <p><?= e($m($x['text'] ?? '')) ?></p>
                        </div>
                      </div>
<?php endforeach; ?>
                    </div>
                  </div>

                  <div class="col-xs-12 col-sm-5">
                    <div class="block-title"><h3><?= ui_span('design_skills', $lang) ?></h3></div>
                    <div class="skills-info skills-second-style"><?php $skillBars($c['skills_design'] ?? []); ?></div>

                    <div class="white-space-10"></div>

                    <div class="block-title"><h3><?= ui_span('coding_skills', $lang) ?></h3></div>
                    <div class="skills-info skills-second-style"><?php $skillBars($c['skills_coding'] ?? []); ?></div>

                    <div class="block-title"><h3><?= ui_span('other_skills', $lang) ?></h3></div>
                    <div class="skills-info skills-second-style"><?php $skillBars($c['skills_other'] ?? []); ?></div>

                    <div class="white-space-10"></div>

                    <div class="block-title"><h3><?= e($t('knowledges')) ?></h3></div>
                    <ul class="knowledges">
<?php foreach ($c['knowledges'] ?? [] as $k): ?>
                      <li><?= e($m($k['text'] ?? '')) ?></li>
<?php endforeach; ?>
                    </ul>
                  </div>
                </div>

                <div class="white-space-50"></div>

                <div class="row">
                  <div class="col-xs-12 col-sm-12"><div class="block-title"><h3><?= e($t('certificates')) ?></h3></div></div>
                </div>
                <div class="row"><center><h3><?= e($t('coming_soon')) ?></h3></center></div>
              </div>
            </section>

            <!-- Portfolio -->
            <section data-id="portfolio" class="animated-section">
              <div class="page-title"><h2><?= e($t('title_portfolio')) ?></h2></div>

              <div class="section-content">
                <div class="row">
                  <div class="col-xs-12 col-sm-12">
                    <div class="portfolio-content">
                      <ul class="portfolio-filters">
                        <li class="active"><a class="filter btn btn-sm btn-link" data-group="category_all"><?= e($t('all')) ?></a></li>
<?php foreach ($categories as $cat): if (!isset($usedCats[$cat['id'] ?? ''])) continue; ?>
                        <li><a class="filter btn btn-sm btn-link" data-group="category_<?= e($cat['id']) ?>"><?= e($m($cat['label'] ?? '')) ?></a></li>
<?php endforeach; ?>
                      </ul>

                      <div class="portfolio-grid three-columns">
<?php
$catLabel = [];
foreach ($categories as $cat) {
    $catLabel[$cat['id'] ?? ''] = $m($cat['label'] ?? '');
}
foreach ($portfolio as $p):
    $cid = preg_replace('/[^a-z0-9_]/', '', (string) ($p['category'] ?? ''));
    $ptitle = $m($p['title'] ?? '');
?>
                        <figure class="item lbvideo" data-groups='["category_all", "category_<?= e($cid) ?>"]'>
                          <div class="portfolio-item-img">
                            <img src="<?= e(asset($p['image'] ?? '')) ?>" alt="<?= e($ptitle) ?>" title="<?= e($ptitle) ?>" />
                            <a href="<?= e(asset($p['url'] ?? '')) ?>" class="lightbox mfp-iframe"></a>
                          </div>
                          <i class="<?= e(valid_icon($p['icon'] ?? '') ? $p['icon'] : '') ?>"></i>
                          <h4 class="name"><?= e($ptitle) ?></h4>
                          <span class="category"><?= e($catLabel[$cid] ?? '') ?></span>
                        </figure>
<?php endforeach; ?>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </section>

            <!-- Media -->
            <section data-id="media" class="animated-section">
              <div class="page-title"><h2><?= e($t('title_media')) ?></h2></div>

              <div class="section-content">
                <div class="row">
                  <div class="col-xs-12 col-sm-12">
                    <div class="media-masonry two-columns clearfix">
<?php foreach ($c['media'] ?? [] as $i => $md): $mt = $m($md['title'] ?? ''); ?>
                      <div class="item post-<?= $i + 1 ?>">
                        <div class="media-card">
                          <div class="media-block">
                            <div class="category"><a href="#"><?= e($m($md['category'] ?? '')) ?></a></div>
                            <a><img src="<?= e(asset($md['image'] ?? '')) ?>" class="size-media-masonry-image-two-c" alt="<?= e($mt) ?>" title="<?= e($mt) ?>" /></a>
                          </div>
                          <div class="post-info">
                            <div class="post-date"><?= e($md['date'] ?? '') ?></div>
                            <a href="<?= e(asset($md['url'] ?? '#')) ?>"><h4 class="media-item-title"><?= e($mt) ?></h4></a>
                          </div>
                        </div>
                      </div>
<?php endforeach; ?>
                    </div>
                  </div>
                </div>
              </div>
            </section>

            <!-- Contact -->
            <section data-id="contact" class="animated-section">
              <div class="page-title"><h2><?= e($t('title_contact')) ?></h2></div>

              <div class="section-content">
                <div class="row">
                  <div class="col-xs-12 col-sm-5">
                    <div class="lm-info-block gray-default">
                      <i class="lnr lnr-map-marker"></i>
                      <h4><?= e($m($P['city'] ?? '')) ?></h4>
                      <span class="lm-info-block-value"></span><span class="lm-info-block-text"></span>
                    </div>
                    <div class="lm-info-block gray-default">
                      <i class="lnr lnr-phone-handset"></i>
                      <h4 dir="ltr"><?= e($P['phone'] ?? '') ?></h4>
                      <span class="lm-info-block-value"></span><span class="lm-info-block-text"></span>
                    </div>
                    <div class="lm-info-block gray-default">
                      <i class="lnr lnr-envelope"></i>
                      <h4 style="font-size: xx-small"><?= e($P['email'] ?? '') ?></h4>
                      <h4 style="font-size: x-small"><?= e($P['email2'] ?? '') ?></h4>
                      <span class="lm-info-block-value"></span><span class="lm-info-block-text"></span>
                    </div>
                  </div>

                  <div class="col-xs-12 col-sm-7">
                    <div class="block-title"><h3><?= ui_span('help_you', $lang) ?></h3></div>

                    <form id="contact_form" class="contact-form" action="/contact_form/contact_form.php" method="post">
                      <input type="hidden" name="lang" value="<?= e($lang) ?>" />
                      <div class="messages"></div>
                      <div class="controls two-columns">
                        <div class="fields clearfix">
                          <div class="left-column">
                            <div class="form-group form-group-with-icon">
                              <input id="form_name" type="text" name="name" class="form-control" placeholder="" required="required" data-error="<?= e($t('err_name')) ?>" />
                              <label><?= e($t('full_name')) ?></label>
                              <div class="form-control-border"></div>
                              <div class="help-block with-errors"></div>
                            </div>
                            <div class="form-group form-group-with-icon">
                              <input id="form_email" type="email" name="email" class="form-control" placeholder="" required="required" data-error="<?= e($t('err_email')) ?>" />
                              <label><?= e($t('email_address')) ?></label>
                              <div class="form-control-border"></div>
                              <div class="help-block with-errors"></div>
                            </div>
                            <div class="form-group form-group-with-icon">
                              <input id="form_subject" type="text" name="subject" class="form-control" placeholder="" required="required" data-error="<?= e($t('err_subject')) ?>" />
                              <label><?= e($t('subject')) ?></label>
                              <div class="form-control-border"></div>
                              <div class="help-block with-errors"></div>
                            </div>
                          </div>
                          <div class="right-column">
                            <div class="form-group form-group-with-icon">
                              <textarea id="form_message" name="message" class="form-control" placeholder="" rows="7" required="required" data-error="<?= e($t('err_message')) ?>"></textarea>
                              <label><?= e($t('message')) ?></label>
                              <div class="form-control-border"></div>
                              <div class="help-block with-errors"></div>
                            </div>
                          </div>
                        </div>

                        <div class="g-recaptcha" data-sitekey="6LdqmCAUAAAAAMMNEZvn6g4W5e0or2sZmAVpxVqI" data-theme="dark"></div>

                        <input type="submit" class="button btn-send" value="<?= e($t('send_message')) ?>" />
                      </div>
                    </form>
                  </div>
                </div>
              </div>
            </section>
          </div>
        </div>
      </div>
    </div>

<?php foreach (['jquery-2.1.3.min', 'animating', 'imagesloaded.pkgd.min', 'perfect-scrollbar.min', 'jquery.shuffle.min', 'masonry.pkgd.min', 'owl.carousel.min', 'jquery.magnific-popup.min', 'validator', 'main'] as $js): ?>
    <script src="<?= e(versioned("js/$js.js")) ?>" defer></script>
<?php endforeach; ?>
    <script>
      // reCAPTCHA (~370KB) فقط وقتی کاربر سراغ فرم تماس می‌رود بارگذاری می‌شود
      (function () {
        var loaded = false;
        function load() {
          if (loaded) return;
          loaded = true;
          var s = document.createElement('script');
          s.src = 'https://www.google.com/recaptcha/api.js?hl=<?= e($lang) ?>';
          s.async = true;
          document.head.appendChild(s);
        }
        document.addEventListener('click', function (ev) {
          var a = ev.target.closest && ev.target.closest('a[href="#contact"]');
          if (a) load();
        });
        document.addEventListener('focusin', function (ev) {
          if (ev.target.closest && ev.target.closest('#contact_form')) load();
        });
        if (location.hash === '#contact') load();
      })();
    </script>
    <script src="https://api.irnoti.com/v1/embed/widget.js" data-agent="pj_HHF00JLoaHl53pfUQBWPxULW" data-api="https://api.irnoti.com/v1" async></script>
  </body>
</html>
