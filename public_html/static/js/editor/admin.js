(function () {
    var root = document.getElementById('userEditor');
    var k = function (scope, key) { return scope.querySelector('[data-k="' + key + '"]'); };

    Ed.track(root, '[data-scope="user"]', function (dirty) {
        var data = dirty.map(function (s) {
            return {
                username: s.dataset.username,
                password: k(s, 'password').value,
                superAdmin: k(s, 'superAdmin').checked ? 1 : 0,
                enabled: k(s, 'enabled').checked ? 1 : 0
            };
        });
        if (data.some(function (u) { return u.password !== '' && u.password.length < 8; })) {
            Ed.toast('Lösenord måste vara minst 8 tecken.', 'error');
            return false;
        }
        return Ed.api('update_users', { data: data }).then(function (r) {
            if (r.ok) dirty.forEach(function (s) { k(s, 'password').value = ''; });
            return Ed.saved(r.ok);
        });
    });

    root.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-delete]');
        if (!btn) return;
        var scope = btn.closest('[data-scope]');
        Ed.confirm('Kontot "' + scope.dataset.username + '" tas bort permanent.').then(function (yes) {
            if (!yes) return;
            Ed.api('delete_user', { data: [{ username: scope.dataset.username }] }).then(function (r) {
                if (Ed.saved(r.ok, 'Kontot är borttaget.')) scope.remove();
            });
        });
    });

    var form = document.getElementById('addUserForm');
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (!form.reportValidity()) return;
        Ed.api('create_user', { data: [{ username: form.elements.username.value.trim(), password: form.elements.password.value }] }).then(function (r) {
            if (r.ok) window.location.reload();
            else Ed.toast(r.status === 409 ? 'Användarnamnet är upptaget.' : 'Kunde inte skapa kontot.', 'error');
        });
    });
})();
