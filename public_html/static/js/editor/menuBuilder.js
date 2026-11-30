(function () {
    var builder = document.getElementById('builder');
    var menuId = window.ED_MENU_ID;

    function categories() { return Array.prototype.slice.call(builder.querySelectorAll('[data-scope="category"]')); }

    // Order state is encoded in data-extra so the dirty tracker notices drag & drop.
    function syncOrder() {
        categories().forEach(function (cat, i) {
            var ids = Array.prototype.map.call(cat.querySelectorAll('[data-item-id]'), function (li) { return li.dataset.itemId; });
            cat.dataset.extra = i + ':' + ids.join(',');
            tracker.refresh(cat);
        });
    }

    categories().forEach(function (cat, i) {
        cat.dataset.extra = i + ':' + Array.prototype.map.call(cat.querySelectorAll('[data-item-id]'), function (li) { return li.dataset.itemId; }).join(',');
    });

    var tracker = Ed.track(builder, '[data-scope="category"]', function () {
        // Save every category (order + visibility) – cheap and keeps loadOrder consistent.
        var calls = categories().map(function (cat, i) {
            var data = [{ id: cat.dataset.id, loadOrder: i }];
            cat.querySelectorAll('[data-item-id]').forEach(function (li, j) {
                data.push({ id: li.dataset.itemId, loadOrder: j, enabled: li.querySelector('[data-enabled]').checked ? 1 : 0 });
            });
            return ['set_categoryRelationRecord', { data: data }];
        });
        return Ed.apiAll(calls).then(function (ok) { return Ed.saved(ok, 'Menyn är sparad.'); });
    });

    if (window.Sortable) {
        new Sortable(builder, { handle: '.ed-handle--cat', draggable: '.ed-cat', animation: 180, onEnd: syncOrder });
        builder.querySelectorAll('[data-items]').forEach(function (list) {
            new Sortable(list, { handle: '.ed-handle', animation: 150, onEnd: syncOrder });
        });
    }

    builder.addEventListener('change', function (e) {
        if (e.target.matches('[data-enabled]')) e.target.closest('.ed-cat__item').classList.toggle('is-hidden', !e.target.checked);
    });

    // Remove category/item from this menu
    builder.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-remove]');
        if (!btn) return;
        Ed.confirm(btn.dataset.confirm).then(function (yes) {
            if (!yes) return;
            Ed.api(btn.dataset.remove, { data: btn.dataset.id }).then(function (r) {
                if (Ed.saved(r.ok, 'Borttaget från menyn.')) {
                    var el = btn.closest('.ed-cat__item') || btn.closest('.ed-cat');
                    el.remove();
                    categories().forEach(function (c) { tracker.reset(c); });
                    syncOrder();
                }
            });
        });
    });

    // Add category
    document.getElementById('addCategoryForm').addEventListener('submit', function (e) {
        e.preventDefault();
        var categoryId = document.getElementById('addCategorySelect').value;
        if (!categoryId) return;
        Ed.api('add_categoryRelationRecord', { data: [{ menuId: menuId, categoryId: categoryId }] }).then(function (r) {
            if (r.ok) window.location.reload(); else Ed.saved(false);
        });
    });

    // Add item
    var targetRelation = null;
    builder.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-add-item]');
        if (btn) targetRelation = btn.dataset.addItem;
    });
    var filter = document.getElementById('addItemFilter');
    var select = document.getElementById('addItemSelect');
    filter.addEventListener('input', function () {
        var q = filter.value.trim().toLowerCase();
        Array.prototype.forEach.call(select.options, function (o) { o.hidden = q && o.textContent.toLowerCase().indexOf(q) === -1; });
    });
    document.getElementById('addItemModal').addEventListener('shown.bs.modal', function () { filter.value = ''; filter.dispatchEvent(new Event('input')); filter.focus(); });
    select.addEventListener('dblclick', function () { document.getElementById('addItemForm').requestSubmit(); });
    document.getElementById('addItemForm').addEventListener('submit', function (e) {
        e.preventDefault();
        if (!select.value || !targetRelation) return;
        Ed.api('add_categoryItemRelationRecord', { data: [{ menuCategoryItemRelations: targetRelation, itemId: select.value }] }).then(function (r) {
            if (r.ok) window.location.reload(); else Ed.saved(false);
        });
    });
})();
