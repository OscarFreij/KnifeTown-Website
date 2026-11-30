<?php
$menus = $f->getEditorMenus();
$categories = $f->getEditorCategories();
$items = $f->getEditorItems();
$br2nl = fn($s) => preg_replace('/<br\s*\/?>\r?\n?/i', "\n", (string)$s);
?>
<div class="ed-header">
    <div>
        <p class="ed-eyebrow">Meny</p>
        <h1>Menyer &amp; rätter</h1>
        <p>Rätter och kategorier skapas här och placeras sedan i en meny med <strong>Menybyggaren</strong>. Samma rätt kan finnas i flera menyer.</p>
    </div>
    <a class="btn btn-outline-primary" href="<?=functions::url('menu')?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> Visa menysidan</a>
</div>

<ul class="nav nav-tabs mb-0" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-menus" type="button" role="tab">Menyer <span class="badge text-bg-ember ms-1"><?=count($menus)?></span></button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-items" type="button" role="tab">Rätter <span class="badge text-bg-ember ms-1"><?=count($items)?></span></button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-categories" type="button" role="tab">Kategorier <span class="badge text-bg-ember ms-1"><?=count($categories)?></span></button>
    </li>
</ul>

<div class="tab-content" id="menuEditor">
    <!-- Menus -->
    <section class="tab-pane fade show active ed-card" id="tab-menus" role="tabpanel" style="border-top-left-radius:0">
        <div class="ed-card__head">
            <div>
                <h2>Menyer</h2>
                <p>Varje synlig meny blir en flik på menysidan, i ordningen nedan (lägst först).</p>
            </div>
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createMenuModal"><i class="bi bi-plus-lg"></i> Ny meny</button>
        </div>
        <ul class="ed-rows">
            <li class="ed-row ed-row--head ed-cols-menu"><span>Namn &amp; underrubrik</span><span>Ordning</span><span>Synlig</span><span></span></li>
            <?php foreach ($menus as $menu) { [$title, $subtitle] = functions::splitTitle($menu['name']); ?>
            <li class="ed-row ed-cols-menu" data-scope="menu" data-id="<?=(int)$menu['id']?>">
                <div class="d-flex flex-column flex-sm-row gap-2">
                    <input class="form-control" data-k="title" value="<?=functions::e($title)?>" aria-label="Namn" placeholder="Namn">
                    <input class="form-control" data-k="subtitle" value="<?=functions::e($subtitle)?>" aria-label="Underrubrik" placeholder="Underrubrik (valfri)">
                </div>
                <div><span class="ed-mobile-label">Ordning</span><input class="form-control" type="number" data-k="loadOrder" value="<?=(int)$menu['loadOrder']?>" aria-label="Ordning"></div>
                <div class="form-check form-switch m-0"><span class="ed-mobile-label">Synlig</span><input class="form-check-input" type="checkbox" data-k="enabled" <?=$menu['enabled'] ? 'checked' : ''?> aria-label="Synlig på webbplatsen"></div>
                <div class="ed-row__actions">
                    <a class="btn btn-sm btn-outline-primary" href="/?page=edit&amp;editorPage=menuBuilder&amp;menuId=<?=(int)$menu['id']?>"><i class="bi bi-diagram-3"></i> Bygg meny</a>
                    <button class="btn-icon btn-icon--danger" type="button" data-delete="remove_menu" data-confirm="Menyn &quot;<?=functions::e($title)?>&quot; och dess upplägg tas bort. Rätterna finns kvar." title="Ta bort" aria-label="Ta bort meny"><i class="bi bi-trash3"></i></button>
                </div>
            </li>
            <?php } ?>
        </ul>
        <?php if (count($menus) === 0) { ?><div class="ed-empty"><i class="bi bi-journal-plus"></i>Inga menyer än.</div><?php } ?>
    </section>

    <!-- Items -->
    <section class="tab-pane fade ed-card" id="tab-items" role="tabpanel">
        <div class="ed-card__head">
            <div class="ed-search">
                <i class="bi bi-search"></i>
                <input type="search" class="form-control" placeholder="Sök rätt…" id="itemSearch" aria-label="Sök rätt">
            </div>
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createItemModal"><i class="bi bi-plus-lg"></i> Ny rätt</button>
        </div>
        <div class="ed-items" id="itemList">
            <?php foreach ($items as $item) { $img = functions::imageSrc($item['imageData']); ?>
            <article class="ed-item" data-scope="item" data-id="<?=(int)$item['id']?>" data-search="<?=functions::e(mb_strtolower(strip_tags($item['name'].' '.$item['description'])))?>">
                <label class="ed-item__image" title="Byt bild">
                    <?php if ($img) { ?><img src="<?=functions::e($img)?>" alt=""><button type="button" class="ed-item__image-remove" data-remove-image title="Ta bort bild" aria-label="Ta bort bild"><i class="bi bi-x-lg"></i></button><?php } else { ?><i class="bi bi-image"></i><?php } ?>
                    <input type="file" accept="image/*" data-image-input aria-label="Välj bild">
                </label>
                <div class="d-grid gap-2">
                    <input class="form-control form-control-sm fw-semibold" data-k="name" value="<?=functions::e($item['name'])?>" aria-label="Namn" placeholder="Namn">
                    <div class="input-group input-group-sm">
                        <input class="form-control" data-k="price" value="<?=functions::e($item['price'])?>" aria-label="Pris" placeholder="Pris, t.ex. 135 / 160">
                        <span class="input-group-text">kr</span>
                    </div>
                    <textarea class="form-control form-control-sm" rows="3" data-k="description" aria-label="Beskrivning" placeholder="Beskrivning"><?=functions::e($br2nl($item['description']))?></textarea>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="ed-item__meta">
                            <?php if ((int)$item['usageCount'] > 0) { ?><i class="bi bi-diagram-3"></i> I <?=(int)$item['usageCount']?> kategori<?=(int)$item['usageCount'] === 1 ? '' : 'er'?><?php } else { ?><span class="text-warning"><i class="bi bi-exclamation-circle"></i> Används inte i någon meny</span><?php } ?>
                        </span>
                        <button class="btn-icon btn-icon--danger" style="width:32px;height:32px" type="button" data-delete="remove_menuItem" data-confirm="&quot;<?=functions::e(strip_tags($item['name']))?>&quot; tas bort från alla menyer." title="Ta bort" aria-label="Ta bort rätt"><i class="bi bi-trash3"></i></button>
                    </div>
                </div>
            </article>
            <?php } ?>
        </div>
        <div class="ed-empty d-none" id="itemEmpty"><i class="bi bi-search"></i>Inga rätter matchar sökningen.</div>
    </section>

    <!-- Categories -->
    <section class="tab-pane fade ed-card" id="tab-categories" role="tabpanel">
        <div class="ed-card__head">
            <div>
                <h2>Kategorier</h2>
                <p>T.ex. Burgare, Tillbehör, Dryck. Visas som rubriker i menyerna.</p>
            </div>
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createCategoryModal"><i class="bi bi-plus-lg"></i> Ny kategori</button>
        </div>
        <ul class="ed-rows">
            <li class="ed-row ed-row--head ed-cols-cat"><span>Namn</span><span>Används i</span><span></span></li>
            <?php foreach ($categories as $cat) { ?>
            <li class="ed-row ed-cols-cat" data-scope="category" data-id="<?=(int)$cat['id']?>">
                <input class="form-control" data-k="name" value="<?=functions::e($cat['name'])?>" aria-label="Namn">
                <span class="text-secondary small"><?=(int)$cat['usageCount']?> meny<?=(int)$cat['usageCount'] === 1 ? '' : 'er'?></span>
                <div class="ed-row__actions">
                    <button class="btn-icon btn-icon--danger" type="button" data-delete="remove_category" data-confirm="Kategorin &quot;<?=functions::e($cat['name'])?>&quot; tas bort från alla menyer. Rätterna finns kvar." title="Ta bort" aria-label="Ta bort kategori"><i class="bi bi-trash3"></i></button>
                </div>
            </li>
            <?php } ?>
        </ul>
    </section>
</div>

<!-- Modals -->
<div class="modal fade" id="createMenuModal" tabindex="-1" aria-labelledby="createMenuTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><form class="modal-content" data-create="create_menu">
        <div class="modal-header"><h2 class="modal-title fs-5" id="createMenuTitle">Ny meny</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Stäng"></button></div>
        <div class="modal-body">
            <div class="mb-3"><label class="form-label" for="newMenuTitle">Namn</label><input class="form-control" id="newMenuTitle" name="title" required placeholder="t.ex. Lunchmeny"></div>
            <div class="mb-3"><label class="form-label" for="newMenuSub">Underrubrik <span class="text-secondary fw-normal">(valfri)</span></label><input class="form-control" id="newMenuSub" name="subtitle" placeholder="t.ex. Alla dagar 10–15"></div>
            <div class="row g-3">
                <div class="col-6"><label class="form-label" for="newMenuOrder">Ordning</label><input class="form-control" type="number" id="newMenuOrder" name="loadOrder" value="<?=count($menus) + 1?>"></div>
                <div class="col-6 d-flex align-items-end"><div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" id="newMenuEnabled" name="enabled" checked><label class="form-check-label" for="newMenuEnabled">Synlig direkt</label></div></div>
            </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Avbryt</button><button type="submit" class="btn btn-primary">Skapa meny</button></div>
    </form></div>
</div>

<div class="modal fade" id="createCategoryModal" tabindex="-1" aria-labelledby="createCategoryTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><form class="modal-content" data-create="create_category">
        <div class="modal-header"><h2 class="modal-title fs-5" id="createCategoryTitle">Ny kategori</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Stäng"></button></div>
        <div class="modal-body"><label class="form-label" for="newCatName">Namn</label><input class="form-control" id="newCatName" name="name" required placeholder="t.ex. Desserter"></div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Avbryt</button><button type="submit" class="btn btn-primary">Skapa kategori</button></div>
    </form></div>
</div>

<div class="modal fade" id="createItemModal" tabindex="-1" aria-labelledby="createItemTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><form class="modal-content" data-create="create_menuItem">
        <div class="modal-header"><h2 class="modal-title fs-5" id="createItemTitle">Ny rätt</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Stäng"></button></div>
        <div class="modal-body">
            <div class="row g-3">
                <div class="col-8"><label class="form-label" for="newItemName">Namn</label><input class="form-control" id="newItemName" name="name" required></div>
                <div class="col-4"><label class="form-label" for="newItemPrice">Pris</label><input class="form-control" id="newItemPrice" name="price" placeholder="135 / 160"></div>
                <div class="col-12"><label class="form-label" for="newItemDesc">Beskrivning</label><textarea class="form-control" id="newItemDesc" name="description" rows="3"></textarea><div class="form-text">Radbrytningar visas på webbplatsen.</div></div>
                <div class="col-12"><label class="form-label" for="newItemImage">Bild <span class="text-secondary fw-normal">(valfri)</span></label><input class="form-control" type="file" accept="image/*" id="newItemImage" name="image"><div class="form-text">Bilden förminskas automatiskt.</div></div>
            </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Avbryt</button><button type="submit" class="btn btn-primary">Skapa rätt</button></div>
    </form></div>
</div>
