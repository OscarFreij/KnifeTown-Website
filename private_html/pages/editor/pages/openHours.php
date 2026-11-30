<?php
$standard = $f->getOpeningStatesStandardData();
$specials = $f->getOpeningStatesSpecialData();
$today = date('Y-m-d');
$upcoming = array_reverse(array_values(array_filter($specials, fn($s) => $s['specialDate'] >= $today)));
$past = array_values(array_filter($specials, fn($s) => $s['specialDate'] < $today));

$renderSpecial = function (array $row) {
    $closed = $row['openTime'] === null || $row['closeTime'] === null;
    $id = (int)$row['id'];
    ?>
    <div class="ed-special" data-scope="special" data-id="<?=$id?>">
        <div class="c-name"><label class="form-label" for="sn<?=$id?>">Namn</label><input class="form-control" id="sn<?=$id?>" data-k="name" value="<?=functions::e($row['specialName'])?>"></div>
        <div class="c-date"><label class="form-label" for="sd<?=$id?>">Datum</label><input class="form-control" type="date" id="sd<?=$id?>" data-k="specialDate" value="<?=functions::e($row['specialDate'])?>"></div>
        <div class="c-time"><label class="form-label">Öppettid</label>
            <div class="input-group">
                <input class="form-control" type="time" data-k="startTime" value="<?=functions::hm($row['openTime'])?>" aria-label="Öppnar" <?=$closed ? 'disabled' : ''?>>
                <input class="form-control" type="time" data-k="stopTime" value="<?=functions::hm($row['closeTime'])?>" aria-label="Stänger" <?=$closed ? 'disabled' : ''?>>
            </div>
        </div>
        <div class="c-closed"><label class="form-label" for="sc<?=$id?>">Stängt</label><div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="sc<?=$id?>" data-closed <?=$closed ? 'checked' : ''?>></div></div>
        <div class="c-view"><label class="form-label">Visas på webbplatsen</label>
            <div class="input-group">
                <input class="form-control" type="date" data-k="specialViewStart" value="<?=functions::e($row['specialViewStart'])?>" aria-label="Visa från">
                <span class="input-group-text">–</span>
                <input class="form-control" type="date" data-k="specialViewStop" value="<?=functions::e($row['specialViewStop'])?>" aria-label="Visa till">
            </div>
        </div>
        <div class="c-act"><button class="btn-icon btn-icon--danger" type="button" data-delete title="Ta bort" aria-label="Ta bort"><i class="bi bi-trash3"></i></button></div>
    </div>
    <?php
};
?>
<div class="ed-header">
    <div>
        <p class="ed-eyebrow">Öppettider</p>
        <h1>Öppettider</h1>
        <p>Standardveckan gäller alltid, utom de datum som har avvikande öppettider (t.ex. helgdagar).</p>
    </div>
</div>

<div id="hoursEditor">
    <section class="ed-card">
        <div class="ed-card__head"><div><h2>Standardvecka</h2><p>Lämnas stängt om en dag saknar tider.</p></div></div>
        <ul class="ed-rows">
            <li class="ed-row ed-row--head ed-cols-week"><span>Dag</span><span>Öppnar</span><span>Stänger</span><span>Stängt</span></li>
            <?php foreach ($standard as $row) { $closed = $row['openTime'] === null || $row['closeTime'] === null; ?>
            <li class="ed-row ed-cols-week<?=(int)$row['day'] === (int)date('N') ? ' fw-semibold' : ''?>" data-scope="standard" data-id="<?=(int)$row['id']?>">
                <span class="ed-row__label"><?=functions::DAY_NAMES[(int)$row['day']] ?? ('Dag '.(int)$row['day'])?></span>
                <div><span class="ed-mobile-label">Öppnar</span><input class="form-control" type="time" data-k="startTime" value="<?=functions::hm($row['openTime'])?>" aria-label="Öppnar" <?=$closed ? 'disabled' : ''?>></div>
                <div><span class="ed-mobile-label">Stänger</span><input class="form-control" type="time" data-k="stopTime" value="<?=functions::hm($row['closeTime'])?>" aria-label="Stänger" <?=$closed ? 'disabled' : ''?>></div>
                <div class="form-check form-switch m-0"><input class="form-check-input" type="checkbox" data-closed <?=$closed ? 'checked' : ''?> aria-label="Stängt hela dagen"></div>
            </li>
            <?php } ?>
        </ul>
    </section>

    <section class="ed-card">
        <div class="ed-card__head">
            <div><h2>Avvikande öppettider</h2><p>Visas i öppettiderna på webbplatsen under perioden du väljer, och ersätter standardtiden på själva datumet.</p></div>
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createSpecialModal"><i class="bi bi-plus-lg"></i> Ny avvikande dag</button>
        </div>
        <div class="ed-card__body--flush">
            <?php if (count($upcoming) === 0) { ?>
                <div class="ed-empty"><i class="bi bi-calendar-check"></i>Inga kommande avvikande dagar.</div>
            <?php } foreach ($upcoming as $row) { $renderSpecial($row); } ?>
            <?php if (count($past) > 0) { ?>
            <details class="ed-past">
                <summary>Tidigare (<?=count($past)?>)</summary>
                <?php foreach ($past as $row) { $renderSpecial($row); } ?>
            </details>
            <?php } ?>
        </div>
    </section>
</div>

<div class="modal fade" id="createSpecialModal" tabindex="-1" aria-labelledby="createSpecialTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><form class="modal-content" id="createSpecialForm">
        <div class="modal-header"><h2 class="modal-title fs-5" id="createSpecialTitle">Ny avvikande dag</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Stäng"></button></div>
        <div class="modal-body">
            <div class="row g-3">
                <div class="col-12"><label class="form-label" for="nsName">Namn</label><input class="form-control" id="nsName" name="specialName" required placeholder="t.ex. Julafton"></div>
                <div class="col-6"><label class="form-label" for="nsDate">Datum</label><input class="form-control" type="date" id="nsDate" name="specialDate" required min="<?=$today?>"></div>
                <div class="col-6 d-flex align-items-end"><div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" id="nsClosed" name="closed"><label class="form-check-label" for="nsClosed">Stängt hela dagen</label></div></div>
                <div class="col-6"><label class="form-label" for="nsOpen">Öppnar</label><input class="form-control" type="time" id="nsOpen" name="startTime"></div>
                <div class="col-6"><label class="form-label" for="nsClose">Stänger</label><input class="form-control" type="time" id="nsClose" name="stopTime"></div>
                <div class="col-6"><label class="form-label" for="nsFrom">Visa från</label><input class="form-control" type="date" id="nsFrom" name="specialViewStart"></div>
                <div class="col-6"><label class="form-label" for="nsTo">Visa till</label><input class="form-control" type="date" id="nsTo" name="specialViewStop"></div>
                <div class="col-12 form-text mt-1">Visningsperioden fylls i automatiskt (en vecka innan → dagen) när du väljer datum.</div>
            </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Avbryt</button><button type="submit" class="btn btn-primary">Lägg till</button></div>
    </form></div>
</div>
