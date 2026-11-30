<?php
$groups = [];
foreach (functions::contentRegistry() as $key => $def) {
    $groups[$def['group']][$key] = $def;
}
?>
<div class="ed-header">
    <div>
        <p class="ed-eyebrow">Innehåll</p>
        <h1>Texter &amp; innehåll</h1>
        <p>Redigera texterna som visas på webbplatsen. Ändrade fält markeras – spara med knappen längst ner.</p>
    </div>
</div>

<div id="contentFields">
<?php foreach ($groups as $group => $fields) { ?>
    <section class="ed-card">
        <div class="ed-card__head"><h2><?=functions::e($group)?></h2></div>
        <div class="ed-card__body ed-card__body--flush">
            <?php foreach ($fields as $key => $def) {
                $value = $f->getContent($key);
                $id = 'content-'.$key;
            ?>
            <div class="ed-field" data-field data-key="<?=functions::e($key)?>">
                <div class="ed-field__top">
                    <label class="form-label" for="<?=$id?>"><?=functions::e($def['label'])?></label>
                    <?php if ($def['type'] === 'html') { ?>
                    <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none" data-preview-toggle="<?=$id?>"><i class="bi bi-eye"></i> Förhandsgranska</button>
                    <?php } ?>
                </div>
                <?php if ($def['type'] === 'html') { ?>
                    <textarea class="form-control font-mono" id="<?=$id?>" rows="14" spellcheck="false"><?=functions::e($value)?></textarea>
                    <div class="ed-preview d-none" id="<?=$id?>-preview"></div>
                <?php } else if ($def['type'] === 'textarea') { ?>
                    <textarea class="form-control" id="<?=$id?>" rows="3"><?=functions::e($value)?></textarea>
                <?php } else { ?>
                    <input type="<?=$def['type'] === 'url' ? 'url' : 'text'?>" class="form-control" id="<?=$id?>" value="<?=functions::e($value)?>">
                <?php } ?>
                <?php if ($def['help'] !== '') { ?>
                    <div class="form-text"><?=functions::e($def['help'])?></div>
                <?php } ?>
            </div>
            <?php } ?>
        </div>
    </section>
<?php } ?>
</div>
