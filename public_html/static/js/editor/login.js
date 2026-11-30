(function () {
    var form = document.getElementById('loginForm');
    var error = document.getElementById('loginError');
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var btn = form.querySelector('button[type="submit"]');
        btn.disabled = true;
        error.classList.add('d-none');
        Ed.api('login', { username: form.username.value, password: form.password.value }).then(function (r) {
            if (r.ok) {
                window.location.href = '/?page=edit&editorPage=general';
            } else {
                btn.disabled = false;
                error.classList.remove('d-none');
                form.password.select();
            }
        });
    });
})();
