// Only retryable operations opt in. No persistent drafts and no automatic retries.
(() => {
    if (!window.fetch || !window.AbortController || !window.FormData) return;
    const copy = (ar,en) => document.documentElement.lang === 'ar' ? ar : en;
    for (const form of document.forms) {
        if (!form.matches('[data-receipt], [data-confirm-save]')) continue;
        const submit = form.querySelector('button:not([type=button])');
        if (!submit) continue;
        const feedback = document.createElement('div');
        feedback.className = 'submission-status';
        feedback.hidden = true;
        form.append(feedback);
        function status(message, failed = false) {
            feedback.hidden = false;
            feedback.setAttribute('role',failed ? 'alert' : 'status');
            feedback.textContent = message;
        }
        function unlock() {
            submit.disabled = false;
            form.removeAttribute('aria-busy');
        }
        window.addEventListener('pageshow', event => {
            if (event.persisted) unlock();
        });
        form.addEventListener('submit', async event => {
            event.preventDefault();
            if (submit.disabled) return;
            const payload = new FormData(form);
            async function queue() {
                if (!window.sanadQueue) return false;
                try {
                    await window.sanadQueue.save(form.action, payload);
                    status(copy('حُفظت العملية على الجهاز وتنتظر المزامنة.', 'Saved on this device, awaiting sync.'));
                    return true;
                } catch {
                    return false;
                }
            }
            if (navigator.onLine === false) {
                submit.disabled = true;
                if (await queue()) return;
                unlock();
                status(copy('الاتصال مقطوع. بقيت المدخلات في هذه الصفحة. أعد المحاولة بعد الاتصال.', 'Offline. Your input is still on this page. Retry when connected.'),true);
                return;
            }
            const fields = [...form.elements].filter(field => !field.disabled);
            fields.forEach(field => field.disabled = true);
            form.setAttribute('aria-busy','true');
            status(copy('بانتظار تأكيد الخادم…','Waiting for server confirmation…'));
            const controller = new AbortController();
            const timer = setTimeout(() => controller.abort(), 30000);
            let confirmed = false;
            try {
                const response = await fetch(form.action, {
                    method:'POST', body:payload, signal:controller.signal, redirect:'error',
                    headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest','X-Sanad-Form':'confirm'}
                });
                if (response.status === 422) {
                    const data = await response.json();
                    status(Object.values(data.errors || {}).flat().join(' ') || data.message, true);
                    return;
                }
                if ([401,403,419].includes(response.status)) {
                    status(copy('تحقق من الجلسة والصلاحيات ثم راجع السجل.', 'Check your session and permissions, then review the record.'),true);
                    return;
                }
                if (!response.ok) throw new Error();
                const result = await response.json();
                if (result.confirmed !== true) throw new Error();
                confirmed = true;
                status(copy('أكّد الخادم الحفظ.', 'Saved and confirmed by the server.'));
                if (result.next) window.location.assign(result.next);
                else window.location.reload();
            } catch {
                if (await queue()) {
                    confirmed = true;
                    return;
                }
                status(copy('لم يصل تأكيد. راجع السجل أو أعد إرسال نفس البيانات من هذه الصفحة دون تغييرها.',
                    'No confirmation. Review the record or retry with identical details on this page.'),true);
                const link = document.createElement('a');
                link.href = location.href;
                link.target = '_blank';
                link.rel = 'noopener';
                link.textContent = copy(' مراجعة السجل في صفحة جديدة',' Check in a new tab');
                feedback.append(link);
            } finally {
                clearTimeout(timer);
                fields.forEach(field => field.disabled = false);
                if (!confirmed) unlock();
                else submit.disabled = true;
            }
        });
    }
})();
