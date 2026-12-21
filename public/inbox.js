// Never overlap requests. Resume polling when this page is visible again.
const conserve = navigator.connection?.saveData || document.documentElement.dataset.saver === '1';
const paused = () => document.hidden || navigator.onLine === false;
const poll = async (url, options) => {
    const controller = new AbortController();
    const stop = () => controller.abort();
    const timer = setTimeout(stop, 15000);
    window.addEventListener('pagehide', stop, {once:true});
    try {
        const response = await fetch(url, {...options, signal:controller.signal});
        if (!response.ok || response.redirected) throw new Error();
        return response;
    } finally {
        clearTimeout(timer);
        window.removeEventListener('pagehide', stop);
    }
};
const thread = document.querySelector('[data-thread]');
const contacts = document.querySelector('[data-contacts]');
const counter = document.querySelector('[data-unread-count]');
const setUnread = count => {
    if (!counter) return;
    counter.textContent = count;
    counter.hidden = !Number(count);
};
if (thread) {
    const stream = thread.querySelector('.chat-stream');
    const bubbles = thread.querySelector('[data-bubbles]');
    const status = thread.querySelector('[data-connection]');
    const latest = thread.dataset.latest === '1';
    if (latest) stream.scrollTop = stream.scrollHeight;
    let busy = false;
    const refresh = async () => {
        if (paused() || busy) return;
        const unseen = Array.from(bubbles.querySelectorAll('[data-unread]')).filter(node => {
            const rect = node.getBoundingClientRect();
            const box = stream.getBoundingClientRect();
            return rect.bottom > Math.max(0, box.top) && rect.top < Math.min(innerHeight, box.bottom);
        }).slice(0, 100);
        if (!latest && !unseen.length) return;
        busy = true;
        try {
            const response = await poll(thread.dataset.thread, {
                method: 'POST',
                headers: {'Accept':'application/json','Content-Type':'application/json',
                    'X-CSRF-TOKEN':thread.querySelector('[name="_token"]').value},
                body: JSON.stringify({seen: unseen.map(node => node.dataset.message),
                    after: latest ? Number(bubbles.lastElementChild?.dataset.message || 0) : null})
            });
            if (!response.ok || response.redirected) throw new Error();
            const data = await response.json();
            unseen.forEach(node => node.removeAttribute('data-unread'));
            setUnread(data.unread);
            if (data.messages.length) {
                const atEnd = stream.scrollHeight - stream.scrollTop - stream.clientHeight < 60;
                thread.querySelector('[data-no-messages]')?.remove();
                for (const item of data.messages) {
                    const row = document.createElement('article');
                    row.className = item.mine ? 'bubble mine' : 'bubble';
                    row.dataset.message = item.id;
                    if (item.unread) row.dataset.unread = '';
                    const text = document.createElement('p');
                    text.dir = 'auto';
                    text.textContent = item.body;
                    const time = document.createElement('time');
                    time.dateTime = item.iso;
                    time.dir = 'ltr';
                    time.textContent = item.time;
                    row.append(text, time);
                    bubbles.append(row);
                }
                if (atEnd) stream.scrollTop = stream.scrollHeight;
            }
            status.textContent = '';
        } catch {
            status.textContent = uiText('تعذّر تحديث المحادثة. سنعيد المحاولة تلقائيًا. إذا استمرت المشكلة، أعد فتح الصفحة.');
        } finally { busy = false; }
    };
    refresh();
    setInterval(refresh, conserve ? 30000 : 10000);
    document.addEventListener('visibilitychange', refresh);
} else if (contacts) {
    let updating = false;
    setInterval(async () => {
        if (paused() || updating || contacts.contains(document.activeElement)) return;
        updating = true;
        try {
            const response = await poll(location.href, {headers: {'X-Sanad-Fragment':'contacts','X-Requested-With': 'XMLHttpRequest'}});
            if (!response.ok || response.redirected) return;
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const next = page.querySelector('[data-contacts]');
            if (next && !contacts.contains(document.activeElement)) {
                if (!contacts.isEqualNode(next)) contacts.replaceChildren(...next.childNodes);
                setUnread(response.headers.get('X-Sanad-Unread'));
            }
        } catch { /* Retry when connectivity returns. */ }
        finally { updating = false; }
    }, conserve ? 75000 : 25000);
} else if (counter) {
    let busy = false;
    setInterval(async () => {
        if (paused() || busy) return;
        busy = true;
        try {
            const response = await poll(counter.dataset.unreadCount, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            if (response.ok && !response.redirected) setUnread((await response.json()).unread);
        } catch { /* Keep the last known count until the next update. */ }
        finally { busy = false; }
    }, conserve ? 150000 : 60000);
}
