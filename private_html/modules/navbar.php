<?php
$navItems = [
    'home' => 'Hem',
    'menu' => 'Meny',
    'about' => 'Om oss',
    'findus' => 'Hitta oss',
    'contact' => 'Kontakt',
];
$navHref = fn(string $slug) => functions::url($slug);
?>
<header class="site-header<?=$page === 'home' ? ' is-overlay' : ''?>" data-header>
    <div class="site-header__inner">
        <a class="brand" href="/" aria-label="Knifetown Burgers – startsida">
            <img src="/static/media/images/logo.png" alt="" width="56" height="56">
            <span class="brand__name">Knifetown<span>Burgers</span></span>
        </a>

        <nav class="nav" aria-label="Huvudmeny">
            <ul class="nav__list">
                <?php foreach ($navItems as $slug => $label) { ?>
                <li><a class="nav__link<?=$page === $slug ? ' is-active' : ''?>" href="<?=$navHref($slug)?>"<?=$page === $slug ? ' aria-current="page"' : ''?>><?=$label?></a></li>
                <?php } ?>
            </ul>
        </nav>

        <div class="site-header__actions">
            <div class="status" data-popover>
                <button class="status__pill status--<?=$status['state']?>" type="button" aria-expanded="false" aria-controls="hours-popover" data-popover-toggle>
                    <span class="status__dot" aria-hidden="true"></span>
                    <span class="status__label"><?=functions::e($status['label'])?></span>
                    <span class="status__detail"><?=functions::e($status['detail'])?></span>
                    <i class="bi bi-chevron-down" aria-hidden="true"></i>
                </button>
                <div class="status__popover" id="hours-popover" hidden data-popover-panel>
                    <p class="status__popover-title">Öppettider</p>
                    <?php require __DIR__.'/../partials/hours.php'; ?>
                </div>
            </div>
            <a class="btn btn--primary btn--sm site-header__order" href="<?=functions::e($orderUrl)?>" target="_blank" rel="noopener">
                Beställ <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
            </a>
            <button class="nav-toggle" type="button" aria-label="Öppna meny" aria-expanded="false" aria-controls="mobile-nav" data-nav-toggle>
                <span></span><span></span>
            </button>
        </div>
    </div>
</header>

<div class="mobile-nav" id="mobile-nav" hidden data-mobile-nav>
    <nav aria-label="Mobilmeny">
        <ul>
            <?php foreach ($navItems as $slug => $label) { ?>
            <li><a href="<?=$navHref($slug)?>"<?=$page === $slug ? ' aria-current="page"' : ''?>><?=$label?></a></li>
            <?php } ?>
        </ul>
    </nav>
    <div class="mobile-nav__footer">
        <p class="status__inline status--<?=$status['state']?>">
            <span class="status__dot" aria-hidden="true"></span>
            <?=functions::e($status['label'])?> <span><?=functions::e($status['detail'])?></span>
        </p>
        <a class="btn btn--primary btn--block" href="<?=functions::e($orderUrl)?>" target="_blank" rel="noopener">Beställ online</a>
    </div>
</div>
