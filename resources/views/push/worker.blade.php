self.addEventListener('notificationclick', (event) => {
    const link = event.notification.data?.crmLink;
    if (!link) return;
    event.stopImmediatePropagation();
    event.notification.close();

    const target = new URL(link, self.location.origin);
    if (target.origin === self.location.origin) {
        event.waitUntil(clients.openWindow(target.href));
    }
});

importScripts(
    'https://www.gstatic.com/firebasejs/12.6.0/firebase-app-compat.js',
    'https://www.gstatic.com/firebasejs/12.6.0/firebase-messaging-compat.js'
);

firebase.initializeApp(@json(config('firebase.web')));
firebase.messaging();