(function (window, document) {
    'use strict';
    var script = document.currentScript;
    var key = script && script.getAttribute('data-branch-key');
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
    var language = document.documentElement.lang === 'en' ? 'en' : 'ar';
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

    var leadEventId = script.getAttribute('data-b2b-lead-event-id');
    if (leadEventId && /^[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}$/i.test(leadEventId)) {
        var storageKey = 'b2b-lead:' + leadEventId;
        var alreadySeen = false;
        try {
            alreadySeen = window.sessionStorage.getItem(storageKey) === '1';
            if (!alreadySeen) window.sessionStorage.setItem(storageKey, '1');
        } catch (_) { /* The server flash still restricts normal navigation to one render. */ }
        if (!alreadySeen) track('b2b_lead_submit', { event_id: leadEventId, form_page: 'b2b' });
    }

    document.addEventListener('click', function (event) {
        var anchor = event.target.closest && event.target.closest('a[href]');
        if (!anchor) return;
        var raw = anchor.getAttribute('href') || '';
        var url;
        try { url = new URL(raw, window.location.href); } catch (_) { return; }
        var host = url.hostname.toLowerCase();
        if (anchor.hasAttribute('data-app-cta') || host === 'cleanstation.app.link' || host === 'play.google.com' || host === 'apps.apple.com') {
            var destination = host === 'play.google.com' ? 'google_play' : host === 'apps.apple.com' ? 'app_store' : 'app_link';
            track('website_app_download_click', { destination: destination });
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
    var elapsed = 0, last = Date.now(), milestones = [30, 60, 180];
    function tick() {
        var now = Date.now();
        if (!document.hidden) elapsed += Math.max(0, now - last);
        last = now;
        while (milestones.length && elapsed >= milestones[0] * 1000) {
            track('website_page_engagement', { seconds_threshold: milestones.shift() });
        }
    }
    document.addEventListener('visibilitychange', function () { last = Date.now(); });
    window.setInterval(tick, 1000);
})(window, document);
