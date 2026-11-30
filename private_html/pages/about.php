<?php
$aboutContent = $f->getContent('contentAbout');
?>
<section class="page-hero">
    <div class="container container--narrow">
        <p class="eyebrow reveal">Om oss</p>
        <h1 class="page-hero__title reveal">Från matvagn till <em>topplistan</em>.</h1>
    </div>
</section>

<section class="section section--tight">
    <div class="container container--narrow">
        <div class="prose reveal">
            <?php if ($aboutContent !== '') { ?>
                <?=$aboutContent /* HTML managed in the editor by logged-in staff */?>
            <?php } else { ?>
                <p class="about-lead"><?=nl2br(functions::e($f->getContent('homeAboutText')))?></p>
            <?php } ?>
        </div>
    </div>
</section>

<section class="cta cta--compact">
    <div class="container cta__inner reveal">
        <h2 class="cta__title">Smaka själv. <em>Vi ses snart.</em></h2>
        <div class="cta__actions">
            <a class="btn btn--primary btn--lg" href="<?=functions::e($orderUrl)?>" target="_blank" rel="noopener">Beställ online</a>
            <a class="btn btn--ghost btn--lg" href="<?=functions::url('findus')?>">Hitta hit</a>
        </div>
    </div>
</section>
