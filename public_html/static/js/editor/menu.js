(function () {
    var root = document.getElementById('menuEditor');
    var nl2br = function (s) { return s.replace(/\r?\n/g, '<br>'); };
    var val = function (scope, key) { var el = scope.querySelector('[data-k="' + key + '"]'); return el.type === 'checkbox' ? (el.checked ? 1 : 0) : el.value.trim(); };
    var menuName = function (title, subtitle) { return subtitle ? title + '<br>' + subtitle : title; };

    /* ---------- Save changed rows ---------- */
    var tracker = Ed.track(root, '[data-scope]', function (dirty) {
        var menus = [], categories = [], items = [];
        dirty.forEach(function (s) {
            var id = s.dataset.id;
            if (s.dataset.scope === 'menu') {
                menus.push({ id: id, name: menuName(val(s, 'title'), val(s, 'subtitle')), loadOrder: val(s, 'loadOrder') || 0, enabled: val(s, 'enabled') });
            } else if (s.dataset.scope === 'category') {
                categories.push({ id: id, name: val(s, 'name') });
            } else if (s.dataset.scope === 'item') {
                items.push({ id: id, name: val(s, 'name'), price: val(s, 'price'), description: nl2br(val(s, 'description')), imageData: s.dataset.image || '' });
            }
        });
        var calls = [];
        if (menus.length) calls.push(['set_menus', { data: menus }]);
        if (categories.length) calls.push(['set_categories', { data: categories }]);
        if (items.length) calls.push(['set_menuItems', { data: items }]);
        return Ed.apiAll(calls).then(function (ok) {
            if (ok) dirty.forEach(function (s) { delete s.dataset.image; });
            return Ed.saved(ok);
        });
    });

    /* ---------- Delete ---------- */
    root.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-delete]');
        if (!btn) return;
        var scope = btn.closest('[data-scope]');
        Ed.confirm(btn.dataset.confirm).then(function (yes) {
            if (!yes) return;
            Ed.api(btn.dataset.delete, { data: scope.dataset.id }).then(function (r) {
                if (Ed.saved(r.ok, 'Borttaget.')) {
                    scope.remove();
                    tracker.reset();
                }
            });
        });
    });

    /* ---------- Item images ---------- */
    function setImagePreview(label, src) {
        var input = label.querySelector('input');
        label.innerHTML = '';
        if (src) {
            label.insertAdjacentHTML('beforeend', '<img src="' + src + '" alt=""><button type="button" class="ed-item__image-remove" data-remove-image title="Ta bort bild" aria-label="Ta bort bild"><i class="bi bi-x-lg"></i></button>');
        } else {
            label.insertAdjacentHTML('beforeend', '<i class="bi bi-image"></i>');
        }
        label.appendChild(input);
    }

    root.addEventListener('change', function (e) {
        if (!e.target.matches('[data-image-input]')) return;
        var scope = e.target.closest('[data-scope]');
        var label = e.target.closest('.ed-item__image');
        Ed.readImage(e.target.files[0]).then(function (dataUrl) {
            scope.dataset.image = Ed.encodeImage(dataUrl);
            setImagePreview(label, dataUrl);
            label.querySelector('input').value = '';
            tracker.markDirty(scope);
        }).catch(function () { Ed.toast('Filen kunde inte läsas som en bild.', 'error'); });
    });

    root.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-remove-image]');
        if (!btn) return;
        e.preventDefault();
        var scope = btn.closest('[data-scope]');
        scope.dataset.image = '-';
        setImagePreview(btn.closest('.ed-item__image'), null);
        tracker.markDirty(scope);
    });

    /* ---------- Search ---------- */
    var search = document.getElementById('itemSearch');
    search.addEventListener('input', function () {
        var q = search.value.trim().toLowerCase();
        var visible = 0;
        document.querySelectorAll('#itemList [data-scope="item"]').forEach(function (item) {
            var match = !q || item.dataset.search.indexOf(q) !== -1 || item.querySelector('[data-k="name"]').value.toLowerCase().indexOf(q) !== -1;
            item.hidden = !match;
            if (match) visible++;
        });
        document.getElementById('itemEmpty').classList.toggle('d-none', visible > 0);
    });

    /* ---------- Create (modals) ---------- */
    document.querySelectorAll('form[data-create]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!form.reportValidity()) return;
            var btn = form.querySelector('[type="submit"]');
            btn.disabled = true;
            var cba = form.dataset.create;
            var build;
            if (cba === 'create_menu') {
                build = Promise.resolve([{ name: menuName(form.elements.title.value.trim(), form.elements.subtitle.value.trim()), loadOrder: form.elements.loadOrder.value || 0, enabled: form.elements.enabled.checked ? 1 : 0 }]);
            } else if (cba === 'create_category') {
                build = Promise.resolve([{ name: form.elements.name.value.trim() }]);
            } else {
                var file = form.elements.image.files[0];
                build = (file ? Ed.readImage(file).then(Ed.encodeImage) : Promise.resolve('')).then(function (image) {
                    return [{ name: form.elements.name.value.trim(), price: form.elements.price.value.trim(), description: nl2br(form.elements.description.value.trim()), imageData: image }];
                });
            }
            build.then(function (data) {
                return Ed.api(cba, { data: data });
            }).then(function (r) {
                if (r.ok) {
                    sessionStorage.setItem('edTab', form.closest('.modal').id === 'createItemModal' ? '#tab-items' : (cba === 'create_category' ? '#tab-categories' : '#tab-menus'));
                    window.location.reload();
                } else {
                    btn.disabled = false;
                    Ed.saved(false);
                }
            }).catch(function () { btn.disabled = false; Ed.toast('Bilden kunde inte läsas.', 'error'); });
        });
    });

    /* ---------- Remember active tab ---------- */
    document.querySelectorAll('[data-bs-toggle="tab"]').forEach(function (tab) {
        tab.addEventListener('shown.bs.tab', function () { try { sessionStorage.setItem('edTab', tab.dataset.bsTarget); } catch (e) {} });
    });
    try {
        var saved = sessionStorage.getItem('edTab');
        var tabBtn = saved && document.querySelector('[data-bs-target="' + saved + '"]');
        if (tabBtn) bootstrap.Tab.getOrCreateInstance(tabBtn).show();
    } catch (e) {}
})();
