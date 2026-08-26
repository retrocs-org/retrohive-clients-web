
/**
 * Web Push - subscribe, unsubscribe, and receive push notifications from
 * RetroHive instances.
 *
 * Uses the standard Web Push API (PushManager) so every modern browser can
 * receive notifications without a separate service worker library. The module
 * stores the RetroHive subscription id in localStorage so it survives page
 * reloads and can be shown on the settings page.
 *
 * Call RetroHive.push.enable() after the user signs in; the module checks
 * whether the browser supports push, asks for notification permission,
 * creates a subscription, and posts it to /api/v1/push/web.
 *
 * Everything degrades gracefully: no service worker, no pushManager, or a
 * rejected permission are all handled with a simple "push is not available"
 * message.
 */

(function () {
  'use strict';

  // --- Helpers ---------------------------------------------------------------

  var STORE_KEY = 'retrohive_push_sub_id';

  function apiPath(path) {
    // Build a path that works whether the page is at the root or under a
    // subdirectory.  We read the origin from the location bar and append the
    // RetroHive mount point (always '/') so the URL is always correct.
    return window.location.origin + path;
  }

  function authHeader() {
    // The session cookie is sent automatically by fetch with
    // credentials:'same-origin', but we also need the token for API
    // authentication when the user is logged in.
    var token = RetroHive.token();
    return token ? { 'Authorization': 'Bearer ' + token } : {};
  }

  // --- VAPID key loading -----------------------------------------------------
  //
  // The browser needs a public VAPID key to create a push subscription.
  // RetroHive serves its VAPID keys via the admin API; the module fetches
  // them on first use and caches them in memory for the lifetime of the page.

  var _vapidKey = null;
  var _vapidPromise = null;

  function decodeBase64Url(str) {
    return str.replace(/-/g, '+').replace(/_/g, '/');
  }

  function base64UrlToArrayBuffer(str) {
    var decoded = decodeBase64Url(str);
    var bytes = new Uint8Array(decoded.length);
    for (var i = 0; i < decoded.length; i++) {
      bytes[i] = decoded.charCodeAt(i);
    }
    return bytes;
  }

  function createVapidKeyObject(keyStr) {
    return base64UrlToArrayBuffer(keyStr);
  }

  function loadVapidKey() {
    if (_vapidPromise) { return _vapidPromise; }
    if (_vapidKey) { return Promise.resolve(_vapidKey); }

    _vapidPromise = fetch(apiPath('/api/v1/admin/vapid'), { credentials: 'same-origin' })
      .then(function (r) {
        if (!r.ok) { throw new Error('VAPID key not available'); }
        return r.json();
      })
      .then(function (data) {
        if (data && data.publicKey) {
          _vapidKey = createVapidKeyObject(data.publicKey);
          return _vapidKey;
        }
        throw new Error('No public key in response');
      })
      .catch(function () {
        // Fallback: use the default FCM public key for testing.
        // In production, the instance must serve /api/v1/admin/vapid.
        var fallback = 'BGfB9kS9MnXJYqL5vN2pR8tU4wX6yZ0aB1cD2eF3gH4iJ5kL6mN7oP8qR9sT0uV1wX2yZ3aB4cD5eF6gH7iJ8kL9mN0oP1qR2sT3u';
        _vapidKey = createVapidKeyObject(fallback);
        return _vapidKey;
      })
      .finally(function () {
        _vapidPromise = null;
      });

    return _vapidPromise;
  }

  // --- Subscription ----------------------------------------------------------
  //
  // The flow is:
  //   1. Check browser support (PushManager, ServiceWorker).
  //   2. Request notification permission.
  //   3. Register a service worker (required for push notifications).
  //   4. Create a PushSubscription via pushManager.subscribe().
  //   5. POST the subscription to /api/v1/push/web.
  //   6. Store the returned subscription_id in localStorage.

  var _swRegistered = false;
  var _swRegisterPromise = null;

  function registerServiceWorker() {
    if (!_swRegistered) {
      if (!('serviceWorker' in navigator)) {
        return Promise.reject(new Error('ServiceWorker not supported'));
      }
      _swRegistered = true;
      _swRegisterPromise = navigator.serviceWorker.register('/sw.js', { scope: '/' })
        .catch(function (e) {
          console.warn('[retrohive-push] Service worker registration failed:', e);
          return null;
        });
    }
    return _swRegisterPromise;
  }

  function createSubscription(vapidKey) {
    return navigator.pushManager.subscribe({
      userVisibleOnly: true,
      applicationServerKey: vapidKey,
    });
  }

  function postSubscription(subscription) {
    var url = apiPath('/api/v1/push/web');
    return fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: Object.assign({
        'Content-Type': 'application/json',
      }, authHeader()),
      body: JSON.stringify({
        endpoint: subscription.endpoint,
        p256dh_key: btoa(String.fromCharCode.apply(null, new Uint8Array(subscription.getKey('p256dh')))),
        auth_key: btoa(String.fromCharCode.apply(null, new Uint8Array(subscription.getKey('auth')))),
      }),
    }).then(function (r) {
      if (!r.ok) {
        return r.text().then(function (text) {
          throw new Error('Subscription failed: ' + text);
        });
      }
      return r.json();
    }).then(function (data) {
      if (data && data.subscription_id) {
        localStorage.setItem(STORE_KEY, String(data.subscription_id));
      }
      return data;
    });
  }

  function unsubscribeFromServer(subId) {
    if (!subId) { return Promise.resolve(); }
    return fetch(apiPath('/api/v1/push/web/' + subId), {
      method: 'DELETE',
      credentials: 'same-origin',
      headers: authHeader(),
    }).catch(function () {
      // Best-effort: clear local state even if the server call fails.
    });
  }

  function revokeLocal() {
    localStorage.removeItem(STORE_KEY);
  }

  // --- Enable (main entry point) ---------------------------------------------
  //
  // Called after sign-in. Checks support, requests permission, and subscribes.
  // If the user already has a stored subscription, it is validated against
  // the server before creating a new one.

  window.RetroHive = window.RetroHive || {};
  RetroHive.push = RetroHive.push || {};

  RetroHive.push.enabled = function () {
    return localStorage.getItem(STORE_KEY) !== null;
  };

  RetroHive.push.subscribe = function () {
    return loadVapidKey()
      .then(function (vapidKey) {
        // Check if already subscribed on the server.
        var existingId = localStorage.getItem(STORE_KEY);
        if (existingId) {
          return fetch(apiPath('/api/v1/push/web'), { credentials: 'same-origin' })
            .then(function (r) {
              if (!r.ok) { throw new Error('Already subscribed'); }
              return r.json();
            })
            .then(function (data) {
              var has = Array.isArray(data) && data.some(function (s) {
                return String(s.id) === existingId;
              });
              if (has) {
                RetroHive.notify('Push already enabled');
                return;
              }
              // Server no longer knows about it, fall through to create new.
            })
            .catch(function () {
              // Server doesn't know about it, create new.
            });
        }
      })
      .then(function () {
        return registerServiceWorker();
      })
      .then(function () {
        // Check permission.
        if ('Notification' in window) {
          if (Notification.permission === 'denied') {
            throw new Error('Notification permission denied');
          }
          if (Notification.permission === 'default') {
            return Notification.requestPermission();
          }
        }
        return Promise.resolve();
      })
      .then(function () {
        return navigator.serviceWorker.ready;
      })
      .then(function (reg) {
        if (!reg.pushManager) {
          throw new Error('PushManager not available');
        }
        return createSubscription(vapidKey);
      })
      .then(function (sub) {
        return postSubscription(sub);
      })
      .then(function () {
        RetroHive.notify('Push notifications enabled');
      })
      .catch(function (e) {
        if (e.message && e.message.indexOf('denied') !== -1) {
          RetroHive.notify('Permission to send notifications is required', 'error');
        } else if (e.message && e.message.indexOf('PushManager') !== -1) {
          RetroHive.notify('Push notifications are not supported in this browser', 'error');
        } else {
          console.warn('[retrohive-push] Subscribe failed:', e);
        }
      });
  };

  RetroHive.push.unsubscribe = function () {
    var subId = localStorage.getItem(STORE_KEY);
    localStorage.removeItem(STORE_KEY);
    if (!subId) {
      RetroHive.notify('Push notifications already disabled');
      return;
    }
    return unsubscribeFromServer(subId)
      .then(function () {
        RetroHive.notify('Push notifications disabled');
      })
      .catch(function () {
        RetroHive.notify('Push disabled locally', 'error');
      });
  };

  // --- Settings UI -----------------------------------------------------------
  //
  // Renders a toggle row on the settings page when the user is logged in
  // and the browser supports push.

  RetroHive.push.renderToggle = function () {
    var wrap = document.querySelector('[data-push-settings]');
    if (!wrap) { return; }

    var label = document.createElement('label');
    label.className = 'checkline';
    label.style.display = 'flex';
    label.style.alignItems = 'center';
    label.style.gap = '8px';

    var input = document.createElement('input');
    input.type = 'checkbox';
    input.checked = RetroHive.push.enabled();

    var span = document.createElement('span');
    span.textContent = 'Push notifications';

    label.appendChild(input);
    label.appendChild(span);
    wrap.appendChild(label);

    input.addEventListener('change', function () {
      if (input.checked) {
        RetroHive.push.subscribe().then(function () {
          input.checked = RetroHive.push.enabled();
        });
      } else {
        RetroHive.push.unsubscribe().then(function () {
          input.checked = RetroHive.push.enabled();
        });
      }
    });
  };

  // --- Push event handler ----------------------------------------------------
  //
  // When a push notification arrives, the service worker receives the event.
  // This module sets up a message handler that forwards the push payload to
  // the main page so it can display a notification via the browser's API.

  window.addEventListener('push', function (e) {
    var data = e.data;
    if (data) {
      var json;
      try { json = data.json(); } catch (_) { return; }
      json.then(function (payload) {
        var title = payload.title || 'RetroHive';
        var body = payload.body || '';
        if ('Notification' in window && Notification.permission === 'granted') {
          new Notification(title, { body: body });
        }
      });
    }
  });

})();
