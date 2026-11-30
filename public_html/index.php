<?php
    ob_start();

    // Only the editor needs a session. Public visitors get no cookies before consent.
    if (($_GET['page'] ?? null) === 'edit' && session_status() != PHP_SESSION_ACTIVE) {
        session_start();
    }

    require_once "../private_html/container.php";
    $container = new container();

    // Public pages: slug => [title, meta description]
    $publicPages = [
        'home'    => ['', 'Knifetown Burgers – hantverksburgare på svenskt nötkött i Uppsala. Se menyn, öppettider och beställ online.'],
        'menu'    => ['Meny', 'Hela menyn hos Knifetown Burgers – burgare, tillbehör, dryck och lunch.'],
        'about'   => ['Om oss', 'Historien om Knifetown Burgers – från matvagn i Knivsta till restaurang i Uppsala.'],
        'findus'  => ['Hitta oss', 'Adress, karta och öppettider för Knifetown Burgers i Uppsala.'],
        'contact' => ['Kontakt', 'Kontakta Knifetown Burgers.'],
        'privacy' => ['Integritet & cookies', 'Så hanterar Knifetown Burgers personuppgifter och cookies.'],
    ];

    $page = isset($_GET['page']) && is_string($_GET['page']) ? $_GET['page'] : 'home';

    // Clean URL from .htaccess: /meny -> index.php?route=meny
    if (isset($_GET['route']) && is_string($_GET['route']))
    {
        $routed = array_search(trim($_GET['route'], '/'), functions::ROUTES, true);
        $page = $routed === false ? '__404' : $routed;
    }
    // Old URL (?page=menu) while clean URLs are active -> permanent redirect for SEO
    else if (isset($_GET['page']) && $page !== 'edit' && array_key_exists($page, $publicPages) && functions::cleanUrls())
    {
        header('Location: '.functions::url($page), true, 301);
        exit;
    }

    if ($page === 'edit')
    {
        require "../private_html/layouts/editor.php";
        exit;
    }

    if (!array_key_exists($page, $publicPages))
    {
        http_response_code(404);
        $pageTitle = 'Sidan hittades inte';
        $pageDescription = '';
        $pageFile = "../private_html/pages/error/404.php";
    }
    else
    {
        [$pageTitle, $pageDescription] = $publicPages[$page];
        $pageFile = "../private_html/pages/$page.php";
    }

    require "../private_html/layouts/public.php";
