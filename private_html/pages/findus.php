<section class="page-hero">
    <div class="container">
        <p class="eyebrow reveal">Hitta oss</p>
        <h1 class="page-hero__title reveal">Välkommen till <em>Kungsängen</em>.</h1>
        <p class="page-hero__lead reveal"><?=functions::e($address)?></p>
    </div>
</section>

<section class="section section--tight">
    <div class="container findus">
        <div class="findus__map reveal">
            <div class="map-consent" data-map-src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d1691.407983902509!2d17.785137976135005!3d59.7255966634627!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x465fb9b9dd7058a5%3A0x8fb2e38fc016f6ca!2sKnifetown%20Burgers!5e0!3m2!1ssv!2sse!4v1653653397197!5m2!1ssv!2sse">
                <i class="bi bi-geo-alt" aria-hidden="true"></i>
                <p>Kartan visas via Google Maps. När du laddar den får Google din IP-adress och kan sätta cookies.</p>
                <div class="map-consent__actions">
                    <button type="button" class="btn btn--primary" data-map-load>Visa karta</button>
                    <a class="btn btn--ghost" href="<?=functions::e(functions::directionsUrl($address))?>" target="_blank" rel="noopener">Öppna i Google Maps</a>
                </div>
            </div>
        </div>
        <aside class="findus__info">
            <div class="visit__card reveal">
                <p class="eyebrow">Adress</p>
                <address class="findus__address"><?=functions::e($address)?></address>
                <a class="btn btn--primary btn--block" href="<?=functions::e(functions::directionsUrl($address))?>" target="_blank" rel="noopener">
                    <i class="bi bi-signpost-split" aria-hidden="true"></i> Vägbeskrivning
                </a>
            </div>
            <div class="visit__card reveal">
                <p class="eyebrow">Öppettider</p>
                <p class="status__inline status--<?=$status['state']?>">
                    <span class="status__dot" aria-hidden="true"></span>
                    <?=functions::e($status['label'])?> <span><?=functions::e($status['detail'])?></span>
                </p>
                <?php require __DIR__.'/../partials/hours.php'; ?>
            </div>
        </aside>
    </div>
</section>
