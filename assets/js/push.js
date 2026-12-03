'use strict';

(function () {
    const root = document.querySelector('.ps-manager-push-settings');
    if (!root) return;
    const config = JSON.parse(root.dataset.config);
    const status = document.createElement('p');
    status.setAttribute('role', 'status');
    root.appendChild(status);
    if (!window.isSecureContext || !('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
        status.textContent = config.labels.unsupported;
        return;
    }
    if (new URL(config.worker, location.href).origin !== location.origin || new URL(config.ajax, location.href).origin !== location.origin) {
        status.textContent = config.labels.error;
        console.error('PS Manager: push resources must use the current origin.');
        return;
    }

    const fields = document.createElement('div');
    const checkboxes = {};
    Object.keys(config.channels).forEach(id => {
        const label = document.createElement('label');
        const checkbox = document.createElement('input');
        checkbox.type = 'checkbox';
        checkboxes[id] = checkbox;
        label.appendChild(checkbox);
        label.appendChild(document.createTextNode(' ' + config.channels[id]));
        fields.appendChild(label);
        fields.appendChild(document.createElement('br'));
    });
    root.appendChild(fields);
    const button = document.createElement('button');
    button.type = 'button';
    button.textContent = config.labels.save;
    button.disabled = true;
    root.appendChild(button);

    function send(action, endpoint, channels) {
        const body = new URLSearchParams({ action, endpoint, nonce: config.nonce });
        if (channels) channels.forEach(channel => body.append('channels[]', channel));
        return fetch(config.ajax, { method: 'POST', credentials: 'same-origin', body, redirect: 'error' }).then(async response => {
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.data && result.data.message || config.labels.error);
            return result.data;
        });
    }

    function workerMessage(worker, action) {
        return new Promise((resolve, reject) => {
            const channel = new MessageChannel();
            const timer = setTimeout(() => reject(new Error('Service worker timeout')), 5000);
            channel.port1.onmessage = event => {
                clearTimeout(timer);
                channel.port1.close();
                if (event.data && event.data.success) resolve();
                else reject(new Error('Service worker configuration failed'));
            };
            worker.postMessage({ action, site: {
                ajax: config.ajax, home: config.home,
                fallbackTitle: config.labels.fallbackTitle, fallbackBody: config.labels.fallbackBody,
                multiple: config.labels.multiple
            } }, [channel.port2]);
        });
    }

    function applicationKey(key) {
        const binary = atob((key + '='.repeat((4 - key.length % 4) % 4)).replace(/-/g, '+').replace(/_/g, '/'));
        return Uint8Array.from(binary, character => character.charCodeAt(0));
    }

    function activeWorker(registration) {
        if (registration.active) return Promise.resolve(registration.active);
        const worker = registration.installing || registration.waiting;
        if (!worker) return Promise.reject(new Error('Service worker unavailable'));
        if (worker.state === 'activated') return Promise.resolve(worker);
        return new Promise((resolve, reject) => {
            const timer = setTimeout(() => reject(new Error('Service worker activation timeout')), 10000);
            worker.addEventListener('statechange', function () {
                if (worker.state === 'activated') {
                    clearTimeout(timer);
                    resolve(worker);
                } else if (worker.state === 'redundant') {
                    clearTimeout(timer);
                    reject(new Error('Service worker activation failed'));
                }
            });
        });
    }

    const registrationPromise = navigator.serviceWorker.register(config.worker);
    registrationPromise.then(async registration => {
        const subscription = await registration.pushManager.getSubscription();
        if (!subscription) return;
        const data = await send('ps_manager_push_status', subscription.endpoint);
        (data.channels || []).forEach(id => { if (checkboxes[id]) checkboxes[id].checked = true; });
    }).catch(error => {
        console.error('PS Manager: push initialization failed.', error);
        status.textContent = config.labels.error;
    }).finally(() => {
        button.disabled = false;
    });

    button.addEventListener('click', async () => {
        button.disabled = true;
        status.textContent = '';
        try {
            const selected = Object.keys(checkboxes).filter(id => checkboxes[id].checked);
            const permission = selected.length && Notification.permission !== 'granted'
                ? await Notification.requestPermission() : Notification.permission;
            const registration = await registrationPromise;
            const worker = await activeWorker(registration);
            let subscription = await registration.pushManager.getSubscription();
            if (selected.length && !subscription) {
                if (permission !== 'granted') throw new Error(config.labels.permissionDenied);
                subscription = await registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: applicationKey(config.key) });
            } else if (selected.length && permission !== 'granted') {
                throw new Error(config.labels.permissionDenied);
            }
            if (subscription) {
                if (selected.length) await workerMessage(worker, 'configure');
                const result = await send('ps_manager_push_save', subscription.endpoint, selected);
                if (!selected.length) await workerMessage(worker, 'remove');
                if (!result.device_active && !(await subscription.unsubscribe())) {
                    throw new Error(config.labels.unsubscribeError);
                }
            }
            status.textContent = config.labels.saved;
        } catch (error) {
            console.error('PS Manager: push settings could not be saved.', error);
            status.textContent = error.message || config.labels.error;
        } finally {
            button.disabled = false;
        }
    });

    if (config.canTest) {
        const test = document.createElement('button');
        test.type = 'button';
        test.textContent = config.labels.test;
        root.appendChild(test);
        test.addEventListener('click', async () => {
            test.disabled = true;
            status.textContent = '';
            try {
                const registration = await registrationPromise;
                const subscription = await registration.pushManager.getSubscription();
                if (!subscription) throw new Error(config.labels.testSubscribe);
                await send('ps_manager_push_test', subscription.endpoint);
                status.textContent = config.labels.testSent;
            } catch (error) {
                console.error('PS Manager: push test failed.', error);
                status.textContent = error.message || config.labels.error;
            } finally {
                test.disabled = false;
            }
        });
    }
}());
