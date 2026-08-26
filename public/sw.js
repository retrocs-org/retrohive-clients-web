
/**
 * RetroHive Service Worker
 *
 * Handles push notifications for the RetroHive web client. When a push event
 * arrives (even when the page is closed), it shows a browser notification with
 * the push payload data.
 *
 * The service worker is required by the Web Push API: without it, the browser
 * cannot deliver notifications in the background.
 *
 * This file is served at /sw.js with the correct Content-Type header (handled
 * by the PHP router).
 */

/* global self, PushEvent, Notification */

self.addEventListener('push', function (event) {
  var data = event.data;
  var title = 'RetroHive';
  var body = '';
  var icon = '/assets/images/logo.png';
  var url = '/';

  if (data) {
    try {
      var json = data.json();
      json.then(function (payload) {
        title = payload.title || title;
        body = payload.body || '';
        if (payload.icon) { icon = payload.icon; }
        if (payload.click_url) { url = payload.click_url; }

        event.waitUntil(
          self.registration.showNotification(title, {
            body: body,
            icon: icon,
            badge: icon,
            tag: 'retrohive-push',
            data: { url: url },
          })
        );
      }).catch(function () {
        event.waitUntil(
          self.registration.showNotification(title, {
            body: data.text() || '',
            icon: icon,
          })
        );
      });
    } catch (e) {
      event.waitUntil(
        self.registration.showNotification(title, {
          body: 'New notification',
          icon: icon,
        })
      );
    }
  }
});

self.addEventListener('notificationclick', function (event) {
  event.notification.close();
  var url = event.notification.data && event.notification.data.url ? event.notification.data.url : '/';

  event.waitUntil(
    self.clients.matchAll({ type: 'window' }).then(function (clients) {
      // If a RetroHive window is already open, focus it.
      for (var i = 0; i < clients.length; i++) {
        var client = clients[i];
        if (client.url.includes(self.location.origin) && 'focus' in client) {
          return client.focus();
        }
      }
      // Otherwise open a new window.
      var windowId = url === '/' ? '/' : self.location.origin + url;
      return self.clients.openWindow(windowId);
    })
  );
});

self.addEventListener('install', function (event) {
  // Activate immediately, no waiting for old version.
  self.skipWaiting();
});

self.addEventListener('activate', function (event) {
  // Take control of all clients immediately.
  event.waitUntil(self.clients.claim());
});
