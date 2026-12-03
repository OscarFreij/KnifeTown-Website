<?php
require_once "../private_html/container.php";

header('Content-Type: application/xml; charset=UTF-8');

$f = (new container())->functions();
$pagesDir = __DIR__.'/../private_html/pages/';
$files = ['home' => 'home.php', 'menu' => 'menu.php', 'about' => 'about.php', 'findus' => 'findus.php', 'contact' => 'contact.php', 'privacy' => 'privacy.php'];
$priority = ['home' => '1.0', 'menu' => '0.9', 'findus' => '0.8', 'about' => '0.6', 'contact' => '0.5', 'privacy' => '0.2'];

echo '<?xml version="1.0" encoding="UTF-8"?>', "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($files as $page => $file) { ?>
    <url>
        <loc><?=htmlspecialchars(functions::absoluteUrl($page), ENT_XML1)?></loc>
        <lastmod><?=date('Y-m-d', $f->getPageLastModified($page, $pagesDir.$file))?></lastmod>
        <priority><?=$priority[$page]?></priority>
    </url>
<?php } ?>
</urlset>
