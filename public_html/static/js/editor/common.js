/* Knifetown Editor – shared helpers */
window.Ed = (function () {
    'use strict';

    /**
     * POST to editorCallback.php. `params` is an object; a non-string `data` is JSON encoded.
     * Resolves to { ok, status, text } – never rejects on HTTP errors.
     */
    function api(cba, params) {
        var body = new URLSearchParams();
        body.set('cba', cba);
        Object.keys(params || {}).forEach(function (key) {
            var value = params[key];
            body.set(key, typeof value === 'string' ? value : JSON.stringify(value));
        });
        return fetch('editorCallback.php', {
            method: 'POST',
            body: body,
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' }
        }).then(function (res) {
            return res.text().then(function (text) {
                if (res.status === 401) toast('Din session har gått ut – logga in igen.', 'error');
                return { ok: res.status >= 200 && res.status < 300, status: res.status, text: text };
            });
        }).catch(function () {
            return { ok: false, status: 0, text: '' };
        });
    }

    /** Run several api calls in sequence; resolves true if all succeeded. */
    function apiAll(calls) {
        return calls.reduce(function (prev, call) {
            return prev.then(function (allOk) {
                return api(call[0], call[1]).then(function (r) { return allOk && r.ok; });
            });
        }, Promise.resolve(true));
    }

    function escapeHtml(s) {
        return String(s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function toast(message, type) {
        var container = document.getElementById('edToasts');
        if (!container) { alert(message); return; }
        var el = document.createElement('div');
        var icon = type === 'error' ? 'bi-exclamation-octagon-fill' : 'bi-check-circle-fill';
        el.className = 'toast align-items-center is-' + (type || 'success');
        el.setAttribute('role', type === 'error' ? 'alert' : 'status');
        el.innerHTML = '<div class="d-flex"><div class="toast-body d-flex gap-2 align-items-center">' +
            '<i class="bi ' + icon + '"></i><span>' + escapeHtml(message) + '</span></div>' +
            '<button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="Stäng"></button></div>';
        container.appendChild(el);
        var t = new bootstrap.Toast(el, { delay: type === 'error' ? 7000 : 3500 });
        el.addEventListener('hidden.bs.toast', function () { el.remove(); });
        t.show();
    }

    function saved(ok, successMsg) {
        if (ok) toast(successMsg || 'Ändringarna är sparade.');
        else toast('Kunde inte spara. Försök igen eller kontakta webbansvarig.', 'error');
        return ok;
    }

    /** Promise-based confirm dialog. */
    function confirmDialog(message, opts) {
        opts = opts || {};
        return new Promise(function (resolve) {
            var wrap = document.createElement('div');
            wrap.className = 'modal fade';
            wrap.tabIndex = -1;
            wrap.innerHTML =
                '<div class="modal-dialog modal-dialog-centered"><div class="modal-content">' +
                '<div class="modal-header"><h2 class="modal-title fs-5">' + escapeHtml(opts.title || 'Är du säker?') + '</h2>' +
                '<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Stäng"></button></div>' +
                '<div class="modal-body"><p class="mb-0">' + escapeHtml(message) + '</p></div>' +
                '<div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Avbryt</button>' +
                '<button type="button" class="btn ' + (opts.danger === false ? 'btn-primary' : 'btn-danger') + '" data-ok>' + escapeHtml(opts.okLabel || 'Ta bort') + '</button></div>' +
                '</div></div>';
            document.body.appendChild(wrap);
            var modal = new bootstrap.Modal(wrap);
            var result = false;
            wrap.querySelector('[data-ok]').addEventListener('click', function () { result = true; modal.hide(); });
            wrap.addEventListener('hidden.bs.modal', function () { wrap.remove(); resolve(result); });
            modal.show();
        });
    }

    /* ---------- Dirty tracking + save bar ---------- */
    var dirtyCount = 0;

    function fieldValue(el) {
        if (el.type === 'checkbox' || el.type === 'radio') return el.checked ? '1' : '0';
        if (el.type === 'file') return el.files && el.files.length ? 'file:' + el.files[0].name : '';
        return el.value;
    }

    function scopeState(scope) {
        return Array.prototype.map.call(scope.querySelectorAll('input, select, textarea'), fieldValue).join('\u0001') + '\u0002' + (scope.dataset.extra || '');
    }

    /**
     * Tracks changes inside every element matching `scopeSelector` within `root`.
     * Returns { dirty(): Element[], reset(scope?), refresh(scope) }.
     */
    function track(root, scopeSelector, onSave, label) {
        var bar = document.createElement('div');
        bar.className = 'ed-savebar';
        bar.innerHTML = '<span class="ed-savebar__text"></span>' +
            '<button type="button" class="btn btn-sm btn-outline-secondary" data-discard>Ångra</button>' +
            '<button type="button" class="btn btn-sm btn-primary px-3" data-save><i class="bi bi-check2"></i> Spara</button>';
        document.body.appendChild(bar);

        function scopes() { return Array.prototype.slice.call(root.querySelectorAll(scopeSelector)); }
        function snapshot(scope) { scope.dataset.original = scopeState(scope); scope.classList.remove('is-dirty'); }
        function refresh(scope) { scope.classList.toggle('is-dirty', scope.dataset.original !== scopeState(scope)); update(); }
        function dirty() { return scopes().filter(function (s) { return s.classList.contains('is-dirty'); }); }
        function update() {
            var n = dirty().length;
            dirtyCount = n;
            bar.querySelector('.ed-savebar__text').textContent = n === 1 ? '1 osparad ändring' : n + ' osparade ändringar';
            bar.classList.toggle('is-visible', n > 0);
        }

        scopes().forEach(snapshot);
        root.addEventListener('input', function (e) { var s = e.target.closest(scopeSelector); if (s) refresh(s); });
        root.addEventListener('change', function (e) { var s = e.target.closest(scopeSelector); if (s) refresh(s); });

        bar.querySelector('[data-discard]').addEventListener('click', function () { window.location.reload(); });
        bar.querySelector('[data-save]').addEventListener('click', function () {
            var btn = this;
            btn.disabled = true;
            Promise.resolve(onSave(dirty())).then(function (ok) {
                btn.disabled = false;
                if (ok) { dirty().forEach(snapshot); update(); }
            });
        });
        if (label) bar.setAttribute('aria-label', label);

        return {
            dirty: dirty,
            reset: function (scope) { (scope ? [scope] : scopes()).forEach(snapshot); update(); },
            refresh: refresh,
            markDirty: function (scope) { scope.dataset.extra = String(Date.now()); refresh(scope); }
        };
    }

    window.addEventListener('beforeunload', function (e) {
        if (dirtyCount > 0) { e.preventDefault(); e.returnValue = ''; }
    });

    /* ---------- Images ---------- */

    /** Reads an image file, downscales it and returns a data URL. */
    function readImage(file, maxSize) {
        maxSize = maxSize || 900;
        return new Promise(function (resolve, reject) {
            if (!file || !/^image\//.test(file.type)) { reject(new Error('Inte en bild')); return; }
            var reader = new FileReader();
            reader.onerror = reject;
            reader.onload = function () {
                var img = new Image();
                img.onerror = reject;
                img.onload = function () {
                    var scale = Math.min(1, maxSize / Math.max(img.width, img.height));
                    var canvas = document.createElement('canvas');
                    canvas.width = Math.round(img.width * scale);
                    canvas.height = Math.round(img.height * scale);
                    canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
                    resolve(canvas.toDataURL('image/jpeg', 0.85));
                };
                img.src = reader.result;
            };
            reader.readAsDataURL(file);
        });
    }

    /** Storage format used by the DB column menuItems.imageData. */
    function encodeImage(dataUrl) {
        return btoa(encodeURIComponent(dataUrl));
    }

    return {
        api: api, apiAll: apiAll, toast: toast, saved: saved, confirm: confirmDialog,
        track: track, readImage: readImage, encodeImage: encodeImage, escapeHtml: escapeHtml
    };
})();
