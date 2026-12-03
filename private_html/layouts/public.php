<?php
/** @var container $container */
/** @var string $page */
/** @var string $pageTitle */
/** @var string $pageDescription */
/** @var string $pageFile */

$f = $container->functions();
$status = $f->getOpeningStatus();
$weekHours = $f->getWeekHours();
$specialHours = $f->getVisibleSpecialHours();
$orderUrl = $f->getContent('orderUrl');
$address = $f->getContent('address');
$announcement = $f->getContent('announcement');

$fullTitle = 'Knifetown Burgers'.($pageTitle !== '' ? ' – '.$pageTitle : ' – Burgare i Uppsala');
$asset = fn(string $path) => $path.'?v='.@filemtime(__DIR__.'/../../public_html/'.$path);

// Structured data for search engines (Restaurant + opening hours)
$schemaDays = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];
$schemaHours = [];
foreach ($f->getStandardHours() as $day => $row) {
    if ($row['openTime'] !== null && $row['closeTime'] !== null) {
        $schemaHours[] = ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => $schemaDays[$day] ?? null,
            'opens' => functions::hm($row['openTime']), 'closes' => functions::hm($row['closeTime'])];
    }
}
$schema = [
    '@context' => 'https://schema.org', '@type' => 'Restaurant', 'name' => 'Knifetown Burgers',
    'servesCuisine' => 'Hamburgare', 'url' => functions::SITE_URL.'/',
    'image' => 'https://knifetownburgers.se/static/media/images/opt/hero-burger.jpg',
    'address' => ['@type' => 'PostalAddress', 'streetAddress' => trim(explode(',', $address)[0]), 'addressLocality' => 'Uppsala', 'addressCountry' => 'SE'],
    'menu' => functions::absoluteUrl('menu'),
    'acceptsReservations' => false,
    'openingHoursSpecification' => $schemaHours,
    'sameAs' => ['https://www.instagram.com/knifetownburgers/', 'https://www.facebook.com/profile.php?id=100063505151036'],
];
$siteSchema = [
    '@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => 'Knifetown Burgers',
    'url' => functions::SITE_URL.'/', 'inLanguage' => 'sv',
    'publisher' => ['@type' => 'Restaurant', 'name' => 'Knifetown Burgers', 'url' => functions::SITE_URL.'/'],
    'creator' => ['@type' => 'Person', '@id' => 'https://offthegridcg.me/#person', 'name' => 'Oscar Freij', 'url' => 'https://offthegridcg.me/'],
];
?><!DOCTYPE html>
<html lang="sv">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?=functions::e($fullTitle)?></title>
    <?php if ($pageDescription !== '') { ?>
    <meta name="description" content="<?=functions::e($pageDescription)?>">
    <?php } ?>
    <?php if (!functions::isProductionHost() || http_response_code() === 404) { ?>
    <meta name="robots" content="noindex, nofollow">
    <?php } ?>
    <?php if (http_response_code() !== 404) { ?>
    <link rel="canonical" href="<?=functions::e(functions::absoluteUrl($page))?>">
    <meta property="og:url" content="<?=functions::e(functions::absoluteUrl($page))?>">
    <?php } ?>
    <meta name="theme-color" content="#0d0b09">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Knifetown Burgers">
    <meta property="og:title" content="<?=functions::e($fullTitle)?>">
    <meta property="og:description" content="<?=functions::e($pageDescription)?>">
    <meta property="og:image" content="<?=functions::SITE_URL?>/static/media/images/opt/hero-burger.jpg">
    <meta property="og:image:width" content="1245">
    <meta property="og:image:height" content="833">
    <meta name="twitter:card" content="summary_large_image">
    <meta property="og:locale" content="sv_SE">
    <link rel="icon" type="image/png" href="/static/media/images/logo.png">
    <script>document.documentElement.classList.add('js');</script>

    <!-- Consent Mode v2: everything denied until the visitor accepts (must run before GTM) -->
    <script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('consent', 'default', {
        ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied',
        analytics_storage: 'denied', functionality_storage: 'granted', security_storage: 'granted',
        wait_for_update: 500
    });
    try {
        var ktbConsent = JSON.parse(localStorage.getItem('ktb_consent') || 'null');
        // Ask again after 12 months
        if (ktbConsent && Date.now() - ktbConsent.t < 31536000000) {
            if (ktbConsent.analytics) gtag('consent', 'update', { analytics_storage: 'granted' });
            document.documentElement.classList.add('consent-given');
        }
    } catch (e) {}
    </script>

    <?php if (functions::isProductionHost()) { /* Never send dev/staging traffic to GA4 */ ?>
    <!-- Google Tag Manager -->
    <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
    new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
    j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
    'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
    })(window,document,'script','dataLayer','GTM-WRVQ8PTZ');</script>
    <!-- End Google Tag Manager -->
    <?php } ?>

    <!-- Fonts & icons are self-hosted: no requests to Google/CDNs before consent -->
    <link rel="preload" href="/static/fonts/fraunces-normal-latin.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/static/fonts/inter-normal-latin.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/<?=$asset('static/css/fonts.css')?>">
    <link rel="stylesheet" href="/static/icons/bootstrap-icons/bootstrap-icons.min.css?v=1.11.3">
    <link rel="stylesheet" href="/<?=$asset('static/css/site.css')?>">
    <?php if ($page === 'home') { ?>
    <link rel="preload" as="image" href="/static/media/images/opt/hero-burger.webp" type="image/webp">
    <?php } ?>

    <script type="application/ld+json"><?=json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG)?></script>
    <script type="application/ld+json"><?=json_encode($siteSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG)?></script>
</head>
<body class="page-<?=functions::e($page)?>">

    <a class="skip-link" href="#main">Hoppa till innehållet</a>

    <?php if ($announcement !== '') { ?>
    <div class="announcement" role="status">
        <i class="bi bi-megaphone" aria-hidden="true"></i>
        <span><?=functions::e($announcement)?></span>
    </div>
    <?php } ?>

    <?php require __DIR__.'/../modules/navbar.php'; ?>

    <main id="main">
        <?php require $pageFile; ?>
    </main>

    <?php require __DIR__.'/../modules/footer.php'; ?>

    <div class="consent" role="dialog" aria-modal="false" aria-labelledby="consent-title" aria-describedby="consent-text" hidden data-consent>
        <p class="consent__title" id="consent-title"><i class="bi bi-cookie" aria-hidden="true"></i> Cookies</p>
        <p class="consent__text" id="consent-text">Vi vill använda cookies för anonym besöksstatistik (Google Analytics) så att vi kan göra sajten bättre. Inget annat – ingen annonsering. <a href="<?=functions::url('privacy')?>">Läs mer</a></p>
        <div class="consent__actions">
            <button type="button" class="btn btn--choice" data-consent-choice="deny">Neka</button>
            <button type="button" class="btn btn--choice" data-consent-choice="accept">Acceptera</button>
        </div>
    </div>

    <script src="/<?=$asset('static/js/site.js')?>" defer></script>
</body>
</html>
