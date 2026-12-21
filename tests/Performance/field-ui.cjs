// No real server, network requests or stored records. Requires jsdom for development only.
const {JSDOM} = require('jsdom');
const test = require('node:test');
const assert = require('node:assert/strict');
const read = file => require('node:fs').readFileSync('public/' + file, 'utf8');
const page = html => new JSDOM('<html lang="ar" dir="rtl"><body>' + html + '</body></html>', {
    url: 'https://sanad.example.org/', pretendToBeVisual:true, runScripts:'outside-only'
}).window;
const tick = () => new Promise(resolve => setImmediate(resolve));

test('offline, pending, interrupted and validation states retain input only in the page', async () => {
    const w = page('<div data-offline hidden></div><form method="post"><input name="submission_key" value="example"><input name="quantity" value="20"><button>Send</button></form>');
    const form = w.document.forms[0];
    const submit = () => form.dispatchEvent(new w.Event('submit',{cancelable:true}));
    let calls = 0;
    let rejectBody;
    w.fetch = () => { calls++; return new Promise((_, reject) => {rejectBody = reject;}); };
    w.eval(read('sanad.js')+'\n'+read('submission.js'));
    Object.defineProperty(w.navigator,'onLine',{configurable:true,value:false});
    w.dispatchEvent(new w.Event('offline'));
    submit();
    assert.equal(calls,0);
    assert.equal(w.document.querySelector('[data-offline]').hidden,false);
    Object.defineProperty(w.navigator,'onLine',{value:true});
    w.dispatchEvent(new w.Event('online'));
    submit(); submit();
    assert.equal(calls,1);
    assert.equal(form.getAttribute('aria-busy'),'true');
    rejectBody(new Error('connection lost'));
    await tick();
    assert.match(form.textContent,/لم يصل تأكيد/);
    assert.equal(form.elements.quantity.value,'20');
    assert.equal(form.querySelector('button').disabled,false);
    w.fetch = async (_,options) => {
        assert.equal(options.body.get('submission_key'),'example');
        return {status:422, json:async()=>({errors:{quantity:['تحقق من الكمية']}})};
    };
    submit(); await tick();
    assert.match(form.textContent,/تحقق من الكمية/);
    assert.equal(w.localStorage.length,0);
    assert.equal(w.sessionStorage.length,0);
    w.close();
});

test('chat skips offline ticks, renders plain text, preserves the unread count and prevents overlapping polls',async()=>{
    const w = page('<span data-unread-count></span><div data-thread="/refresh" data-latest="1"><div class="chat-stream"><div data-bubbles></div></div><input name="_token"><small data-connection></small></div>');
    let refresh, resolveNetwork, calls = 0;
    w.setInterval = callback => {refresh=callback;};
    w.fetch = () => {calls++;return new Promise(resolve=>{resolveNetwork=resolve;});};
    w.eval(read('sanad.js')+'\n'+read('inbox.js'));
    await refresh();
    assert.equal(calls,1);
    resolveNetwork({ok:true,json:async()=>({messages:[{id:1,body:'اختبار',iso:'',time:''}],unread:2})});
    await tick();
    assert.equal(w.document.querySelector('[data-bubbles]').textContent,'اختبار');
    assert.equal(w.document.querySelector('[data-unread-count]').textContent,'2');
    Object.defineProperty(w.navigator,'onLine',{value:false});
    await refresh();
    assert.equal(calls,1);
    w.close();
});

test('assistant code requested once only on first interaction',()=>{
    const w = page('<button class="help-launch">اسأل سند</button>');
    w.eval(read('sanad.js'));
    assert.equal(w.document.scripts.length,0);
    const trigger = w.document.querySelector('button');
    trigger.click();trigger.click();
    assert.equal(w.document.scripts.length,1);
    assert.match(w.document.scripts[0].src,/guide\.js/);
    w.document.scripts[0].onerror();
    assert.equal(trigger.disabled,false);
    w.close();
});


test('field preferences use available links and hide selected table columns', () => {
    const w = page(`<a data-page="needs" href="/needs">Needs ★</a>
        <div data-favorites></div><div data-recent='["needs","stock"]'></div>
        <div class="table-wrap"><table><thead><tr><th>ID</th><th>Item</th><th>Qty</th><th>Date</th><th>Action</th></tr></thead>
        <tbody><tr><td>1</td><td>Test</td><td>1</td><td>Today</td><td></td></tr></tbody></table></div>`);
    w.eval(read('field.js'));
    assert.equal(w.document.querySelector('[data-favorites] input').checked,true);
    assert.equal(w.document.querySelectorAll('[data-recent] a').length,1);
    w.document.querySelector('.column-options input').click();
    assert.equal(w.document.querySelectorAll('table [hidden]').length,2);
    w.close();
});
test('assistant offers current task first and only fetches the static guide', async () => {
    const w = page(`<section data-help data-context="stock" data-links='{"stock":"/stock","messages":"/messages"}'>
        <button class="help-launch"></button><div class="help-window" hidden>
        <div class="help-body"><div data-replies></div><div data-suggestions></div></div>
        <form><input></form><button data-clear></button><button data-close></button></div></section>`);
    const urls = [];
    w.fetch = async url => {urls.push(url); return {ok:true,json:()=>JSON.parse(read('sanad-guide.json'))};};
    w.eval(read('guide.js'));
    w.document.querySelector('.help-launch').click();
    await tick();
    assert.match(w.document.querySelector('[data-suggestions] button').textContent,/جرد/);
    w.document.querySelector('input').value='كيف أعمل جرد للمخزن؟';
    w.document.querySelector('form').dispatchEvent(new w.Event('submit',{cancelable:true}));
    await tick();
    assert.equal(w.document.querySelector('[data-replies] a').pathname,'/stock');
    assert.deepEqual(urls,['/sanad-guide.json?v=2']);
    w.close();
});
