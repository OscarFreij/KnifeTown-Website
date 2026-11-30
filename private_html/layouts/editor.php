<?php
/** @var container $container */
$f = $container->functions();

// Editor routes: slug => [label, icon, superAdminOnly, showInNav]
$editorPages = [
    'general'     => ['Texter & innehåll', 'bi-fonts', false, true],
    'menu'        => ['Menyer & rätter', 'bi-journal-text', false, true],
    'menuBuilder' => ['Menybyggare', 'bi-diagram-3', false, false],
    'openHours'   => ['Öppettider', 'bi-clock', false, true],
    'admin'       => ['Konton', 'bi-people', true, true],
];

$loggedIn = isset($_SESSION['username']);
$isSuperAdmin = $loggedIn && isset($_SESSION['superAdmin']) && $_SESSION['superAdmin'] == 1;
$editorPage = isset($_GET['editorPage']) && is_string($_GET['editorPage']) ? $_GET['editorPage'] : 'general';

if ($editorPage === 'logout')
{
    $f->logout(); // redirects + exits
}

if (!$loggedIn)
{
    $editorPage = 'login';
}
else if (!array_key_exists($editorPage, $editorPages) || $editorPage === 'login')
{
    header('Location: /?page=edit&editorPage=general', true, 302);
    exit;
}
else if ($editorPages[$editorPage][2] && !$isSuperAdmin)
{
    http_response_code(403);
}

$asset = fn(string $path) => $path.'?v='.@filemtime(__DIR__.'/../../public_html/'.$path);
$title = $editorPage === 'login' ? 'Logga in' : $editorPages[$editorPage][0];
$jsFile = 'static/js/editor/'.$editorPage.'.js';
?><!DOCTYPE html>
<html lang="sv" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?=functions::e($title)?> · Knifetown Editor</title>
    <link rel="icon" type="image/png" href="/static/media/images/logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500..700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/<?=$asset('static/css/editor.css')?>">
</head>
<body class="editor<?=$editorPage === 'login' ? ' editor--login' : ''?>">

<?php if ($editorPage === 'login') { ?>
    <?php require __DIR__.'/../pages/editor/pages/login.php'; ?>
<?php } else { ?>
    <aside class="ed-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="edSidebar" aria-label="Editor-navigering">
        <div class="ed-sidebar__head">
            <a class="ed-brand" href="/?page=edit">
                <img src="/static/media/images/logo.png" alt="" width="40" height="40">
                <span>Knifetown<small>Editor</small></span>
            </a>
            <button type="button" class="btn-close d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#edSidebar" aria-label="Stäng"></button>
        </div>
        <nav class="ed-nav">
            <?php foreach ($editorPages as $slug => [$label, $icon, $superOnly, $inNav]) {
                if (!$inNav || ($superOnly && !$isSuperAdmin)) continue;
                $active = $editorPage === $slug || ($slug === 'menu' && $editorPage === 'menuBuilder');
            ?>
            <a class="ed-nav__link<?=$active ? ' is-active' : ''?>" href="/?page=edit&amp;editorPage=<?=$slug?>"<?=$active ? ' aria-current="page"' : ''?>>
                <i class="bi <?=$icon?>"></i> <?=$label?>
            </a>
            <?php } ?>
        </nav>
        <div class="ed-sidebar__foot">
            <a class="ed-nav__link" href="/" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> Visa webbplatsen</a>
            <div class="ed-user">
                <span class="ed-user__avatar"><?=functions::e(mb_strtoupper(mb_substr($_SESSION['username'], 0, 1)))?></span>
                <span class="ed-user__name"><?=functions::e($_SESSION['username'])?><small><?=$isSuperAdmin ? 'Superadmin' : 'Redaktör'?></small></span>
                <a class="ed-user__logout" href="/?page=edit&amp;editorPage=logout" title="Logga ut" aria-label="Logga ut"><i class="bi bi-box-arrow-right"></i></a>
            </div>
        </div>
    </aside>

    <div class="ed-main">
        <header class="ed-topbar d-lg-none">
            <button class="btn btn-icon" type="button" data-bs-toggle="offcanvas" data-bs-target="#edSidebar" aria-controls="edSidebar" aria-label="Meny">
                <i class="bi bi-list"></i>
            </button>
            <span class="ed-topbar__title"><?=functions::e($title)?></span>
        </header>

        <main class="ed-content">
            <?php
            if (http_response_code() === 403) {
                echo '<div class="ed-empty"><i class="bi bi-shield-lock"></i><h1 class="h4">Ingen åtkomst</h1><p>Den här sidan kräver superadmin-behörighet.</p></div>';
            } else {
                require __DIR__.'/../pages/editor/pages/'.$editorPage.'.php';
            }
            ?>
        </main>
    </div>
<?php } ?>

    <div class="toast-container position-fixed bottom-0 end-0 p-3" id="edToasts" aria-live="polite"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <?php if ($editorPage === 'menuBuilder') { ?>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.15.2/Sortable.min.js" integrity="sha384-BSxuMLxX+FCbTdYec3TbXlnMGEEM2QXTFdtDaveen71o+jswm2J36+xFqp8k4VHM" crossorigin="anonymous"></script>
    <?php } ?>
    <script src="/<?=$asset('static/js/editor/common.js')?>"></script>
    <?php if (file_exists(__DIR__.'/../../public_html/'.$jsFile) && http_response_code() !== 403) { ?>
    <script src="/<?=$asset($jsFile)?>"></script>
    <?php } ?>
</body>
</html>
