import {test} from 'node:test';
import assert from 'node:assert/strict';
import vm from 'node:vm';
import fs from 'node:fs';
const read = path => fs.readFileSync(path, 'utf8');
const site = read('public/assets/js/site-tracking.js');
test('repeated GTM partial loads one container and emits one start event', () => {
    const code = read('resources/views/layouts/partials/gtm.blade.php').split('<script>')[1].split('</script>')[0];
    const scripts = [];
    const context = {window: {}, document: {
        querySelector: selector => scripts.find(script => selector.includes('[src="' + script.src + '"]')),
        createElement: () => ({}),
        getElementsByTagName: () => [{parentNode: {insertBefore: script => scripts.push(script)}}],
    }};
    vm.runInNewContext(code, context);
    vm.runInNewContext(code, context);
    assert.deepEqual(scripts.map(script => script.src), ['https://www.googletagmanager.com/gtm.js?id=GTM-WQTQ9CV']);
    assert.equal(context.window.dataLayer.length, 1);
    assert.equal(context.window.dataLayer[0].event, 'gtm.js');
});
const tag = read('docs/gtm-web/01-attribution.html').replace(/<\/?script>/g, '');

function setup(consent = 'denied') {
    const listeners = {}, storage = new Map();
    const anchor = {
        href: 'https://cleanstation.app.link/demo',
        closest: () => anchor, getAttribute(k) { return this[k] || null; },
        hasAttribute(k) { return k in this; }, setAttribute(k,v) { this[k]=v; },
        removeAttribute(k) { delete this[k]; }
    };
    const document = {
        documentElement: {lang:'ar'}, hidden:false,
        currentScript:{getAttribute: k => k === 'data-branch-key' ? 'key_test_local' : null},
        createElement:()=>({}), getElementsByTagName:()=>[{parentNode:{insertBefore(){}}}],
        querySelector:()=>null, querySelectorAll: s => s==='a[href]' || anchor['data-clean-original-href'] ? [anchor] : [],
        addEventListener(k,fn) { (listeners[k] ||= []).push(fn); },
        removeEventListener(k,fn) { listeners[k]=listeners[k].filter(f=>f!==fn); }
    };
    const ctx = vm.createContext({document, URL, URLSearchParams, setInterval(){}, dataLayer:[],
        location:new URL('https://cleanstation.app/ar?utm_campaign=test&gclid=demo'),
        cleanStationConsent:{ad_storage:consent},
        sessionStorage:{getItem:k=>storage.get(k),setItem:(k,v)=>storage.set(k,v),removeItem:k=>storage.delete(k)}
    });
    ctx.window=ctx;
    vm.runInContext(read('public/assets/js/branch-web.js'),ctx);
    vm.runInContext(site,ctx);
    vm.runInContext(site,ctx);
    vm.runInContext(tag,ctx);
    return {ctx,anchor,storage,fire:(type='click',detail)=> {
        const event = {target:anchor,detail};
        listeners[type].forEach(fn=>fn(event));
    }};
}

test('two fast clicks produce two distinct IDs, shared by Branch and GTM per click',()=>{
    const {ctx,fire}=setup('granted');
    fire(); fire();
    const ids=ctx.dataLayer.map(e=>e.event_id);
    assert.equal(ids.length,2);
    assert.notEqual(ids[0],ids[1]);
    const downloads = ctx.branch._q.filter(([method,args]) =>
        method === 'logEvent' && args[0] === 'website_app_download_click');
    assert.equal(downloads.length,2);
    ids.forEach((id,i)=>assert.equal(downloads[i][1][1].event_id,id));
});

test('review links are skipped and contact events omit personal destinations',()=>{
    const {ctx,anchor,fire}=setup();
    anchor.href='https://apps.apple.com/app/review';
    anchor['data-app-reviews']=true;
    fire();
    delete anchor['data-app-reviews'];
    anchor.href='https://wa.me/12345?text=private';
    anchor['data-contact-method']='whatsapp_header';
    fire();
    assert.equal(ctx.dataLayer.length,1);
    assert.equal(ctx.dataLayer[0].contact_method,'whatsapp_header');
    assert.doesNotMatch(JSON.stringify(ctx.dataLayer),/12345|private/);
});

test('explicit denial prevents campaign storage and forwarding',()=>{
    const {ctx,storage,anchor,fire}=setup();
    fire();
    assert.equal(storage.size,0);
    assert.equal(ctx.document.cookie,undefined);
    assert.equal(anchor.href,'https://cleanstation.app.link/demo');
});

test('grant retains attribution and revocation clears it',()=>{
    const {ctx,storage,anchor,fire}=setup('granted');
    assert.equal(new URL(anchor.href).searchParams.get('$gclid'),'demo');
    assert.ok(storage.has('cs_attribution'));
    fire('cleanstation:consent-updated',{ad_storage:'denied'});
    fire();
    assert.equal(storage.size,0);
    assert.match(ctx.document.cookie,/max-age=0/);
    assert.equal(anchor.href,'https://cleanstation.app.link/demo');
});

test('page view ID is stable and independent of lead IDs',()=>{
    const id=vm.runInNewContext('('+read('docs/gtm-web/page-view-id.js.txt')+')',{window:{}});
    assert.equal(id(),id());
});
test('TikTok sends the supplied event ID once per supported conversion',()=>{
    for (const [event,name] of [['app_download_click','ClickButton'],['web_b2b_lead_submit','SubmitForm']]) {
        const calls=[];
        const html=read('docs/gtm-web/12-tiktok-events.html')
            .replace(/<\/?script>/g,'').replace('{{Event}}',event)
            .replace('{{JS - Event ID (Deduplicated)}}','demo-event-id')
            .replace(/{{[^}]+}}/g,'demo');
        vm.runInNewContext(html,{window:{ttq:{instance:()=>({track:(...args)=>calls.push(args)})}}});
        assert.equal(calls.length,1);
        assert.equal(calls[0][0],name);
        assert.equal(calls[0][2].event_id,'demo-event-id');
    }
});

test('dynamic Google Play links retain existing referrers and receive campaign data when empty',()=>{
    const {anchor,fire}=setup('granted');
    anchor.href='https://play.google.com/store/apps/details?id=demo&referrer=original';
    fire();
    assert.equal(new URL(anchor.href).searchParams.get('referrer'),'original');
    anchor.href='https://play.google.com/store/apps/details?id=demo';
    fire();
    assert.match(new URL(anchor.href).searchParams.get('referrer'),/gclid=demo/);
});
