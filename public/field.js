(() => {
    const root = document.documentElement;
    const tr = (ar,en) => root.lang === 'ar' ? ar : en;
    const find = selector => document.querySelector(selector);
    const install = find('[data-install]');
    if (install) window.addEventListener('beforeinstallprompt', event => {
        event.preventDefault();
        install.hidden = false;
        install.onclick = () => { install.hidden = true; event.prompt(); };
    });
    const pages = [...document.querySelectorAll('a[data-page]')];
    const favorites = find('[data-favorites]');
    const recent = find('[data-recent]');
    function option(label, checked) {
        const element = document.createElement('label');
        const input = document.createElement('input');
        input.type = 'checkbox';
        input.checked = checked;
        element.append(input, ' '+label);
        return element;
    }
    if (favorites) {
        for (const page of pages) {
            if (!'dashboard needs stock insights map center messages profile security reports camps urgent distribution association.workspace'.split(' ').includes(page.dataset.page)) continue;
            const item = option(page.textContent.replace('★','').trim(),page.textContent.includes('★'));
            item.firstChild.name = 'favorites[]';
            item.firstChild.value = page.dataset.page;
            favorites.append(item);
        }
        favorites.prepend(tr('اختر حتى ٦ صفحات','Choose up to 6 pages'));
        for (const name of JSON.parse(recent.dataset.recent)) {
            const link = pages.find(a => a.dataset.page === name);
            if (link) recent.append(link.cloneNode(true));
        }
    }
    let status = find('[data-quality]');
    if (!status && root.dataset.field === '1' && find('main')) {
        status = document.createElement('small');
        status.setAttribute('role','status');
        find('main').prepend(status);
    }
    if (status) {
        const refresh = () => {
            status.textContent = navigator.onLine ? tr('الشبكة متصلة','Network online')+' '+(navigator.connection?.effectiveType || '') :
                tr('دون اتصال · انتظر قبل الحفظ','Offline · wait before saving');
        };
        refresh();
        for (const name of ['online','offline']) window.addEventListener(name, refresh);
        navigator.connection?.addEventListener('change',refresh);
    }
    const tour = find('[data-tour]');
    if (tour && tour.showModal) {
        const steps = [
            tr('اختر مهمتك من القائمة الجانبية. على الهاتف افتحها من زر القائمة.','Choose a task in the sidebar. On mobile, tap the menu button.'),
            tr('من تخصيص الواجهة، ثبّت الصفحات المفضلة وفعّل وضع الميدان لتكبير الأزرار.','Pin favorites and enlarge controls in Interface preferences.'),
            tr('افتح أمان الحساب لتفعيل التحقق بخطوتين، أو اسأل سند عن أي صفحة.','Open Account security for two-step verification. Ask Sanad for page help.')
        ];
        let index;
        function next() {
            if (index === steps.length) return tour.close();
            find('[data-step]').textContent = steps[index++];
            find('[data-next]').textContent = index === steps.length ? tr('تم','Done') : tr('التالي','Next');
        }
        function start() { index = 0; next(); tour.showModal(); }
        find('[data-next]').onclick = next;
        find('[data-tour-launch]')?.addEventListener('click',start);
        if (tour.hasAttribute('data-start')) start();
    }
    window.addEventListener('keydown', e => {
        if (!e.altKey || e.ctrlKey || e.repeat || find('dialog[open]')) return;
        if (e.code === 'KeyH') find('.help-launch')?.click();
        if (e.code === 'KeyM') find('[data-page="messages"]')?.click();
    });
    document.querySelectorAll('.table-wrap table:not(.field-map)').forEach(table => {
        const columns = [...(table.tHead?.rows[0]?.cells || [])];
        if (columns.length < 5 || table.querySelector('[rowspan]')) return;
        const menu = document.createElement('details');
        menu.className = 'column-options';
        menu.append(document.createElement('summary'));
        menu.firstChild.textContent = tr('عرض الأعمدة','Visible columns');
        columns.slice(1,-1).forEach((cell,i) => {
            if (!cell.textContent.trim()) return;
            const item = option(cell.textContent.trim(),true);
            item.onchange = () => {
                for (const row of table.rows) if (row.cells.length === columns.length) row.cells[i+1].hidden = !item.firstChild.checked;
            };
            menu.append(item);
        });
        table.closest('.table-wrap').before(menu);
    });
    const logout = find('form[action$="/logout"]');
    if (logout && Number(root.dataset.idle)) {
        const duration = Number(root.dataset.idle)*60000;
        let previous = Date.now();
        let attempt = previous;
        let pending = false;
        function lock() {
            if (Date.now() - previous < duration || root.hidden) return;
            root.hidden = true;
            logout.submit();
        }
        async function touch() {
            lock();
            const now = Date.now();
            if (root.hidden || pending || document.hidden || now - attempt < 30000 || !navigator.onLine) return;
            pending = true;
            attempt = now;
            try {
                const result = await fetch(logout.dataset.activity, {
                    method:'POST', headers:{'X-CSRF-TOKEN':logout.elements._token.value,Accept:'application/json'}
                });
                if (result.status === 204) previous = now;
            } catch { /* Keep the last server-confirmed deadline. */ }
            finally { pending = false; }
        }
        for (const name of ['pointerdown','keydown','scroll']) document.addEventListener(name,touch,{passive:true});
        setInterval(lock,1000);
        window.addEventListener('pageshow',lock);
        document.addEventListener('visibilitychange',lock);
    }
})();
