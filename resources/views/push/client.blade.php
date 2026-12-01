<script type="module">
    const button = document.getElementById('enable-lead-push');
    const endpoint = @json(route('push.devices.store'));
    const csrf = @json(csrf_token());

    async function registerToken(token) {
        const response = await fetch(endpoint, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
            },
            body: JSON.stringify({token}),
        });

        if (!response.ok) throw new Error('FCM token registration failed');
    }

    window.riskonRegisterAndroidPushToken = registerToken;
    if (window.RiskonAndroidPush?.requestToken) {
        window.RiskonAndroidPush.requestToken();
    } else if (window.isSecureContext && 'PushManager' in window && 'Notification' in window) {
        let client;

        async function enable() {
            if (Notification.permission !== 'granted' &&
                await Notification.requestPermission() !== 'granted') {
                button.textContent = 'Allow notifications in browser settings';
                return;
            }

            button.disabled = true;
            try {
                if (!client) {
                    const [{initializeApp}, messagingSdk] = await Promise.all([
                        import('https://www.gstatic.com/firebasejs/12.6.0/firebase-app.js'),
                        import('https://www.gstatic.com/firebasejs/12.6.0/firebase-messaging.js'),
                    ]);
                    if (!(await messagingSdk.isSupported())) return;

                    const workerUrl = @json(route('push.worker'));
                    const registration = await navigator.serviceWorker.register(workerUrl, {
                        scope: new URL('./firebase-push-scope/', workerUrl).href,
                    });

                    const pending = registration.installing || registration.waiting;
                    if (!registration.active && pending) {
                        await new Promise((resolve, reject) => {
                            function checkState() {
                                if (pending.state === 'activated' || pending.state === 'redundant') {
                                    pending.removeEventListener('statechange', checkState);
                                    pending.state === 'activated' ? resolve() : reject(new Error('Push worker failed'));
                                }
                            }
                            pending.addEventListener('statechange', checkState);
                            checkState();
                        });
                    }

                    const messaging = messagingSdk.getMessaging(initializeApp(@json(config('firebase.web'))));
                    messagingSdk.onMessage(messaging, ({notification, fcmOptions}) => {
                        if (!notification) return;
                        registration.showNotification(notification.title, {
                            body: notification.body,
                            data: {crmLink: fcmOptions?.link},
                        }).catch(() => {});
                    });

                    client = {messaging, messagingSdk, registration};
                }

                const token = await client.messagingSdk.getToken(client.messaging, {
                    vapidKey: @json(config('firebase.vapid_key')),
                    serviceWorkerRegistration: client.registration,
                });
                await registerToken(token);
                button.textContent = 'Lead push notifications enabled';
            } catch {
                button.textContent = 'Retry enabling lead push notifications';
                button.disabled = false;
            }
        }

        button.classList.remove('d-none');
        button.addEventListener('click', enable);
        if (Notification.permission === 'granted') enable();
    }
</script>