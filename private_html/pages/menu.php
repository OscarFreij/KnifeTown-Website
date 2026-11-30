<?php
$menus = $f->getPublicMenus();

// Structured data: schema.org Menu built from the same data
$menuSchema = ['@context' => 'https://schema.org', '@type' => 'Menu', 'name' => 'Knifetown Burgers meny', 'inLanguage' => 'sv', 'hasMenuSection' => []];
foreach ($menus as $menu) {
    foreach ($menu['categories'] as $category) {
        $section = ['@type' => 'MenuSection', 'name' => trim($menu['title'].' – '.$category['name']), 'hasMenuItem' => []];
        foreach ($category['items'] as $item) {
            $entry = ['@type' => 'MenuItem', 'name' => trim(html_entity_decode(strip_tags(str_ireplace(['<br>', '<br/>', '<br />'], ' ', $item['name']))))];
            $desc = trim(html_entity_decode(strip_tags(preg_replace('/<br\s*\/?>/i', ', ', $item['description']))));
            if ($desc !== '') $entry['description'] = $desc;
            $price = functions::priceNumber($item['price']);
            if ($price !== null) $entry['offers'] = ['@type' => 'Offer', 'price' => $price, 'priceCurrency' => 'SEK'];
            $section['hasMenuItem'][] = $entry;
        }
        $menuSchema['hasMenuSection'][] = $section;
    }
}
?>
<section class="page-hero page-hero--menu">
    <div class="container">
        <p class="eyebrow reveal">Meny</p>
        <h1 class="page-hero__title reveal">Gjort för att <em>ätas</em>.</h1>
        <p class="page-hero__lead reveal">Svenskt nötkött, smält cheddar och tillbehör som håller samma nivå. Glutenfritt bröd finns – fråga bara när du beställer.</p>
        <div class="page-hero__actions reveal">
            <a class="btn btn--primary" href="<?=functions::e($orderUrl)?>" target="_blank" rel="noopener">Beställ online <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
        </div>
    </div>
</section>

<section class="section section--tight">
    <div class="container">
        <?php if (count($menus) === 0) { ?>
            <div class="empty">
                <p>Menyn uppdateras just nu. Se hela utbudet och beställ direkt hos oss online.</p>
                <a class="btn btn--primary" href="<?=functions::e($orderUrl)?>" target="_blank" rel="noopener">Till beställningen</a>
            </div>
        <?php } else { ?>

        <?php if (count($menus) > 1) { ?>
        <div class="menu-tabs" role="tablist" aria-label="Välj meny" data-tabs>
            <?php foreach ($menus as $i => $menu) { ?>
            <button class="menu-tabs__tab" role="tab" type="button" id="tab-<?=$menu['id']?>" aria-controls="meny-<?=$menu['id']?>" aria-selected="<?=$i === 0 ? 'true' : 'false'?>"<?=$i === 0 ? '' : ' tabindex="-1"'?>>
                <span><?=functions::e($menu['title'])?></span>
                <?php if ($menu['subtitle'] !== '') { ?><small><?=functions::e($menu['subtitle'])?></small><?php } ?>
            </button>
            <?php } ?>
        </div>
        <?php } ?>

        <?php foreach ($menus as $i => $menu) { ?>
        <div class="menu-panel" id="meny-<?=$menu['id']?>"<?=count($menus) > 1 ? ' role="tabpanel" aria-labelledby="tab-'.$menu['id'].'" data-tab-panel' : ''?><?=$i > 0 ? ' data-inactive' : ''?>>
            <h2 class="visually-hidden"><?=functions::e(trim($menu['title'].' '.$menu['subtitle']))?></h2>

            <?php if (count($menu['categories']) > 1) { ?>
            <nav class="menu-cats" aria-label="Kategorier">
                <?php foreach ($menu['categories'] as $category) { ?>
                <a href="#kat-<?=$menu['id']?>-<?=$category['relationId']?>"><?=functions::e($category['name'])?></a>
                <?php } ?>
            </nav>
            <?php } ?>

            <?php foreach ($menu['categories'] as $category) { ?>
            <section class="menu-section" id="kat-<?=$menu['id']?>-<?=$category['relationId']?>">
                <header class="menu-section__head">
                    <h3><?=functions::e($category['name'])?></h3>
                    <span class="menu-section__count"><?=count($category['items'])?> st</span>
                </header>
                <ul class="menu-list">
                    <?php foreach ($category['items'] as $item) {
                        $img = functions::imageSrc($item['imageData']);
                        $desc = trim(strip_tags($item['description']));
                    ?>
                    <li class="menu-item<?=$img ? ' has-image' : ''?>">
                        <?php if ($img) { ?>
                        <img class="menu-item__image" src="<?=functions::e($img)?>" alt="" loading="lazy">
                        <?php } ?>
                        <div class="menu-item__body">
                            <div class="menu-item__row">
                                <h4 class="menu-item__name"><?=functions::rich($item['name'])?></h4>
                                <span class="menu-item__leader" aria-hidden="true"></span>
                                <span class="price"><?=functions::price($item['price'])?></span>
                            </div>
                            <?php if ($desc !== '') { ?>
                            <p class="menu-item__desc"><?=functions::rich($item['description'])?></p>
                            <?php } ?>
                        </div>
                    </li>
                    <?php } ?>
                </ul>
            </section>
            <?php } ?>
        </div>
        <?php } ?>

        <aside class="note reveal">
            <i class="bi bi-info-circle" aria-hidden="true"></i>
            <p><strong>Glutenfritt bröd finns.</strong> Har du allergier? Fråga oss vid beställning så hjälper vi dig.</p>
        </aside>
        <?php } ?>
    </div>
</section>

<section class="cta cta--compact">
    <div class="container cta__inner reveal">
        <h2 class="cta__title">Bestämt dig? <em>Beställ direkt.</em></h2>
        <a class="btn btn--primary btn--lg" href="<?=functions::e($orderUrl)?>" target="_blank" rel="noopener">Beställ online <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
    </div>
</section>

<?php if (count($menuSchema['hasMenuSection']) > 0) { ?>
<script type="application/ld+json"><?=json_encode($menuSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG)?></script>
<?php } ?>
