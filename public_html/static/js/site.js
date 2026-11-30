/* Knifetown Burgers – public site interactions (no dependencies) */
(function () {
    'use strict';

    var doc = document;
    var body = doc.body;
    window.dataLayer = window.dataLayer || [];

    /** Push an analytics event to Google Tag Manager. */
    function track(event, params) {
        var payload = { event: event };
        for (var k in params) { if (Object.prototype.hasOwnProperty.call(params, k)) payload[k] = params[k]; }
        window.dataLayer.push(payload);
    }

    /* ---------- Header: solid background after scrolling ---------- */
    var header = doc.querySelector('[data-header]');
    if (header && header.classList.contains('is-overlay')) {
        var onScroll = function () { header.classList.toggle('is-scrolled', window.scrollY > 40); };
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
    }

    /* ---------- Mobile navigation ---------- */
    var navToggle = doc.querySelector('[data-nav-toggle]');
    var mobileNav = doc.querySelector('[data-mobile-nav]');
    function setNav(open) {
        if (!navToggle || !mobileNav) return;
        navToggle.setAttribute('aria-expanded', String(open));
        navToggle.setAttribute('aria-label', open ? 'Stäng meny' : 'Öppna meny');
        mobileNav.hidden = !open;
        body.classList.toggle('nav-open', open);
        if (header) header.classList.toggle('is-scrolled', !open && window.scrollY > 40);
    }
    if (navToggle) {
        navToggle.addEventListener('click', function () {
            setNav(navToggle.getAttribute('aria-expanded') !== 'true');
        });
    }

    /* ---------- Opening hours popover ---------- */
    var popToggle = doc.querySelector('[data-popover-toggle]');
    var popPanel = doc.querySelector('[data-popover-panel]');
    function setPop(open) {
        if (!popToggle || !popPanel) return;
        popToggle.setAttribute('aria-expanded', String(open));
        popPanel.hidden = !open;
    }
    if (popToggle) {
        popToggle.addEventListener('click', function (e) {
            e.stopPropagation();
            setPop(popPanel.hidden);
        });
        doc.addEventListener('click', function (e) {
            if (!popPanel.hidden && !popPanel.contains(e.target)) setPop(false);
        });
    }

    doc.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { setPop(false); setNav(false); }
    });

    /* ---------- Reveal on scroll ---------- */
    var reveals = doc.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (entries) {
            var i = 0;
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                entry.target.style.setProperty('--d', (i++ * 0.08) + 's');
                entry.target.classList.add('is-visible');
                io.unobserve(entry.target);
            });
        }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
        reveals.forEach(function (el) { io.observe(el); });
    } else {
        reveals.forEach(function (el) { el.classList.add('is-visible'); });
    }

    /* ---------- Menu tabs ---------- */
    var tablist = doc.querySelector('[data-tabs]');
    if (tablist) {
        var tabs = Array.prototype.slice.call(tablist.querySelectorAll('[role="tab"]'));
        var activate = function (tab, focus, fromHash) {
            tabs.forEach(function (t) {
                var selected = t === tab;
                t.setAttribute('aria-selected', String(selected));
                t.tabIndex = selected ? 0 : -1;
                var panel = doc.getElementById(t.getAttribute('aria-controls'));
                if (panel) {
                    if (selected) panel.removeAttribute('data-inactive');
                    else panel.setAttribute('data-inactive', '');
                }
            });
            if (focus) tab.focus();
            if (!fromHash && history.replaceState) history.replaceState(null, '', '#' + tab.getAttribute('aria-controls'));
            track('menu_tab_view', { menu_name: tab.querySelector('span').textContent.trim() });
            updateSpy();
        };
        tabs.forEach(function (tab, index) {
            tab.addEventListener('click', function () { activate(tab, false); });
            tab.addEventListener('keydown', function (e) {
                var next = null;
                if (e.key === 'ArrowRight') next = tabs[(index + 1) % tabs.length];
                if (e.key === 'ArrowLeft') next = tabs[(index - 1 + tabs.length) % tabs.length];
                if (next) { e.preventDefault(); activate(next, true); }
            });
        });
        // Open the tab from the URL hash (e.g. /meny#meny-8)
        var fromHash = location.hash && tabs.filter(function (t) { return '#' + t.getAttribute('aria-controls') === location.hash; })[0];
        if (fromHash) activate(fromHash, false, true);
    }

    /* ---------- Menu category scroll-spy ---------- */
    function updateSpy() {
        var panel = doc.querySelector('.menu-panel:not([data-inactive])');
        if (!panel) return;
        var links = panel.querySelectorAll('.menu-cats a');
        if (!links.length) return;
        var offset = (header ? header.offsetHeight : 0) + 120;
        var current = links[0];
        links.forEach(function (link) {
            var target = doc.querySelector(link.getAttribute('href'));
            if (target && target.getBoundingClientRect().top - offset <= 0) current = link;
        });
        links.forEach(function (link) { link.classList.toggle('is-active', link === current); });
        if (current && current.parentElement.scrollWidth > current.parentElement.clientWidth) {
            var bar = current.parentElement;
            var left = current.offsetLeft - bar.clientWidth / 2 + current.clientWidth / 2;
            bar.scrollTo({ left: left, behavior: 'smooth' });
        }
    }
    if (doc.querySelector('.menu-cats')) {
        var spyTick = false;
        window.addEventListener('scroll', function () {
            if (spyTick) return;
            spyTick = true;
            requestAnimationFrame(function () { updateSpy(); spyTick = false; });
        }, { passive: true });
        updateSpy();
    }

    /* ---------- Analytics: outbound clicks ---------- */
    doc.addEventListener('click', function (e) {
        var a = e.target.closest ? e.target.closest('a[href]') : null;
        if (!a) return;
        var href = a.getAttribute('href') || '';
        var location_ = a.closest('header, footer, section, aside, .mobile-nav');
        var where = location_ ? (location_.className.split(' ')[0] || location_.tagName.toLowerCase()) : 'page';
        if (/qopla\.com/.test(href)) {
            track('order_click', { link_url: href, click_location: where, page_path: location.pathname + location.search });
        } else if (/google\.[a-z.]+\/maps/.test(href)) {
            track('directions_click', { click_location: where });
        } else if (/instagram\.com|facebook\.com/.test(href)) {
            track('social_click', { network: /instagram/.test(href) ? 'instagram' : 'facebook', click_location: where });
        }
    });

    /* ---------- Cookie consent (Consent Mode v2) ---------- */
    var consentBox = doc.querySelector('[data-consent]');

    function removeAnalyticsCookies() {
        var host = location.hostname;
        var domains = ['', host, '.' + host, '.' + host.replace(/^www\./, '')];
        doc.cookie.split(';').forEach(function (c) {
            var name = c.split('=')[0].trim();
            if (!/^_ga(_|$)|^_gid$|^_gat/.test(name)) return;
            domains.forEach(function (d) {
                doc.cookie = name + '=; Max-Age=0; path=/' + (d ? '; domain=' + d : '');
            });
        });
    }

    function saveConsent(analytics) {
        try { localStorage.setItem('ktb_consent', JSON.stringify({ analytics: analytics, t: Date.now() })); } catch (e) {}
        if (typeof window.gtag === 'function') {
            window.gtag('consent', 'update', { analytics_storage: analytics ? 'granted' : 'denied' });
        }
        // Lets GTM fire tags that wait for consent on this same page view
        window.dataLayer.push({ event: 'consent_update', analytics_consent: analytics ? 'granted' : 'denied' });
        if (!analytics) removeAnalyticsCookies();
        doc.documentElement.classList.add('consent-given');
        if (consentBox) consentBox.hidden = true;
    }

    function openConsent() {
        if (!consentBox) return;
        consentBox.hidden = false;
        var first = consentBox.querySelector('button');
        if (first) first.focus();
    }

    if (consentBox) {
        if (!doc.documentElement.classList.contains('consent-given')) consentBox.hidden = false;
        consentBox.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-consent-choice]');
            if (btn) saveConsent(btn.getAttribute('data-consent-choice') === 'accept');
        });
    }
    doc.querySelectorAll('[data-consent-open]').forEach(function (btn) {
        btn.addEventListener('click', openConsent);
    });

    /* ---------- Click-to-load Google map ---------- */
    doc.querySelectorAll('[data-map-load]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var holder = btn.closest('[data-map-src]');
            var iframe = doc.createElement('iframe');
            iframe.title = 'Karta till Knifetown Burgers';
            iframe.src = holder.getAttribute('data-map-src');
            iframe.loading = 'lazy';
            iframe.referrerPolicy = 'no-referrer-when-downgrade';
            iframe.allowFullscreen = true;
            holder.replaceWith(iframe);
            track('map_load', {});
        });
    });

    /* ---------- Contact form ---------- */
    var form = doc.querySelector('[data-contact-form]');
    if (form) {
        var status = form.querySelector('[data-form-status]');
        var submit = form.querySelector('[data-submit]');
        var setStatus = function (text, type) {
            status.textContent = text;
            status.className = 'form__status' + (type ? ' is-' + type : '');
        };

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var email = form.elements.email;
            var message = form.elements.message;
            var ok = true;
            [email, message].forEach(function (field) {
                var valid = field.value.trim() !== '' && field.checkValidity();
                field.classList.toggle('is-invalid', !valid);
                field.setAttribute('aria-invalid', String(!valid));
                if (!valid) ok = false;
            });
            if (!ok) {
                setStatus('Fyll i en giltig e-postadress och ett meddelande.', 'error');
                (email.classList.contains('is-invalid') ? email : message).focus();
                return;
            }

            submit.disabled = true;
            setStatus('Skickar…');

            fetch('/callback.php', { method: 'POST', body: new FormData(form) })
                .then(function (res) { return res.json().catch(function () { return { ok: false }; }).then(function (d) { return res.ok && d.ok; }); })
                .then(function (sent) {
                    if (sent) {
                        form.reset();
                        setStatus('Tack! Ditt meddelande är skickat – vi hör av oss snart.', 'success');
                        track('contact_submit', { form_type: form.elements.type.value === '2' ? 'technical' : 'general' });
                    } else {
                        setStatus('Något gick fel och meddelandet skickades inte. Försök igen eller kontakta oss via Instagram.', 'error');
                    }
                })
                .catch(function () {
                    setStatus('Kunde inte nå servern. Kontrollera din uppkoppling och försök igen.', 'error');
                })
                .finally(function () { submit.disabled = false; });
        });

        form.addEventListener('input', function (e) {
            if (e.target.classList.contains('is-invalid') && e.target.value.trim() !== '') {
                e.target.classList.remove('is-invalid');
                e.target.removeAttribute('aria-invalid');
            }
        });
    }
})();
