(function () {
    var root = document.getElementById('hoursEditor');
    var v = function (scope, k) { var el = scope.querySelector('[data-k="' + k + '"]'); return el ? el.value : ''; };
    var isClosed = function (scope) { return scope.querySelector('[data-closed]').checked; };

    // "Stängt" switch disables the time inputs
    root.addEventListener('change', function (e) {
        if (!e.target.matches('[data-closed]')) return;
        var scope = e.target.closest('[data-scope]');
        scope.querySelectorAll('input[type="time"]').forEach(function (t) {
            t.disabled = e.target.checked;
            if (!e.target.checked && !t.value) t.value = t.dataset.k === 'startTime' ? '10:00' : '20:00';
        });
    });

    Ed.track(root, '[data-scope]', function (dirty) {
        var standard = [], special = [];
        var invalid = false;
        dirty.forEach(function (s) {
            var closed = isClosed(s);
            var start = closed ? '' : v(s, 'startTime');
            var stop = closed ? '' : v(s, 'stopTime');
            if (!closed && (!start || !stop)) invalid = true;
            if (s.dataset.scope === 'standard') {
                standard.push({ id: s.dataset.id, startTime: start, stopTime: stop });
            } else {
                special.push({
                    id: s.dataset.id, name: v(s, 'name'), startTime: start, stopTime: stop,
                    specialDate: v(s, 'specialDate'), specialViewStart: v(s, 'specialViewStart'), specialViewStop: v(s, 'specialViewStop')
                });
            }
        });
        if (invalid) {
            Ed.toast('Fyll i både öppnings- och stängningstid, eller markera dagen som stängd.', 'error');
            return false;
        }
        var calls = [];
        if (standard.length) calls.push(['set_openingHours_standard', { data: standard }]);
        if (special.length) calls.push(['set_openingHours_special', { data: special }]);
        return Ed.apiAll(calls).then(function (ok) { return Ed.saved(ok, 'Öppettiderna är sparade.'); });
    });

    // Delete special day
    root.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-delete]');
        if (!btn) return;
        var scope = btn.closest('[data-scope]');
        Ed.confirm('Den avvikande dagen "' + v(scope, 'name') + '" tas bort.').then(function (yes) {
            if (!yes) return;
            Ed.api('remove_openingHours_special', { data: scope.dataset.id }).then(function (r) {
                if (Ed.saved(r.ok, 'Borttaget.')) scope.remove();
            });
        });
    });

    // Create
    var form = document.getElementById('createSpecialForm');
    var el = form.elements;
    var iso = function (d) { return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); };
    el.specialDate.addEventListener('change', function () {
        if (!el.specialDate.value) return;
        var d = new Date(el.specialDate.value + 'T12:00:00');
        var from = new Date(d); from.setDate(from.getDate() - 7);
        el.specialViewStart.value = iso(from < new Date() ? new Date() : from);
        el.specialViewStop.value = el.specialDate.value;
    });
    el.closed.addEventListener('change', function () {
        el.startTime.disabled = el.stopTime.disabled = el.closed.checked;
    });
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (!form.reportValidity()) return;
        var closed = el.closed.checked;
        if (!closed && (!el.startTime.value || !el.stopTime.value)) {
            Ed.toast('Fyll i tider eller markera dagen som stängd.', 'error');
            return;
        }
        Ed.api('create_openingHours_special', { data: [{
            name: el.specialName.value.trim(),
            startTime: closed ? '' : el.startTime.value,
            stopTime: closed ? '' : el.stopTime.value,
            specialDate: el.specialDate.value,
            specialViewStart: el.specialViewStart.value,
            specialViewStop: el.specialViewStop.value
        }] }).then(function (r) {
            if (r.ok) window.location.reload(); else Ed.saved(false);
        });
    });
})();
