<?php
$featured = $f->getFeaturedItems(3);
?>
<section class="hero">
    <picture class="hero__media">
        <source srcset="/static/media/images/opt/hero-burger.webp" type="image/webp">
        <img src="/static/media/images/opt/hero-burger.jpg" alt="Burgare med cheddar, jalapeño och rödlök" width="1245" height="833" fetchpriority="high">
    </picture>
    <div class="hero__shade" aria-hidden="true"></div>

    <div class="container hero__content">
        <p class="eyebrow reveal"><?=functions::e($f->getContent('homeHeroKicker'))?></p>
        <h1 class="hero__title reveal"><?=functions::accentTitle($f->getContent('homeHeroTitle'))?></h1>
        <p class="hero__lead reveal"><?=nl2br(functions::e($f->getContent('homeHeroText')))?></p>
        <div class="hero__actions reveal">
            <a class="btn btn--primary btn--lg" href="<?=functions::e($orderUrl)?>" target="_blank" rel="noopener">
                Beställ online <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
            </a>
            <a class="btn btn--ghost btn--lg" href="<?=functions::url('menu')?>">Se menyn</a>
        </div>
        <p class="hero__status status__inline status--<?=$status['state']?> reveal">
            <span class="status__dot" aria-hidden="true"></span>
            <?=functions::e($status['label'])?> <span><?=functions::e($status['detail'])?></span>
            <span class="hero__sep" aria-hidden="true">·</span>
            <span><?=functions::e($address)?></span>
        </p>
    </div>

    <a class="hero__scroll" href="#signatur" aria-label="Scrolla ner"><i class="bi bi-arrow-down"></i></a>
</section>

<div class="ticker" aria-hidden="true">
    <div class="ticker__track">
        <?php for ($i = 0; $i < 2; $i++) { ?>
        <span>Svenskt nötkött</span><i>✦</i>
        <span>5/5 hos Burger Dudes</span><i>✦</i>
        <span>Topp 5 i Sverige 2024</span><i>✦</i>
        <span>Glutenfritt bröd finns</span><i>✦</i>
        <span>Äta här eller ta med</span><i>✦</i>
        <?php } ?>
    </div>
</div>

<?php if (count($featured) > 0) { ?>
<section class="section" id="signatur">
    <div class="container">
        <div class="section__head reveal">
            <p class="eyebrow">Från grillen</p>
            <h2 class="section__title">Våra <em>signaturer</em></h2>
            <a class="link link--arrow" href="<?=functions::url('menu')?>">Hela menyn <i class="bi bi-arrow-right"></i></a>
        </div>

        <div class="signature">
            <figure class="signature__image reveal">
                <picture>
                    <source srcset="/static/media/images/opt/burger-smash.webp" type="image/webp">
                    <img src="/static/media/images/opt/burger-smash.jpg" alt="Dubbel burgare med cheddar och karamelliserad rödlök" width="936" height="663" loading="lazy">
                </picture>
            </figure>
            <ol class="signature__list">
                <?php foreach ($featured as $i => $item) { ?>
                <li class="signature__item reveal">
                    <span class="signature__num"><?=sprintf('%02d', $i + 1)?></span>
                    <div>
                        <div class="signature__row">
                            <h3><?=functions::plain($item['name'])?></h3>
                            <span class="price"><?=functions::price($item['price'])?></span>
                        </div>
                        <?php if (trim(strip_tags($item['description'])) !== '') { ?>
                        <p><?=functions::rich($item['description'])?></p>
                        <?php } ?>
                    </div>
                </li>
                <?php } ?>
            </ol>
        </div>
    </div>
</section>
<?php } ?>

<section class="section section--alt">
    <div class="container split">
        <figure class="split__media reveal">
            <picture>
                <source srcset="/static/media/images/opt/restaurang.webp" type="image/webp">
                <img src="/static/media/images/opt/restaurang.jpg" alt="Restaurangen på Kungsängsvägen med stora flätade taklampor" width="1400" height="1750" loading="lazy">
            </picture>
            <figcaption class="split__badge">
                <strong>5/5</strong>
                <span>Burger Dudes</span>
            </figcaption>
        </figure>
        <div class="split__body reveal">
            <p class="eyebrow">Om Knifetown</p>
            <h2 class="section__title"><?=functions::accentTitle($f->getContent('homeAboutTitle'))?></h2>
            <p class="lead"><?=nl2br(functions::e($f->getContent('homeAboutText')))?></p>
            <ul class="facts">
                <li><strong>Topp 5</strong><span>på Burger Dudes lista över Sveriges bästa burgare 2024</span></li>
                <li><strong>100%</strong><span>svenskt nötkött i våra burgare</span></li>
                <li><strong>Glutenfritt</strong><span>bröd finns – fråga vid beställning</span></li>
            </ul>
            <a class="btn btn--ghost" href="<?=functions::url('about')?>">Läs mer om oss</a>
        </div>
    </div>
</section>

<section class="section">
    <div class="container visit">
        <div class="visit__card reveal">
            <p class="eyebrow">Välkommen in</p>
            <h2 class="section__title">Öppettider</h2>
            <?php require __DIR__.'/../partials/hours.php'; ?>
        </div>
        <div class="visit__card visit__card--map reveal">
            <span class="visit__pin" aria-hidden="true"></span>
            <p class="eyebrow">Hitta hit</p>
            <h2 class="section__title">Kungsängen, <em>Uppsala</em></h2>
            <p class="lead"><?=functions::e($address)?></p>
            <div class="visit__actions">
                <a class="btn btn--primary" href="<?=functions::e(functions::directionsUrl($address))?>" target="_blank" rel="noopener">
                    <i class="bi bi-signpost-split" aria-hidden="true"></i> Vägbeskrivning
                </a>
                <a class="btn btn--ghost" href="<?=functions::url('findus')?>">Visa karta</a>
            </div>
        </div>
    </div>
</section>

<section class="cta">
    <div class="container cta__inner reveal">
        <h2 class="cta__title">Hungrig? <em>Vi tänder grillen.</em></h2>
        <p>Beställ online och hämta när det passar dig.</p>
        <a class="btn btn--primary btn--lg" href="<?=functions::e($orderUrl)?>" target="_blank" rel="noopener">Beställ online <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
    </div>
</section>
