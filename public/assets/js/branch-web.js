(function (window, document) {
    'use strict';
    var script = document.currentScript;
    if (!script || window.cleanBranchWebStarted) return;
    window.cleanBranchWebStarted = true;
    var language = document.documentElement.lang === 'en' ? 'en' : 'ar';
    var leadEventId = script.getAttribute('data-b2b-lead-event-id');
    var confirmedLead = false;
    if (leadEventId && /^[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}$/i.test(leadEventId)) {
        var storageKey = 'b2b-lead:' + leadEventId;
        confirmedLead = true;
        try {
            confirmedLead = window.sessionStorage.getItem(storageKey) !== '1';
            if (confirmedLead) window.sessionStorage.setItem(storageKey, '1');
        } catch (_) { /* The server flash limits normal navigation to one render. */ }
        if (confirmedLead) {
            window.dataLayer = window.dataLayer || [];
            window.dataLayer.push({
                event: 'web_b2b_lead_submit',
                event_id: leadEventId,
                form_page: 'b2b',
                page_path: '/' + language + '/b2b',
                language: language
            });
        }
    }

    var key = script.getAttribute('data-branch-key');
    if (!key || !/^key_(live|test)_[a-zA-Z0-9]+$/.test(key) || window.cleanBranchWeb) return;

    // Branch's documented asynchronous queue: events are held until the SDK loads.
    (function (b, r, a, n, c, h, methods, i, d, first) {
        if (!b[n] || !b[n]._q) {
            for (; i < methods.length;) c(h, methods[i++]);
            d = r.createElement(a); d.async = true; d.src = 'https://cdn.branch.io/branch-latest.min.js';
            first = r.getElementsByTagName(a)[0]; first.parentNode.insertBefore(d, first); b[n] = h;
        }
    })(window, document, 'script', 'branch', function (b, method) {
        b[method] = function () { b._q.push([method, arguments]); };
    }, { _q: [], _v: 1 }, 'addListener banner closeBanner closeJourney data deepview deepviewCta first init link logout removeListener setBranchViewData setIdentity track trackCommerceEvent logEvent disableTracking getBrowserFingerprintId crossPlatformIds lastAttributedTouchData setAPIResponseCallback qrCode setRequestMetaData setAPIUrl getAPIUrl setDMAParamsForEEA'.split(' '), 0);

    window.branch.init(key, { no_journeys: true });
    var fingerprintField = document.querySelector('form[data-branch-form="b2b"] input[name="branch_fingerprint"]');
    if (fingerprintField && typeof window.branch.getBrowserFingerprintId === 'function') {
        window.branch.getBrowserFingerprintId(function (error, fingerprint) {
            if (!error && typeof fingerprint === 'string' && /^\d{1,32}$/.test(fingerprint)) {
                fingerprintField.value = fingerprint;
            }
        });
    }
    var page = window.location.pathname.split('/').filter(Boolean);
    if (page[0] === 'ar' || page[0] === 'en') page.shift();
    if (page[0] === 'contact-us') page[0] = 'contact';
    var knownPages = ['gifts', 'pricing', 'riyadh', 'services', 'faq', 'why-us', 'b2b', 'contact', 'blogs'];
    var pageType = !page.length ? 'home' : (knownPages.indexOf(page[0]) >= 0 ? page[0] : 'other');
    function track(name, details) {
        try {
            window.branch.logEvent(name, Object.assign({ page_type: pageType, language: language }, details || {}));
        } catch (_) { /* Analytics must never interrupt the website. */ }
    }
    window.cleanBranchWeb = { track: track };

    if (confirmedLead && script.getAttribute('data-b2b-lead-branch-queued') !== '1') {
        track('b2b_lead_submit', { event_id: leadEventId, form_page: 'b2b' });
    }

    document.addEventListener('click', function (event) {
        var anchor = event.target.closest && event.target.closest('a[href]');
        if (!anchor || anchor.hasAttribute('data-app-reviews')) return;
        var raw = anchor.getAttribute('href') || '';
        var url;
        try { url = new URL(raw, window.location.href); } catch (_) { return; }
        var host = url.hostname.toLowerCase();
        if (anchor.hasAttribute('data-app-cta') || host === 'cleanstation.app.link' || host === 'play.google.com' || host === 'apps.apple.com') {
            var destination = host === 'play.google.com' ? 'google_play' : host === 'apps.apple.com' ? 'app_store' : 'app_link';
            var eventId = typeof window.cleanTrackingEventId === 'function'
                ? window.cleanTrackingEventId(anchor)
                : null;
            var clickDetails = {
                destination: destination,
                store: anchor.getAttribute('data-store') || (destination === 'google_play' ? 'android' : destination === 'app_store' ? 'ios' : 'smart'),
                channel: url.searchParams.get('channel') || 'website',
                link_position: anchor.getAttribute('data-placement') || anchor.id || 'unknown'
            };
            if (eventId) clickDetails.event_id = eventId;
            track('website_app_download_click', clickDetails);
        } else if (host === 'wa.me' || host === 'api.whatsapp.com' || url.protocol === 'tel:' || url.protocol === 'mailto:') {
            track('website_contact_click', { method: url.protocol === 'tel:' ? 'phone' : url.protocol === 'mailto:' ? 'email' : 'whatsapp' });
        }
    }, true);

    document.addEventListener('submit', function (event) {
        var formType = event.target && event.target.getAttribute('data-branch-form');
        if (formType === 'contact' || formType === 'b2b') {
            // Submit means intent only; validation/server success is not confirmed here.
            track('website_form_submit_attempt', { form_page: formType });
        }
    }, true);

    // Foreground time on this page only; these thresholds are not session duration.
    var elapsed = 0, last = Date.now(), visible = !document.hidden, milestones = [30, 60, 180];
    function tick() {
        var now = Date.now();
        if (visible) elapsed += Math.max(0, now - last);
        last = now;
        while (milestones.length && elapsed >= milestones[0] * 1000) {
            track('website_page_engagement', { seconds_threshold: milestones.shift() });
        }
    }
    document.addEventListener('visibilitychange', function () {
        tick();
        visible = !document.hidden;
    });
    window.setInterval(tick, 1000);
})(window, document);
