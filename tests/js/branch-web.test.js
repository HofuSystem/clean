import test from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import vm from 'node:vm';

const source = fs.readFileSync('public/assets/js/branch-web.js', 'utf8');

function setup(key, pathname = '/ar/contact', leadId = null, storage = new Map()) {
    const handlers = {};
    const inserted = [];
    let now = 0;
    let timer;
    const document = {
        currentScript: { getAttribute: attribute => attribute === 'data-branch-key' ? key : leadId },
        documentElement: { lang: 'ar' },
        hidden: false,
        querySelector: () => null,
        createElement: () => ({}),
        getElementsByTagName: () => [{ parentNode: { insertBefore: element => inserted.push(element) } }],
        addEventListener: (type, fn) => { handlers[type] = fn; },
    };
    const window = {
        location: { pathname, href: 'https://cleanstation.app' + pathname }, setInterval: fn => { timer = fn; },
        sessionStorage: { getItem: key => storage.get(key), setItem: (key, value) => storage.set(key, value) },
    };
    vm.runInNewContext(source, { window, document, URL, Date: { now: () => now }, Object });
    return { window, document, handlers, inserted, advance: ms => { now += ms; timer(); } };
}

test('logs a confirmed B2B lead once per server marker', () => {
    const eventId = 'e9fc35df-02a8-48fc-8e94-47573f4f9d66';
    const storage = new Map();
    const state = setup('key_test_1234', '/ar', eventId, storage);
    const event = state.window.branch._q[1][1];
    assert.equal(event[0], 'b2b_lead_submit');
    assert.equal(event[1].event_id, eventId);
    assert.equal(event[1].form_page, 'b2b');
    assert.equal(setup('key_test_1234', '/ar', eventId, storage).window.branch._q.length, 1);
    const attempt = setup('key_test_1234', '/ar/b2b');
    attempt.handlers.submit({ target: { getAttribute: () => 'b2b' } });
    assert.equal(attempt.window.branch._q[1][1][0], 'website_form_submit_attempt');
});

test('does not load without a valid public Branch key', () => {
    for (const key of ['', 'invalid', 'secret_value']) {
        const state = setup(key);
        assert.equal(state.inserted.length, 0);
        assert.equal(state.window.branch, undefined);
    }
});

test('classifies the actual localized contact page as contact', () => {
    for (const path of ['/ar/contact-us', '/en/contact-us']) {
        const state = setup('key_test_1234', path);
        state.handlers.submit({ target: { getAttribute: () => 'contact' } });
        assert.equal(state.window.branch._q[1][1][1].page_type, 'contact');
    }
});

test('initializes once and records only classified non-sensitive actions', () => {
    const state = setup('key_test_1234');
    assert.equal(state.inserted[0].src, 'https://cdn.branch.io/branch-latest.min.js');
    assert.equal(state.window.branch._q[0][0], 'init');
    const anchor = { getAttribute: () => 'https://wa.me/123456?text=private', hasAttribute: () => false };
    state.handlers.click({ target: { closest: () => anchor } });
    const event = state.window.branch._q[1][1];
    assert.equal(event[0], 'website_contact_click');
    assert.equal(event[1].method, 'whatsapp');
    assert.doesNotMatch(JSON.stringify(event[1]), /123456|private/);
    state.handlers.submit({ target: { getAttribute: () => null } });
    assert.equal(state.window.branch._q.length, 2);
    state.handlers.submit({ target: { getAttribute: () => 'contact' } });
    assert.equal(state.window.branch._q[2][1][0], 'website_form_submit_attempt');
});

test('store review links do not count as download clicks', () => {
    const state = setup('key_test_1234', '/ar/contact-us');
    const anchor = {
        getAttribute: name => name === 'href' ? 'https://apps.apple.com/sa/app/clean-station-ksa/id1670950492' : null,
        hasAttribute: name => name === 'data-app-reviews',
    };
    state.handlers.click({ target: { closest: () => anchor } });
    assert.equal(state.window.branch._q.length, 1);
    anchor.hasAttribute = () => false;
    state.handlers.click({ target: { closest: () => anchor } });
    assert.equal(state.window.branch._q[1][1][0], 'website_app_download_click');
});

test('foreground engagement thresholds do not include time in hidden tabs', () => {
    const state = setup('key_test_1234');
    state.advance(29000);
    state.document.hidden = true;
    state.handlers.visibilitychange();
    state.advance(120000);
    assert.equal(state.window.branch._q.length, 1);
    state.document.hidden = false;
    state.handlers.visibilitychange();
    state.advance(1000);
    assert.equal(state.window.branch._q[1][1][0], 'website_page_engagement');
    assert.equal(state.window.branch._q[1][1][1].seconds_threshold, 30);
});
