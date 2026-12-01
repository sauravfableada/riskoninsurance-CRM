importScripts('https://www.gstatic.com/firebasejs/10.12.0/firebase-app-compat.js');
importScripts('https://www.gstatic.com/firebasejs/10.12.0/firebase-messaging-compat.js');

firebase.initializeApp({
    apiKey: "AIzaSyDYFV2RtoyVjyGv5wS38A3GsCP1f_Y1hsI",
    authDomain: "riskon-app-cd68f.firebaseapp.com",
    projectId: "riskon-app-cd68f",
    storageBucket: "riskon-app-cd68f.firebasestorage.app",
    messagingSenderId: "255663019522",
    appId: "1:255663019522:web:0b81e7d71c10de9334f91b",
    measurementId: "G-0M4BD0HTF6"
});

const messaging = firebase.messaging();

messaging.onBackgroundMessage(function (payload) {
    const title = (payload.notification && payload.notification.title) || 'Riskon Insurance';
    const options = {
        body: (payload.notification && payload.notification.body) || '',
        data: payload.data || {}
    };
    self.registration.showNotification(title, options);
});

self.addEventListener('notificationclick', function (event) {
    event.notification.close();
    const targetUrl = (event.notification.data && event.notification.data.url) || '/';
    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (clientList) {
            for (const client of clientList) {
                if (client.url === targetUrl && 'focus' in client) {
                    return client.focus();
                }
            }
            if (clients.openWindow) {
                return clients.openWindow(targetUrl);
            }
        })
    );
});
