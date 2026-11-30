(function () {
    var root = document.getElementById('contentFields');

    Ed.track(root, '[data-field]', function (dirty) {
        var calls = dirty.map(function (field) {
            var input = field.querySelector('input, textarea');
            return ['set_content', { itemName: field.dataset.key, pageContent: input.value }];
        });
        return Ed.apiAll(calls).then(function (ok) { return Ed.saved(ok); });
    });

    // Live preview of HTML content
    root.querySelectorAll('[data-preview-toggle]').forEach(function (btn) {
        var textarea = document.getElementById(btn.dataset.previewToggle);
        var preview = document.getElementById(btn.dataset.previewToggle + '-preview');
        var render = function () { preview.innerHTML = textarea.value; };
        btn.addEventListener('click', function () {
            var show = preview.classList.toggle('d-none') === false;
            btn.innerHTML = show ? '<i class="bi bi-eye-slash"></i> Dölj förhandsgranskning' : '<i class="bi bi-eye"></i> Förhandsgranska';
            if (show) render();
        });
        textarea.addEventListener('input', function () { if (!preview.classList.contains('d-none')) render(); });
    });
})();
