<?php
$menuId = (int)($_GET['menuId'] ?? 0);
$menu = $menuId > 0 ? $f->getMenu($menuId) : null;

if (!$menu) { ?>
    <div class="ed-empty"><i class="bi bi-question-circle"></i><h1 class="h4">Menyn finns inte</h1><a href="/?page=edit&amp;editorPage=menu">Tillbaka till menyer</a></div>
<?php return; }

[$title, $subtitle] = functions::splitTitle($menu['name']);
$sections = $f->getMenuBuilderData($menuId);
$usedCategoryIds = array_map(fn($s) => (int)$s['categoryId'], $sections);
$allCategories = $f->getEditorCategories();
$allItems = $f->getEditorItems();
?>
<a class="ed-back" href="/?page=edit&amp;editorPage=menu"><i class="bi bi-arrow-left"></i> Menyer &amp; rätter</a>
<div class="ed-header">
    <div>
        <p class="ed-eyebrow">Menybyggare<?=$menu['enabled'] ? '' : ' · <span class="text-warning">Dold på webbplatsen</span>'?></p>
        <h1><?=functions::e($title)?><?php if ($subtitle !== '') { ?> <span class="text-secondary fw-normal fs-5"><?=functions::e($subtitle)?></span><?php } ?></h1>
        <p>Dra i <i class="bi bi-grip-vertical"></i> för att ändra ordning. Dölj en rätt tillfälligt med reglaget istället för att ta bort den.</p>
    </div>
    <div class="d-flex gap-2">
        <a class="btn btn-outline-primary" href="<?=functions::url('menu', 'meny-'.$menuId)?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> Visa</a>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCategoryModal"><i class="bi bi-plus-lg"></i> Lägg till kategori</button>
    </div>
</div>

<div class="ed-builder" id="builder">
    <?php foreach ($sections as $section) { ?>
    <section class="ed-cat" data-scope="category" data-id="<?=(int)$section['id']?>">
        <header class="ed-cat__head">
            <span class="ed-handle ed-handle--cat" title="Dra för att flytta" aria-hidden="true"><i class="bi bi-grip-vertical"></i></span>
            <h2><?=functions::e($section['name'])?></h2>
            <span class="badge text-bg-ember"><?=count($section['items'])?> rätter</span>
            <button class="btn-icon btn-icon--danger" type="button" data-remove="remove_categoryRelationRecord" data-id="<?=(int)$section['id']?>" data-confirm="Kategorin &quot;<?=functions::e($section['name'])?>&quot; tas bort från den här menyn (rätterna och kategorin finns kvar)." title="Ta bort från menyn" aria-label="Ta bort kategori från menyn"><i class="bi bi-trash3"></i></button>
        </header>
        <ul class="ed-cat__items" data-items>
            <?php foreach ($section['items'] as $item) { ?>
            <li class="ed-cat__item<?=$item['enabled'] ? '' : ' is-hidden'?>" data-item-id="<?=(int)$item['id']?>">
                <span class="ed-handle" title="Dra för att flytta" aria-hidden="true"><i class="bi bi-grip-vertical"></i></span>
                <span class="ed-cat__name"><?=functions::e(strip_tags(str_ireplace(['<br>', '<br/>', '<br />'], ' ', $item['name'])))?><small><?=functions::plain($item['description'])?></small></span>
                <span class="ed-cat__price"><?=functions::price($item['price'])?></span>
                <div class="form-check form-switch m-0" title="Visa på webbplatsen">
                    <input class="form-check-input" type="checkbox" data-enabled <?=$item['enabled'] ? 'checked' : ''?> aria-label="Visa på webbplatsen">
                </div>
                <button class="btn-icon btn-icon--danger" style="width:32px;height:32px" type="button" data-remove="remove_categoryItemRelationRecord" data-id="<?=(int)$item['id']?>" data-confirm="&quot;<?=functions::e(strip_tags($item['name']))?>&quot; tas bort från den här kategorin i menyn." title="Ta bort" aria-label="Ta bort rätt från kategorin"><i class="bi bi-x-lg"></i></button>
            </li>
            <?php } ?>
        </ul>
        <div class="ed-cat__foot">
            <button class="btn btn-sm btn-outline-primary" type="button" data-add-item="<?=(int)$section['id']?>" data-bs-toggle="modal" data-bs-target="#addItemModal"><i class="bi bi-plus-lg"></i> Lägg till rätt</button>
        </div>
    </section>
    <?php } ?>
</div>
<?php if (count($sections) === 0) { ?>
<div class="ed-card"><div class="ed-empty"><i class="bi bi-diagram-3"></i>Menyn är tom. Börja med att lägga till en kategori.</div></div>
<?php } ?>

<div class="modal fade" id="addCategoryModal" tabindex="-1" aria-labelledby="addCategoryTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><form class="modal-content" id="addCategoryForm">
        <div class="modal-header"><h2 class="modal-title fs-5" id="addCategoryTitle">Lägg till kategori</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Stäng"></button></div>
        <div class="modal-body">
            <label class="form-label" for="addCategorySelect">Kategori</label>
            <select class="form-select" id="addCategorySelect" required>
                <option value="">Välj kategori…</option>
                <?php foreach ($allCategories as $cat) { if (in_array((int)$cat['id'], $usedCategoryIds, true)) continue; ?>
                <option value="<?=(int)$cat['id']?>"><?=functions::e($cat['name'])?></option>
                <?php } ?>
            </select>
            <div class="form-text">Saknas kategorin? Skapa den under <a href="/?page=edit&amp;editorPage=menu">Menyer &amp; rätter → Kategorier</a>.</div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Avbryt</button><button type="submit" class="btn btn-primary">Lägg till</button></div>
    </form></div>
</div>

<div class="modal fade" id="addItemModal" tabindex="-1" aria-labelledby="addItemTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><form class="modal-content" id="addItemForm">
        <div class="modal-header"><h2 class="modal-title fs-5" id="addItemTitle">Lägg till rätt</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Stäng"></button></div>
        <div class="modal-body">
            <label class="form-label" for="addItemFilter">Sök</label>
            <input class="form-control mb-2" type="search" id="addItemFilter" placeholder="Filtrera rätter…" autocomplete="off">
            <select class="form-select" id="addItemSelect" size="10" required aria-label="Rätt">
                <?php foreach ($allItems as $item) { ?>
                <option value="<?=(int)$item['id']?>"><?=functions::e(strip_tags($item['name']))?> — <?=functions::price($item['price'])?> · <?=functions::e(mb_strimwidth(strip_tags(str_ireplace('<br>', ', ', $item['description'])), 0, 50, '…'))?></option>
                <?php } ?>
            </select>
            <div class="form-text">Saknas rätten? Skapa den under <a href="/?page=edit&amp;editorPage=menu">Menyer &amp; rätter → Rätter</a>.</div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Avbryt</button><button type="submit" class="btn btn-primary">Lägg till</button></div>
    </form></div>
</div>

<script>window.ED_MENU_ID = <?=(int)$menuId?>;</script>
