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

    <!-- Google Tag Manager -->
    <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
    new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
    j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
    'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
    })(window,document,'script','dataLayer','GTM-WRVQ8PTZ');</script>
    <!-- End Google Tag Manager -->

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400..800;1,9..144,400..700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/<?=$asset('static/css/site.css')?>">
    <?php if ($page === 'home') { ?>
    <link rel="preload" as="image" href="/static/media/images/opt/hero-burger.webp" type="image/webp">
    <?php } ?>

    <script type="application/ld+json"><?=json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG)?></script>
</head>
<body class="page-<?=functions::e($page)?>">
    <!-- Google Tag Manager (noscript) -->
    <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-WRVQ8PTZ" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>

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

    <script src="/<?=$asset('static/js/site.js')?>" defer></script>
</body>
</html>
