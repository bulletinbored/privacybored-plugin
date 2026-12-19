(function () {
    'use strict';

    var configEl = document.getElementById('privacybored-config');
    if (!configEl) {
        return;
    }
    var cfg;
    try {
        cfg = JSON.parse(configEl.textContent || '{}');
    } catch (e) {
        return;
    }

    var banner = document.getElementById('privacybored-banner');
    var loaded = Object.create(null);
    var gtagLibraryLoaded = false;
    var gtagConfigured = Object.create(null);
    var gtmLoaded = false;

    function normalizeConsent(value) {
        return {
            necessary: true,
            preferences: !!(value && value.preferences),
            analytics: !!(value && value.analytics),
            marketing: !!(value && value.marketing)
        };
    }

    var state = cfg.initialConsent ? normalizeConsent(cfg.initialConsent) : normalizeConsent(null);

    function encodeConsent(consent) {
        var payload = {
            v: cfg.fingerprint,
            ts: Date.now(),
            preferences: !!consent.preferences,
            analytics: !!consent.analytics,
            marketing: !!consent.marketing
        };
        var json = JSON.stringify(payload);
        return btoa(unescape(encodeURIComponent(json))).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
    }

    function writeConsent(consent) {
        var maxAge = Math.max(30, parseInt(cfg.consentDurationDays, 10) || 180) * 86400;
        var cookie = cfg.cookieName + '=' + encodeConsent(consent)
            + '; Max-Age=' + maxAge
            + '; Path=' + (cfg.cookiePath || '/')
            + '; SameSite=Lax'
            + (window.location.protocol === 'https:' ? '; Secure' : '');
        document.cookie = cookie;
    }

    function loadScript(src, key) {
        if (!src) {
            return;
        }
        if (key) {
            if (loaded[key]) {
                return;
            }
            loaded[key] = true;
        }
        var script = document.createElement('script');
        script.async = true;
        script.src = src;
        if (cfg.nonce) {
            script.setAttribute('nonce', cfg.nonce);
        }
        document.head.appendChild(script);
    }

    function ensureGoogleBootstrap() {
        if (window.__privacyboredGoogleReady) {
            return;
        }
        window.dataLayer = window.dataLayer || [];
        window.gtag = window.gtag || function () {
            window.dataLayer.push(arguments);
        };
        window.gtag('consent', 'default', {
            ad_storage: 'denied',
            ad_user_data: 'denied',
            ad_personalization: 'denied',
            analytics_storage: 'denied',
            functionality_storage: 'granted',
            security_storage: 'granted'
        });
        window.__privacyboredGoogleReady = true;
    }

    function hasGoogleService() {
        return !!(cfg.services.ga4 || cfg.services.gtm || cfg.services.googleAds);
    }

    function updateGoogleConsent(consent) {
        if (!hasGoogleService()) {
            return;
        }
        ensureGoogleBootstrap();
        window.gtag('consent', 'update', {
            ad_storage: consent.marketing ? 'granted' : 'denied',
            ad_user_data: consent.marketing ? 'granted' : 'denied',
            ad_personalization: consent.marketing ? 'granted' : 'denied',
            analytics_storage: consent.analytics ? 'granted' : 'denied',
            functionality_storage: consent.preferences ? 'granted' : 'granted',
            security_storage: 'granted'
        });
    }

    function loadGtagLibrary(id) {
        if (gtagLibraryLoaded) {
            return;
        }
        gtagLibraryLoaded = true;
        ensureGoogleBootstrap();
        loadScript('https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(id), 'gtag');
        window.gtag('js', new Date());
    }

    function loadGoogleProduct(id) {
        if (!id || gtagConfigured[id]) {
            return;
        }
        ensureGoogleBootstrap();
        loadGtagLibrary(id);
        window.gtag('config', id, { anonymize_ip: true });
        gtagConfigured[id] = true;
    }

    function loadGtm() {
        if (!cfg.services.gtm || gtmLoaded) {
            return;
        }
        gtmLoaded = true;
        ensureGoogleBootstrap();
        window.dataLayer.push({ 'gtm.start': new Date().getTime(), event: 'gtm.js' });
        loadScript('https://www.googletagmanager.com/gtm.js?id=' + encodeURIComponent(cfg.services.gtm), 'gtm');
    }

    function loadAnalytics() {
        if (cfg.services.ga4) {
            loadGoogleProduct(cfg.services.ga4);
        }
        if (cfg.services.clarity) {
            if (!window.clarity) {
                window.clarity = function () {
                    (window.clarity.q = window.clarity.q || []).push(arguments);
                };
            }
            loadScript('https://www.clarity.ms/tag/' + encodeURIComponent(cfg.services.clarity), 'clarity');
        }
        if (cfg.services.hotjar) {
            window.hj = window.hj || function () {
                (window.hj.q = window.hj.q || []).push(arguments);
            };
            window._hjSettings = { hjid: parseInt(cfg.services.hotjar, 10), hjsv: 6 };
            loadScript('https://static.hotjar.com/c/hotjar-' + encodeURIComponent(cfg.services.hotjar) + '.js?sv=6', 'hotjar');
        }
        if (cfg.services.matomoUrl && cfg.services.matomoSiteId) {
            var matomoBase = String(cfg.services.matomoUrl).replace(/\/+$/, '');
            window._paq = window._paq || [];
            if (!window.__privacyboredMatomoInit) {
                window.__privacyboredMatomoInit = true;
                window._paq.push(['setTrackerUrl', matomoBase + '/matomo.php']);
                window._paq.push(['setSiteId', cfg.services.matomoSiteId]);
                window._paq.push(['enableLinkTracking']);
            }
            window._paq.push(['trackPageView']);
            loadScript(matomoBase + '/matomo.js', 'matomo');
        }
        if (cfg.customAnalytics) {
            runCustomScripts(cfg.customAnalytics, 'customAnalytics');
        }
    }

    function loadMarketing() {
        if (cfg.services.googleAds) {
            loadGoogleProduct(cfg.services.googleAds);
        }
        if (cfg.services.metaPixel) {
            if (!window.fbq) {
                var fbq = function () {
                    if (fbq.callMethod) {
                        fbq.callMethod.apply(fbq, arguments);
                    } else {
                        fbq.queue.push(arguments);
                    }
                };
                if (!window._fbq) {
                    window._fbq = fbq;
                }
                fbq.push = fbq;
                fbq.loaded = true;
                fbq.version = '2.0';
                fbq.queue = [];
                window.fbq = fbq;
            }
            window.fbq('init', cfg.services.metaPixel);
            window.fbq('track', 'PageView');
            loadScript('https://connect.facebook.net/en_US/fbevents.js', 'metaPixel');
        }
        if (cfg.services.linkedin) {
            if (!window.lintrk) {
                window.lintrk = function (a, b) {
                    window.lintrk.q.push([a, b]);
                };
                window.lintrk.q = [];
            }
            window._linkedin_partner_id = cfg.services.linkedin;
            window._linkedin_data_partner_ids = window._linkedin_data_partner_ids || [];
            window._linkedin_data_partner_ids.push(cfg.services.linkedin);
            loadScript('https://snap.licdn.com/li.lms-analytics/insight.min.js', 'linkedin');
        }
        if (cfg.services.tiktok) {
            loadTikTok(cfg.services.tiktok);
        }
        if (cfg.services.pinterest) {
            if (!window.pintrk) {
                var pintrk = function () {
                    pintrk.queue.push(Array.prototype.slice.call(arguments));
                };
                pintrk.queue = [];
                pintrk.version = '3.0';
                window.pintrk = pintrk;
            }
            window.pintrk('load', cfg.services.pinterest);
            window.pintrk('page');
            loadScript('https://s.pinimg.com/ct/core.js', 'pinterest');
        }
        if (cfg.customMarketing) {
            runCustomScripts(cfg.customMarketing, 'customMarketing');
        }
    }

    function loadTikTok(id) {
        if (window.ttq && window.ttq.__privacyboredLoaded) {
            window.ttq.load(id);
            window.ttq.page();
            return;
        }
        var ttq = window.ttq = window.ttq || [];
        ttq.__privacyboredLoaded = true;
        var methods = ['page', 'track', 'identify', 'instances', 'debug', 'on', 'off', 'once', 'ready', 'alias', 'group', 'enableCookie', 'disableCookie'];
        ttq.methods = methods;
        for (var i = 0; i < methods.length; i++) {
            ttq[methods[i]] = ttq[methods[i]] || function () {};
        }
        ttq.load = function (pixelId) {
            var src = 'https://analytics.tiktok.com/i18n/pixel/events.js?sdkid=' + encodeURIComponent(pixelId) + '&lib=ttq';
            ttq._t = ttq._t || {};
            ttq._t[pixelId] = +new Date();
            loadScript(src, 'tiktok');
        };
        ttq.load(id);
        ttq.page();
    }

    function runCustomScripts(html, key) {
        if (!html || loaded[key]) {
            return;
        }
        loaded[key] = true;
        var template = document.createElement('template');
        template.innerHTML = html;
        var scripts = Array.prototype.slice.call(template.content.querySelectorAll('script'));
        scripts.forEach(function (original) {
            original.parentNode.removeChild(original);
        });
        if (template.content.childNodes.length > 0) {
            document.body.appendChild(template.content);
        }
        scripts.forEach(function (original) {
            var script = document.createElement('script');
            for (var i = 0; i < original.attributes.length; i++) {
                var attr = original.attributes[i];
                if (attr.name.toLowerCase() === 'nonce') {
                    continue;
                }
                script.setAttribute(attr.name, attr.value);
            }
            if (cfg.nonce) {
                script.setAttribute('nonce', cfg.nonce);
            }
            if (original.src) {
                script.src = original.src;
                script.async = original.async;
            } else {
                script.text = original.textContent || '';
            }
            document.body.appendChild(script);
        });
    }

    function applyConsent(consent) {
        updateGoogleConsent(consent);
        if (consent.analytics || consent.marketing) {
            loadGtm();
        }
        if (consent.analytics) {
            loadAnalytics();
        }
        if (consent.marketing) {
            loadMarketing();
        }
    }

    var trackingPrefixes = ['_ga', '_gid', '_gat', '_gcl', '_fbp', '_fbc', '_clck', '_clsk', '_hj', '_pk_', 'li_fat_id', '_ttp', 'ttclid', '_pin_', '_pinterest'];

    function expireCookie(name, path, domain) {
        var cookie = name + '=; Max-Age=0; Expires=Thu, 01 Jan 1970 00:00:00 GMT; Path=' + (path || '/') + '; SameSite=Lax';
        if (domain) {
            cookie += '; Domain=' + domain;
        }
        document.cookie = cookie;
    }

    function clearTrackingCookies() {
        var names = document.cookie ? document.cookie.split(';') : [];
        var host = window.location.hostname;
        var hostParts = host.split('.');
        names.forEach(function (part) {
            var name = part.split('=')[0].trim();
            if (!name) {
                return;
            }
            var isTracking = trackingPrefixes.some(function (prefix) {
                return name === prefix || name.indexOf(prefix) === 0;
            });
            if (!isTracking) {
                return;
            }
            expireCookie(name, '/');
            if (cfg.cookiePath && cfg.cookiePath !== '/') {
                expireCookie(name, cfg.cookiePath);
            }
            expireCookie(name, '/', host);
            expireCookie(name, '/', '.' + host);
            for (var i = 1; i < hostParts.length - 1; i++) {
                expireCookie(name, '/', '.' + hostParts.slice(i).join('.'));
            }
        });
    }

    function setView(viewName) {
        if (!banner) {
            return;
        }
        var views = banner.querySelectorAll('[data-privacybored-view]');
        for (var i = 0; i < views.length; i++) {
            views[i].hidden = views[i].getAttribute('data-privacybored-view') !== viewName;
        }
    }

    function syncPreferences() {
        if (!banner) {
            return;
        }
        var boxes = banner.querySelectorAll('[data-privacybored-category]');
        for (var i = 0; i < boxes.length; i++) {
            var category = boxes[i].getAttribute('data-privacybored-category');
            boxes[i].checked = !!state[category];
        }
    }

    function showBanner(preferences) {
        if (!banner) {
            return;
        }
        syncPreferences();
        setView(preferences ? 'preferences' : 'main');
        banner.hidden = false;
        var focusable = banner.querySelector(preferences ? 'input[data-privacybored-category]:not([disabled])' : '[data-privacybored-action]');
        if (focusable && typeof focusable.focus === 'function') {
            try {
                focusable.focus({ preventScroll: true });
            } catch (e) {
                focusable.focus();
            }
        }
    }

    function hideBanner() {
        if (!banner) {
            return;
        }
        banner.hidden = true;
        setView('main');
    }

    function choose(consent) {
        var next = normalizeConsent(consent);
        var revoked = (state.preferences && !next.preferences)
            || (state.analytics && !next.analytics)
            || (state.marketing && !next.marketing);
        state = next;
        writeConsent(state);
        hideBanner();
        if (revoked) {
            clearTrackingCookies();
            window.location.reload();
            return;
        }
        applyConsent(state);
    }

    function readPreferencesForm(form) {
        var consent = { necessary: true, preferences: false, analytics: false, marketing: false };
        var boxes = form.querySelectorAll('[data-privacybored-category]');
        for (var i = 0; i < boxes.length; i++) {
            var category = boxes[i].getAttribute('data-privacybored-category');
            if (category === 'preferences' || category === 'analytics' || category === 'marketing') {
                consent[category] = !!boxes[i].checked;
            }
        }
        return consent;
    }

    function injectFooterLinks() {
        if (!cfg.showFooterLinks) {
            return;
        }
        if (document.querySelector('.privacybored-footer-links')) {
            return;
        }
        var footer = document.querySelector('.site-footer .footer-bottom') || document.querySelector('.site-footer');
        if (!footer) {
            return;
        }
        var wrap = document.createElement('div');
        wrap.className = 'privacybored-footer-links';
        var privacy = document.createElement('a');
        privacy.href = cfg.privacyUrl;
        privacy.textContent = cfg.labels.privacyLink;
        var cookies = document.createElement('a');
        cookies.href = cfg.cookiesUrl;
        cookies.textContent = cfg.labels.cookiesLink;
        wrap.appendChild(privacy);
        wrap.appendChild(document.createTextNode(' · '));
        wrap.appendChild(cookies);
        if (cfg.enableBanner && banner) {
            wrap.appendChild(document.createTextNode(' · '));
            var button = document.createElement('button');
            button.type = 'button';
            button.className = 'privacybored-link-btn';
            button.textContent = cfg.labels.cookiePreferences;
            button.setAttribute('data-privacybored-open-preferences', '');
            wrap.appendChild(button);
        }
        footer.appendChild(wrap);
    }

    function bindEvents() {
        if (banner) {
            banner.addEventListener('click', function (event) {
                var target = event.target && event.target.closest ? event.target.closest('[data-privacybored-action]') : null;
                if (!target) {
                    return;
                }
                var action = target.getAttribute('data-privacybored-action');
                if (action === 'accept-all') {
                    choose({ necessary: true, preferences: true, analytics: true, marketing: true });
                } else if (action === 'reject-all') {
                    choose({ necessary: true, preferences: false, analytics: false, marketing: false });
                } else if (action === 'customize') {
                    syncPreferences();
                    setView('preferences');
                    target.setAttribute('aria-expanded', 'true');
                    var firstBox = banner.querySelector('input[data-privacybored-category]:not([disabled])');
                    if (firstBox) {
                        firstBox.focus();
                    }
                } else if (action === 'back') {
                    setView('main');
                    var customize = banner.querySelector('[data-privacybored-action="customize"]');
                    if (customize) {
                        customize.setAttribute('aria-expanded', 'false');
                        customize.focus();
                    }
                }
            });
            var form = banner.querySelector('form.privacybored-prefs');
            if (form) {
                form.addEventListener('submit', function (event) {
                    event.preventDefault();
                    choose(readPreferencesForm(form));
                });
            }
        }

        document.addEventListener('click', function (event) {
            var target = event.target && event.target.closest ? event.target.closest('[data-privacybored-open-preferences]') : null;
            if (!target) {
                return;
            }
            event.preventDefault();
            if (banner && cfg.enableBanner) {
                showBanner(true);
            }
        });
    }

    function init() {
        bindEvents();
        injectFooterLinks();
        if (cfg.initialConsent) {
            hideBanner();
            applyConsent(state);
        } else if (cfg.enableBanner && banner) {
            showBanner(false);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
