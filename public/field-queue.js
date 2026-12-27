// Field requests are encrypted per account. Each operation has its own storage key
// so simultaneous saves in different tabs never replace the whole queue.
(() => {
    const meta = document.querySelector('meta[name="field-vault"]');
    if (!meta || !window.crypto?.subtle) return;
    const ar = document.documentElement.lang === 'ar';
    const label = (arabic, english) => ar ? arabic : english;
    const prefix = 'sanad:field:v1:' + meta.dataset.owner + ':';
    const bytes = string => Uint8Array.from(atob(string), c => c.charCodeAt(0));
    const encode = buffer => btoa(Array.from(new Uint8Array(buffer), n => String.fromCharCode(n)).join(''));
    const key = crypto.subtle.importKey('raw', bytes(meta.content), 'AES-GCM', false, ['encrypt','decrypt']);
    const main = document.querySelector('main');
    if (!main) return;
    const panel = document.createElement('section');
    panel.className = 'notice';
    const info = document.createElement('span');
    info.setAttribute('role','status');
    const retry = document.createElement('button');
    retry.type = 'button';
    retry.className = 'button ghost small';
    retry.textContent = label('مزامنة الآن','Sync now');
    const review = document.createElement('details');
    const summary = document.createElement('summary');
    summary.textContent = label('مراجعة العمليات المعلّقة','Review pending operations');
    const list = document.createElement('ul');
    review.append(summary, list);
    panel.append(info, ' ', retry, review);
    main.prepend(panel);
    const keys = () => Object.keys(localStorage).filter(k => k.startsWith(prefix)).sort();
    function render(message = '') {
        const count = keys().length;
        panel.hidden = !count && !message;
        info.textContent = message || label('عمليات محفوظة على الجهاز: ','Pending on this device: ') + count;
        retry.hidden = !count;
        review.hidden = !count;
        list.replaceChildren();
        for (const id of keys()) {
            const row = document.createElement('li');
            const path = id.slice(prefix.length).split(':')[0];
            const discard = document.createElement('button');
            discard.type = 'button';
            discard.textContent = label('إزالة من الجهاز','Discard local copy');
            discard.disabled = running;
            discard.onclick = () => {
                if (running || !confirm(label('هل راجعت السجل وتريد إزالة هذه العملية من الجهاز؟','Discard this operation from this device after reviewing the server record?'))) return;
                localStorage.removeItem(id);
                render();
            };
            row.append(path + ' · ' + id.slice(-8) + ' ', discard);
            list.append(row);
        }
    }
    let running = false;
    async function sync() {
        if (running || !navigator.onLine) return;
        running = true;
        retry.disabled = true;
        let message = '';
        try {
            for (const id of keys()) {
                const stored = localStorage.getItem(id);
                if (!stored) continue;
                const {iv, data} = JSON.parse(stored);
                const clear = await crypto.subtle.decrypt({name:'AES-GCM',iv:bytes(iv)}, await key, bytes(data));
                const {path, entries} = JSON.parse(new TextDecoder().decode(clear));
                const body = new URLSearchParams(entries);
                body.set('_token', meta.dataset.token);
                const response = await fetch(path, {method:'POST', body, redirect:'error', signal:AbortSignal.timeout(30000),
                    headers:{Accept:'application/json','X-Sanad-Form':'confirm','X-Sanad-Owner':meta.dataset.owner}});
                if (!response.ok) {
                    message = label('لم يؤكد الخادم العملية. راجع الجلسة والسجل. ', 'Server did not confirm. Review your session and records. ') + response.status;
                    if (response.status === 422) {
                        const errors = await response.json();
                        message += ' ' + Object.values(errors.errors || {}).flat().join(' ');
                    }
                    continue;
                }
                if ((await response.json()).confirmed === true) {
                    localStorage.removeItem(id);
                    message ||= label('تمت مزامنة العمليات المؤكدة.','Confirmed operations synced.');
                }
            }
        } catch {
            message = label('تعذرت المزامنة. العمليات غير المؤكدة محفوظة على الجهاز.','Sync unavailable. Unconfirmed operations remain on this device.');
        } finally {
            running = false;
            retry.disabled = false;
            render(message);
        }
    }
    window.sanadQueue = {async save(action, fields) {
        const url = new URL(action);
        if (url.origin !== location.origin) throw new Error();
        const entries = [...fields].filter(([name]) => name !== '_token');
        const operation = fields.get('submission_key') || url.pathname;
        const iv = crypto.getRandomValues(new Uint8Array(12));
        const payload = new TextEncoder().encode(JSON.stringify({path:url.pathname, entries}));
        const data = await crypto.subtle.encrypt({name:'AES-GCM',iv}, await key,payload);
        const id = prefix + url.pathname + ':' + operation;
        if (!localStorage.getItem(id)) localStorage.setItem(id, JSON.stringify({iv:encode(iv),data:encode(data)}));
        render();
    }};
    retry.addEventListener('click', sync);
    window.addEventListener('online', sync);
    window.addEventListener('storage', () => render());
    render();
    if (keys().length) sync();
})();
