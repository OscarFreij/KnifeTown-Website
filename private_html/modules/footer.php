<?php $footerQuote = $f->getContent('quoteFooter'); ?>
<footer class="site-footer">
    <div class="container">
        <?php if ($footerQuote !== '') { ?>
        <p class="site-footer__quote">”<?=functions::e(trim(strip_tags($footerQuote)))?>”</p>
        <?php } ?>
        <div class="site-footer__grid">
            <div class="site-footer__brand">
                <img src="/static/media/images/logo.png" alt="Knifetown Burgers" width="96" height="96" loading="lazy">
                <p>Hantverksburgare på svenskt nötkött. Född i Knivsta, grillad i Uppsala.</p>
                <div class="socials">
                    <a href="https://www.instagram.com/knifetownburgers/" target="_blank" rel="noopener" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
                    <a href="https://www.facebook.com/profile.php?id=100063505151036" target="_blank" rel="noopener" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
                </div>
            </div>
            <div>
                <h2 class="site-footer__title">Besök oss</h2>
                <address>
                    <?=functions::e($address)?><br>
                    <a class="link" href="<?=functions::e(functions::directionsUrl($address))?>" target="_blank" rel="noopener">Vägbeskrivning <i class="bi bi-arrow-up-right"></i></a>
                </address>
            </div>
            <div>
                <h2 class="site-footer__title">Öppettider</h2>
                <?php require __DIR__.'/../partials/hours.php'; ?>
            </div>
            <div>
                <h2 class="site-footer__title">Genvägar</h2>
                <ul class="site-footer__links">
                    <li><a href="<?=functions::url('menu')?>">Meny</a></li>
                    <li><a href="<?=functions::e($orderUrl)?>" target="_blank" rel="noopener">Beställ online</a></li>
                    <li><a href="<?=functions::url('about')?>">Om oss</a></li>
                    <li><a href="<?=functions::url('contact')?>">Kontakt</a></li>
                </ul>
            </div>
        </div>
        <div class="site-footer__bottom">
            <span>Knifetown Burgers <a class="site-footer__admin" href="/?page=edit" aria-label="Administration">&copy;</a> <?=date('Y')?></span>
            <span class="site-footer__legal">
                <a href="<?=functions::url('privacy')?>">Integritet &amp; cookies</a>
                <button type="button" class="site-footer__linkbtn" data-consent-open>Cookie-inställningar</button>
                <span>Webbplats av <a href="https://offthegridcg.me/" target="_blank" rel="author noopener">Oscar Freij</a></span>
            </span>
        </div>
    </div>
</footer>
