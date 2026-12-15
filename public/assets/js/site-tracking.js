(function (window, document) {
    'use strict';

    var allowedCampaignParameters = [
        'utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term',
        'gclid', 'gbraid', 'wbraid', 'ttclid'
    ];

    function eventId(anchor) {
        if (anchor && anchor.__cleanTrackingEventId) return anchor.__cleanTrackingEventId;

        var id;
        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
            id = window.crypto.randomUUID();
        } else {
            id = 'web-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2);
        }
        if (anchor) anchor.__cleanTrackingEventId = id;
        return id;
    }
    window.cleanTrackingEventId = eventId;

    var consentStorageKey = 'cleanStationCampaignParams';
    var consentAllowsCampaignStorage = false;

    function campaignParameters() {
        var params = new URLSearchParams(window.location.search);
        if (consentAllowsCampaignStorage) {
            try {
                var saved = JSON.parse(window.sessionStorage.getItem(consentStorageKey) || '{}');
                allowedCampaignParameters.forEach(function (key) {
                    if (!params.has(key) && typeof saved[key] === 'string') params.set(key, saved[key]);
                });
            } catch (_) { /* Storage may be disabled by the browser. */ }
        }
        return params;
    }

    function applyCampaignConsent(consent) {
        consentAllowsCampaignStorage = !!consent && (consent.ad_storage === true || consent.ad_storage === 'granted');
        if (!consentAllowsCampaignStorage) {
            try { window.sessionStorage.removeItem(consentStorageKey); } catch (_) { /* Ignore blocked storage. */ }
            document.querySelectorAll('a[data-clean-original-href]').forEach(function (anchor) {
                anchor.setAttribute('href', anchor.getAttribute('data-clean-original-href'));
                anchor.removeAttribute('data-clean-original-href');
            });
            return;
        }

        var current = new URLSearchParams(window.location.search);
        var saved = {};
        allowedCampaignParameters.forEach(function (key) {
            if (current.has(key)) saved[key] = current.get(key);
        });
        try {
            if (Object.keys(saved).length) window.sessionStorage.setItem(consentStorageKey, JSON.stringify(saved));
        } catch (_) { /* Storage may be disabled by the browser. */ }
        decorateLinks();
    }

    document.addEventListener('cleanstation:consent-updated', function (event) {
        applyCampaignConsent(event.detail);
    });

    function appStore(anchor) {
        var declared = anchor.getAttribute('data-store');
        if (declared === 'android' || declared === 'ios') return declared;

        var href = (anchor.getAttribute('href') || '').toLowerCase();
        if (href.indexOf('play.google.com') !== -1) return 'android';
        if (href.indexOf('apps.apple.com') !== -1) return 'ios';
        return 'smart';
    }

    function campaignChannel(anchor) {
        try {
            return new URL(anchor.href, window.location.href).searchParams.get('channel') || 'website';
        } catch (_) {
            return 'website';
        }
    }

    function decorateBranchLink(anchor) {
        // A CMP must set this explicit signal after the visitor grants ad storage.
        if (!consentAllowsCampaignStorage) return;

        try {
            var target = new URL(anchor.href, window.location.href);
            if (target.hostname.toLowerCase() !== 'cleanstation.app.link') return;
            if (!target.searchParams.has('feature')) target.searchParams.set('feature', 'app_download');
            var landing = campaignParameters();

            allowedCampaignParameters.forEach(function (key) {
                if (landing.has(key) && !target.searchParams.has(key)) {
                    target.searchParams.set(key, landing.get(key));
                }
            });
            if (landing.has('utm_campaign') && !target.searchParams.has('campaign')) {
                target.searchParams.set('campaign', landing.get('utm_campaign'));
            }

            if (target.toString() !== anchor.href) {
                if (!anchor.hasAttribute('data-clean-original-href')) {
                    anchor.setAttribute('data-clean-original-href', anchor.getAttribute('href'));
                }
                anchor.href = target.toString();
            }
        } catch (_) {
            // Preserve the original destination if URL handling fails.
        }
    }

    function decorateLinks() {
        if (!consentAllowsCampaignStorage) return;

        document.querySelectorAll('a[href]').forEach(function (anchor) {
            try {
                var target = new URL(anchor.href, window.location.href);
                if (target.hostname.toLowerCase() !== window.location.hostname.toLowerCase()
                    && target.hostname.toLowerCase() !== 'cleanstation.app.link') return;
                var landing = campaignParameters();
                var changed = false;
                allowedCampaignParameters.forEach(function (key) {
                    if (landing.has(key) && !target.searchParams.has(key)) {
                        target.searchParams.set(key, landing.get(key));
                        changed = true;
                    }
                });
                if (changed) {
                    if (!anchor.hasAttribute('data-clean-original-href')) {
                        anchor.setAttribute('data-clean-original-href', anchor.getAttribute('href'));
                    }
                    anchor.href = target.toString();
                }
            } catch (_) { /* Ignore non-URL links. */ }
        });
    }

    window.cleanTrack = window.cleanTrack || {};
    window.cleanTrack.appDownload = function (anchor, position) {
        window.dataLayer = window.dataLayer || [];
        var store = appStore(anchor);
        var linkPosition = position || anchor.getAttribute('data-placement') || anchor.id || 'unknown';
        window.dataLayer.push({
            event: 'app_download_click',
            event_id: eventId(anchor),
            store: store,
            platform: store,
            channel: campaignChannel(anchor),
            link_position: linkPosition,
            button_location: linkPosition
        });
        decorateBranchLink(anchor);
        window.setTimeout(function () { delete anchor.__cleanTrackingEventId; }, 0);
    };

    applyCampaignConsent(window.cleanStationConsent);

    document.addEventListener('click', function (event) {
        var target = event.target;
        var anchor = target && target.closest ? target.closest('a[data-app-cta]') : null;
        if (!anchor) return;

        window.cleanTrack.appDownload(anchor);
    });
})(window, document);
