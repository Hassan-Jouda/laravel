const englishUI = {
    'إغلاق القائمة': 'Close menu',
    'فتح القائمة': 'Open menu',
    'جدول البيانات': 'Data table',
    'اختر صورة JPG أو PNG أو WebP لا تتجاوز ٢ ميغابايت.': 'Choose a JPG, PNG or WebP image up to 2 MB.',
    'معاينة الصورة بعد القص. اضغط حفظ التعديلات لاعتمادها.': 'Cropped preview. Save changes to use this photo.',
    'تعذّرت المعاينة. اختر صورة أخرى.': 'Preview unavailable. Choose another photo.',
    'تعذّر تحديث المحادثة. سنعيد المحاولة تلقائيًا. إذا استمرت المشكلة، أعد فتح الصفحة.': 'Unable to refresh. Retrying automatically. Reopen the page if this continues.',
    'تم نسخ الرمز.': 'Code copied.',
    'تم تحديد الرمز. انسخه يدويًا للاحتفاظ به.': 'Code selected. Copy it manually to keep it.'
};
const uiText = value => document.documentElement.lang === 'en' ? englishUI[value] || value : value;
const menu = document.querySelector('.menu-toggle');
if (menu) {
    const toggleMenu = open => {
        document.body.classList.toggle('menu-open', open);
        menu.setAttribute('aria-expanded', String(open));
        menu.setAttribute('aria-label', open ? uiText('إغلاق القائمة') : uiText('فتح القائمة'));
        document.querySelectorAll('.workspace-tools, .account, main, .footer').forEach(node => node.inert = open);
        if (open) (document.querySelector('#sidebar .selected') || document.querySelector('#sidebar .brand'))?.focus();
        else menu.focus();
    };
    menu.addEventListener('click', () => toggleMenu(!document.body.classList.contains('menu-open')));
    document.querySelector('.menu-backdrop').addEventListener('click', () => toggleMenu(false));
    window.matchMedia('(max-width: 820px)').addEventListener('change', () => {
        if (document.body.classList.contains('menu-open')) toggleMenu(false);
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && document.body.classList.contains('menu-open')) toggleMenu(false);
    });
}

const themeButton = document.querySelector('[data-theme-toggle]');
if (themeButton) {
    const root = document.documentElement;
    const updateTheme = () => themeButton.setAttribute('aria-pressed', String(root.dataset.theme === 'dark'));
    updateTheme();
    themeButton.addEventListener('click', () => {
        root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
        updateTheme();
        try { localStorage.setItem('sanad-theme', root.dataset.theme); } catch { /* Session only. */ }
    });
}
document.querySelector('[data-switch-camp]')?.addEventListener('change', event => {
    window.location.assign(event.target.value);
});
if (location.hash === '#edit-camp') {
    const editor = document.getElementById('edit-camp');
    if (editor) editor.open = true;
}
document.querySelectorAll('.field-invalid').forEach(field => {
    field.querySelector('input,select,textarea')?.setAttribute('aria-invalid', 'true');
});
document.querySelectorAll('.table-wrap').forEach(wrapper => {
    wrapper.tabIndex = 0;
    wrapper.setAttribute('role', 'region');
    wrapper.setAttribute('aria-label', wrapper.closest('section')?.querySelector('h2')?.textContent || uiText('جدول البيانات'));
});
document.querySelector('[data-faq-search]')?.addEventListener('input', event => {
    const term = event.target.value.trim().toLowerCase();
    let results = 0;
    document.querySelectorAll('[data-faq-category]').forEach(category => {
        category.querySelectorAll('details').forEach(item => {
            item.hidden = !item.textContent.toLowerCase().includes(term);
            if (!item.hidden) results++;
        });
        category.hidden = !category.querySelector('details:not([hidden])');
    });
    document.querySelector('[data-faq-empty]').hidden = results !== 0;
});

const copyTracking = document.querySelector('[data-copy-tracking]');
if (copyTracking) {
    copyTracking.hidden = false;
    copyTracking.addEventListener('click', async () => {
        const code = document.getElementById('tracking-code');
        const status = document.getElementById('copy-status');
        try {
            await navigator.clipboard.writeText(code.textContent.trim());
            status.textContent = uiText('تم نسخ الرمز.');
        } catch {
            window.getSelection()?.selectAllChildren(code);
            status.textContent = uiText('تم تحديد الرمز. انسخه يدويًا للاحتفاظ به.');
        }
    });
}
document.querySelector('[data-print]')?.addEventListener('click', () => window.print());

const locality = document.querySelector('[data-gaza-locality]');
const streetSuggestions = document.getElementById('gaza-street-suggestions');
if (locality && streetSuggestions) {
    const updateStreetSuggestions = () => {
        const streets = JSON.parse(locality.selectedOptions[0]?.dataset.streets ?? '[]');
        streetSuggestions.replaceChildren(...streets.map(street => new Option(street, street)));
    };

    locality.addEventListener('change', updateStreetSuggestions);
    updateStreetSuggestions();
}


const offline = document.querySelector('[data-offline]');
if (offline) {
    const syncStatus = () => offline.hidden = navigator.onLine !== false;
    window.addEventListener('online', syncStatus);
    window.addEventListener('offline', syncStatus);
    syncStatus();
}
const helpLaunch = document.querySelector('.help-launch');
if (helpLaunch) {
    const loadGuide = () => {
        helpLaunch.disabled = true;
        const script = document.createElement('script');
        script.src = '/guide.js?v=2';
        script.onload = () => {
            helpLaunch.disabled = false;
            helpLaunch.removeEventListener('click', loadGuide);
            helpLaunch.click();
        };
        script.onerror = () => {
            helpLaunch.disabled = false;
            helpLaunch.textContent = document.documentElement.lang === 'ar' ? 'تعذّر التحميل، أعد المحاولة' : 'Unable to load, retry';
        };
        document.head.append(script);
    };
    helpLaunch.addEventListener('click', loadGuide);
}
