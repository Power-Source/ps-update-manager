'use strict';

const databaseName = 'ps-manager-push';
const storeName = 'sites';

function openDatabase() {
    return new Promise((resolve, reject) => {
        const request = indexedDB.open(databaseName, 1);
        request.onupgradeneeded = () => request.result.createObjectStore(storeName, { keyPath: 'ajax' });
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });
}

async function updateSite(message) {
    const database = await openDatabase();
    try {
        await new Promise((resolve, reject) => {
            const transaction = database.transaction(storeName, 'readwrite');
            const store = transaction.objectStore(storeName);
            if (message.action === 'remove') {
                store.delete(message.site.ajax);
            } else {
                store.put(message.site);
            }
            transaction.oncomplete = resolve;
            transaction.onerror = () => reject(transaction.error);
            transaction.onabort = () => reject(transaction.error);
        });
    } finally {
        database.close();
    }
}

async function readSites() {
    const database = await openDatabase();
    try {
        return await new Promise((resolve, reject) => {
            const request = database.transaction(storeName, 'readonly').objectStore(storeName).getAll();
            request.onsuccess = () => resolve(request.result);
            request.onerror = () => reject(request.error);
        });
    } finally {
        database.close();
    }
}

function sameOriginUrl(value) {
    if (typeof value !== 'string' || value === '') return null;
    try {
        const url = new URL(value, self.location.origin);
        return url.origin === self.location.origin && /^https?:$/.test(url.protocol) ? url.href : null;
    } catch (error) {
        console.error('PS Manager: invalid push URL.', error);
        return null;
    }
}

self.addEventListener('message', event => {
    const message = event.data;
    const port = event.ports && event.ports[0];
    if (!port || !event.source || !sameOriginUrl(event.source.url) || !message
        || !['configure', 'remove'].includes(message.action) || !message.site
        || !sameOriginUrl(message.site.ajax) || !sameOriginUrl(message.site.home)) return;
    event.waitUntil(updateSite(message).then(() => port.postMessage({ success: true })).catch(error => {
        console.error('PS Manager: push configuration could not be saved.', error);
        port.postMessage({ success: false });
    }));
});

async function fetchNotifications(site, endpoint) {
    if (!site || typeof site !== 'object') {
        console.error('PS Manager: invalid saved push configuration.');
        return [];
    }
    const ajax = sameOriginUrl(site.ajax);
    if (!ajax) return [];
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), 5000);
    try {
        const response = await fetch(ajax, {
            method: 'POST',
            credentials: 'same-origin',
            redirect: 'error',
            cache: 'no-store',
            body: new URLSearchParams({ action: 'ps_manager_push_pending', endpoint }),
            signal: controller.signal
        });
        if (!response.ok) {
            console.error('PS Manager: push lookup returned HTTP ' + response.status + '.');
            return [];
        }
        const result = await response.json();
        if (!result || !result.success || !result.data || !Array.isArray(result.data.notifications)) return [];
        return result.data.notifications.filter(item => item && typeof item.title === 'string'
            && typeof item.body === 'string' && sameOriginUrl(item.url)).map(item => ({
            title: item.title.slice(0, 120), body: item.body.slice(0, 240), url: sameOriginUrl(item.url)
        }));
    } catch (error) {
        console.error('PS Manager: push lookup failed.', error);
        return [];
    } finally {
        clearTimeout(timeout);
    }
}

self.addEventListener('push', event => {
    event.waitUntil((async () => {
        let sites = [];
        try {
            sites = await readSites();
        } catch (error) {
            console.error('PS Manager: push configuration could not be loaded.', error);
        }
        let subscription = null;
        try {
            subscription = await self.registration.pushManager.getSubscription();
        } catch (error) {
            console.error('PS Manager: browser subscription could not be loaded.', error);
        }
        const results = subscription ? await Promise.all(sites.map(site => fetchNotifications(site, subscription.endpoint))) : [];
        const notifications = [].concat(...results);
        const site = sites.find(item => item && sameOriginUrl(item.home));
        if (!notifications.length) {
            notifications.push({
                title: site && typeof site.fallbackTitle === 'string' ? site.fallbackTitle : 'PS Manager',
                body: site && typeof site.fallbackBody === 'string' ? site.fallbackBody : '',
                url: site ? sameOriginUrl(site.home) : self.location.origin + '/'
            });
        } else if (notifications.length > 1) {
            notifications.splice(0, notifications.length, {
                title: site && typeof site.fallbackTitle === 'string' ? site.fallbackTitle : 'PS Manager',
                body: site && typeof site.multiple === 'string' ? site.multiple : (site && site.fallbackBody || ''),
                url: site ? sameOriginUrl(site.home) : self.location.origin + '/'
            });
        }
        await Promise.all(notifications.map(item => self.registration.showNotification(item.title, {
            body: item.body, data: { url: item.url }
        })));
    })());
});

self.addEventListener('notificationclick', event => {
    event.notification.close();
    const url = event.notification.data && sameOriginUrl(event.notification.data.url);
    if (!url) {
        console.error('PS Manager: notification destination is invalid.');
        return;
    }
    event.waitUntil((async () => {
        const windows = await clients.matchAll({ type: 'window', includeUncontrolled: true });
        const existing = windows.find(client => client.url === url);
        if (existing) await existing.focus();
        else await clients.openWindow(url);
    })());
});
