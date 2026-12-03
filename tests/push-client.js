'use strict';
const assert = require('assert');
const fs = require('fs');
const vm = require('vm');
const elements = [];
class Element {
    constructor(tag) { this.tag = tag; this.children = []; this.events = {}; elements.push(this); }
    setAttribute() {}
    appendChild(child) { this.children.push(child); return child; }
    addEventListener(name, callback) { this.events[name] = callback; }
}
const root = new Element('div');
root.dataset = { config: JSON.stringify({
    ajax: 'https://example.test/wp-admin/admin-ajax.php',
    worker: 'https://example.test/plugins/manager/assets/js/push-worker.js',
    home: 'https://example.test/', key: 'AQID', nonce: 'nonce',
    canTest: true,
    channels: { chat: 'Chat' },
    labels: { save: 'Speichern', saved: 'Gespeichert', error: 'Fehler', unsupported: 'Nicht unterstützt', permissionDenied: 'Abgelehnt', fallbackTitle: 'Hinweis', fallbackBody: 'Öffnen', test: 'Test', testSent: 'Gesendet', testSubscribe: 'Abonnieren' }
}) };
let subscription = null;
let permissionCalls = 0;
const messages = [];
const requests = [];
let failSave = false;
const worker = { postMessage(message, ports) { messages.push(message.action); ports[0].reply({ success: true }); } };
const registration = {
    active: worker,
    pushManager: {
        async getSubscription() { return subscription; },
        async subscribe(options) {
            assert.strictEqual(options.userVisibleOnly, true);
            subscription = { endpoint: 'https://fcm.googleapis.com/test', async unsubscribe() { subscription = null; return true; } };
            return subscription;
        }
    }
};
class MessageChannel {
    constructor() {
        this.port1 = { close() {} };
        this.port2 = { reply: data => queueMicrotask(() => this.port1.onmessage({ data })) };
    }
}
const Notification = { permission: 'default', async requestPermission() { permissionCalls++; this.permission = 'granted'; return 'granted'; } };
const context = {
    document: {
        querySelector() { return root; },
        createElement(tag) { return new Element(tag); },
        createTextNode(text) { return { textContent: text }; }
    },
    navigator: { serviceWorker: { async register() { return registration; } } },
    window: { isSecureContext: true, PushManager: {}, Notification },
    location: { origin: 'https://example.test', href: 'https://example.test/settings' },
    Notification, URL, URLSearchParams, Uint8Array, MessageChannel, setTimeout, clearTimeout,
    atob: value => Buffer.from(value, 'base64').toString('binary'),
    fetch: async (url, options) => {
        requests.push(options.body);
        if (failSave && options.body.get('action') === 'ps_manager_push_save') throw new Error('offline');
        return { ok: true, async json() { return { success: true, data: { device_active: options.body.getAll('channels[]').length > 0 } }; } };
    },
    console
};
vm.runInNewContext(fs.readFileSync(require('path').join(__dirname, '../assets/js/push.js'), 'utf8'), context);

(async () => {
    const checkbox = elements.find(item => item.tag === 'input');
    const button = elements.find(item => item.tag === 'button');
    checkbox.checked = true;
    await button.events.click();
    assert.strictEqual(permissionCalls, 1);
    assert.deepStrictEqual(requests[0].getAll('channels[]'), ['chat']);
    assert.strictEqual(requests[0].get('nonce'), 'nonce');
    assert.deepStrictEqual(messages, ['configure']);
    assert(subscription);
    const test = elements.filter(item => item.tag === 'button')[1];
    await test.events.click();
    assert.strictEqual(requests[1].get('action'), 'ps_manager_push_test');
    assert.strictEqual(requests[1].get('endpoint'), subscription.endpoint);
    checkbox.checked = false;
    failSave = true;
    await button.events.click();
    assert.deepStrictEqual(messages, ['configure'], 'A failed server update must not remove worker configuration.');
    assert(subscription);
    failSave = false;
    await button.events.click();
    assert.strictEqual(permissionCalls, 1);
    assert.deepStrictEqual(messages, ['configure', 'remove']);
    assert.strictEqual(subscription, null);
    console.log('Push client checks passed.');
})().catch(error => { console.error(error); process.exitCode = 1; });
