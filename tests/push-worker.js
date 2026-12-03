'use strict';
const assert = require('assert');
const fs = require('fs');
const vm = require('vm');
const handlers = {};
const shown = [];
const opened = [];
const sites = [{ ajax: 'https://example.test/wp-admin/admin-ajax.php', home: 'https://example.test/', fallbackTitle: 'Hinweis', fallbackBody: 'Öffnen', multiple: 'Mehrere' }];
let notifications = [];
let shouldFail = false;
const database = {
    transaction() {
        return {
            objectStore() {
                return {
                    getAll() {
                        const request = {};
                        queueMicrotask(() => { request.result = sites; request.onsuccess(); });
                        return request;
                    }
                };
            }
        };
    },
    close() {}
};
const self = {
    location: { origin: 'https://example.test' },
    addEventListener(name, callback) { handlers[name] = callback; },
    registration: {
        pushManager: { async getSubscription() { return { endpoint: 'https://fcm.googleapis.com/test' }; } },
        async showNotification(title, options) { shown.push({ title, options }); }
    }
};
const context = {
    self, URL, URLSearchParams, AbortController, setTimeout, clearTimeout,
    indexedDB: {
        open() {
            const request = {};
            queueMicrotask(() => { request.result = database; request.onsuccess(); });
            return request;
        }
    },
    clients: { async matchAll() { return []; }, async openWindow(url) { opened.push(url); } },
    fetch: async (url, options) => {
        assert.strictEqual(url, sites[0].ajax);
        assert.strictEqual(options.credentials, 'same-origin');
        assert.strictEqual(options.body.get('action'), 'ps_manager_push_pending');
        if (shouldFail) throw new Error('offline');
        return { ok: true, async json() { return { success: true, data: { notifications } }; } };
    },
    console: { error() {} }
};
vm.runInNewContext(fs.readFileSync(require('path').join(__dirname, '../assets/js/push-worker.js'), 'utf8'), context);

async function dispatch(name, event) {
    let promise;
    event.waitUntil = value => { promise = value; };
    handlers[name](event);
    if (promise) await promise;
}

(async () => {
    notifications = [{ title: 'Chat', body: 'Hallo', url: 'https://example.test/chat' }];
    await dispatch('push', {});
    assert.strictEqual(shown[0].title, 'Chat');
    assert.strictEqual(shown[0].options.body, 'Hallo');
    await dispatch('notificationclick', { notification: { close() {}, data: shown[0].options.data } });
    assert.deepStrictEqual(opened, ['https://example.test/chat']);

    notifications = [
        { title: 'Eins', body: 'A', url: 'https://example.test/one' },
        { title: 'Zwei', body: 'B', url: 'https://example.test/two' }
    ];
    await dispatch('push', {});
    assert.strictEqual(shown[1].options.body, 'Mehrere');
    assert.strictEqual(shown[1].options.data.url, 'https://example.test/');
    assert.strictEqual(shown.length, 2);

    notifications = [{ title: 'Secret', body: 'Secret', url: 'https://evil.test/' }];
    await dispatch('push', {});
    assert.strictEqual(shown[2].title, 'Hinweis');
    assert.strictEqual(shown[2].options.body, 'Öffnen');

    shouldFail = true;
    await dispatch('push', {});
    assert.strictEqual(shown[3].title, 'Hinweis');
    assert.strictEqual(shown[3].options.data.url, 'https://example.test/');
    console.log('Push worker checks passed.');
})().catch(error => { console.error(error); process.exitCode = 1; });
