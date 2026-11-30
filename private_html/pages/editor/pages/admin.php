<?php
$users = $f->getAllUsers();
?>
<div class="ed-header">
    <div>
        <p class="ed-eyebrow">Administration</p>
        <h1>Konton</h1>
        <p>Superadmins kan hantera konton. Ett inaktiverat konto kan inte logga in. Du kan inte ändra behörighet på eller ta bort ditt eget konto.</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal"><i class="bi bi-person-plus"></i> Nytt konto</button>
</div>

<section class="ed-card" id="userEditor">
    <ul class="ed-rows">
        <li class="ed-row ed-row--head ed-cols-user"><span>Användarnamn</span><span>Nytt lösenord</span><span>Superadmin</span><span>Aktiv</span><span></span></li>
        <?php foreach ($users as $user) { $self = $user['username'] === $_SESSION['username']; ?>
        <li class="ed-row ed-cols-user" data-scope="user" data-username="<?=functions::e($user['username'])?>">
            <span class="ed-row__label"><?=functions::e($user['username'])?><?php if ($self) { ?> <span class="badge text-bg-ember ms-1">Du</span><?php } ?></span>
            <div><span class="ed-mobile-label">Nytt lösenord</span><input class="form-control" type="password" data-k="password" placeholder="Oförändrat" autocomplete="new-password" aria-label="Nytt lösenord för <?=functions::e($user['username'])?>"></div>
            <div class="form-check form-switch m-0"><span class="ed-mobile-label">Superadmin</span><input class="form-check-input" type="checkbox" data-k="superAdmin" <?=$user['superAdmin'] ? 'checked' : ''?> <?=$self ? 'disabled' : ''?> aria-label="Superadmin"></div>
            <div class="form-check form-switch m-0"><span class="ed-mobile-label">Aktiv</span><input class="form-check-input" type="checkbox" data-k="enabled" <?=$user['enabled'] ? 'checked' : ''?> <?=$self ? 'disabled' : ''?> aria-label="Aktiv"></div>
            <div class="ed-row__actions">
                <?php if (!$self) { ?>
                <button class="btn-icon btn-icon--danger" type="button" data-delete title="Ta bort" aria-label="Ta bort konto"><i class="bi bi-trash3"></i></button>
                <?php } ?>
            </div>
        </li>
        <?php } ?>
    </ul>
</section>

<div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><form class="modal-content" id="addUserForm">
        <div class="modal-header"><h2 class="modal-title fs-5" id="addUserTitle">Nytt konto</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Stäng"></button></div>
        <div class="modal-body">
            <div class="mb-3"><label class="form-label" for="nuName">Användarnamn</label><input class="form-control" id="nuName" name="username" maxlength="16" required autocomplete="off"><div class="form-text">Max 16 tecken.</div></div>
            <div><label class="form-label" for="nuPass">Lösenord</label><input class="form-control" type="password" id="nuPass" name="password" minlength="8" required autocomplete="new-password"><div class="form-text">Minst 8 tecken.</div></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Avbryt</button><button type="submit" class="btn btn-primary">Skapa konto</button></div>
    </form></div>
</div>
