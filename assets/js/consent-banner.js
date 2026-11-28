(function () {
  'use strict';

  var COOKIE_NAMES = ['xophz_consent', 'youmeos_consent'];
  var MAX_AGE_SECONDS = 15552000; // 180 days

  function isGpcEnabled() {
    return typeof navigator !== 'undefined' && navigator.globalPrivacyControl === true;
  }

  function readStoredConsent() {
    var pairs = document.cookie ? document.cookie.split('; ') : [];
    for (var i = 0; i < COOKIE_NAMES.length; i++) {
      var prefix = COOKIE_NAMES[i] + '=';
      for (var j = 0; j < pairs.length; j++) {
        if (pairs[j].indexOf(prefix) === 0) {
          try {
            var parsed = JSON.parse(decodeURIComponent(pairs[j].slice(prefix.length)));
            if (parsed && typeof parsed === 'object') {
              var decided = Object.prototype.hasOwnProperty.call(parsed, 'decided') ? Boolean(parsed.decided) : true;
              return {
                necessary: true,
                analytics: !isGpcEnabled() && decided && parsed.analytics === true,
                marketing: !isGpcEnabled() && decided && parsed.marketing === true,
                personalization: !isGpcEnabled() && decided && parsed.personalization === true,
                decided: decided
              };
            }
          } catch (e) {
            return null;
          }
        }
      }
    }
    return null;
  }

  function writeConsentCookies(prefs) {
    var payload = encodeURIComponent(JSON.stringify(prefs));
    var secureAttr = window.location && window.location.protocol === 'https:' ? '; Secure' : '';
    var attrs = '; Path=/; Max-Age=' + MAX_AGE_SECONDS + '; SameSite=Lax' + secureAttr;

    for (var i = 0; i < COOKIE_NAMES.length; i++) {
      document.cookie = COOKIE_NAMES[i] + '=' + payload + attrs;
    }
  }

  function updateConsentMode(prefs) {
    window.dataLayer = window.dataLayer || [];
    window.gtag = window.gtag || function () { window.dataLayer.push(arguments); };
    var analyticsState = prefs.analytics ? 'granted' : 'denied';
    var marketingState = prefs.marketing ? 'granted' : 'denied';

    window.gtag('consent', 'update', {
      ad_storage: marketingState,
      ad_user_data: marketingState,
      ad_personalization: marketingState,
      analytics_storage: analyticsState
    });

    if (prefs.analytics && typeof window.__xophzLoadAnalytics === 'function') {
      window.__xophzLoadAnalytics('G-YHY2WZFMDM');
    }

    window.dispatchEvent(new CustomEvent('xophz:consent-updated', { detail: prefs }));
  }

  function applyAndPersist(analytics, marketing) {
    var gpc = isGpcEnabled();
    var prefs = {
      necessary: true,
      analytics: !gpc && Boolean(analytics),
      marketing: !gpc && Boolean(marketing),
      personalization: !gpc && Boolean(analytics),
      decided: true
    };
    writeConsentCookies(prefs);
    updateConsentMode(prefs);
    return prefs;
  }

  function initBanner() {
    var banner = document.getElementById('mh-consent-banner');
    if (!banner) {
      return;
    }

    var gpcNotice = document.getElementById('mh-consent-gpc');
    var prefsBox = document.getElementById('mh-consent-prefs');
    var analyticsInput = document.getElementById('mh-consent-analytics');
    var marketingInput = document.getElementById('mh-consent-marketing');
    var essentialBtn = document.getElementById('mh-consent-essential');
    var customizeBtn = document.getElementById('mh-consent-customize');
    var saveBtn = document.getElementById('mh-consent-save');
    var acceptBtn = document.getElementById('mh-consent-accept');

    var stored = readStoredConsent();
    if (isGpcEnabled()) {
      if (gpcNotice) {
        gpcNotice.classList.remove('is-hidden');
      }
      applyAndPersist(false, false);
      banner.classList.add('is-hidden');
      return;
    }

    if (stored && stored.decided) {
      if (analyticsInput) {
        analyticsInput.checked = stored.analytics;
      }
      if (marketingInput) {
        marketingInput.checked = stored.marketing;
      }
      updateConsentMode(stored);
      banner.classList.add('is-hidden');
    } else {
      banner.classList.remove('is-hidden');
    }

    if (essentialBtn) {
      essentialBtn.addEventListener('click', function () {
        applyAndPersist(false, false);
        banner.classList.add('is-hidden');
      });
    }

    if (acceptBtn) {
      acceptBtn.addEventListener('click', function () {
        applyAndPersist(true, true);
        banner.classList.add('is-hidden');
      });
    }

    if (customizeBtn && prefsBox) {
      customizeBtn.addEventListener('click', function () {
        var isOpening = prefsBox.classList.contains('is-hidden');
        prefsBox.classList.toggle('is-hidden', !isOpening);
        customizeBtn.setAttribute('aria-expanded', isOpening ? 'true' : 'false');
        if (saveBtn) {
          saveBtn.classList.toggle('is-hidden', !isOpening);
        }
      });
    }

    if (saveBtn) {
      saveBtn.addEventListener('click', function () {
        var allowAnalytics = analyticsInput ? analyticsInput.checked : false;
        var allowMarketing = marketingInput ? marketingInput.checked : false;
        applyAndPersist(allowAnalytics, allowMarketing);
        banner.classList.add('is-hidden');
      });
    }

    var triggers = document.querySelectorAll('[data-xophz-open-consent]');
    for (var i = 0; i < triggers.length; i++) {
      triggers[i].addEventListener('click', function (e) {
        e.preventDefault();
        banner.classList.remove('is-hidden');
        if (prefsBox) {
          prefsBox.classList.remove('is-hidden');
        }
        if (saveBtn) {
          saveBtn.classList.remove('is-hidden');
        }
      });
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initBanner);
  } else {
    initBanner();
  }
})();
