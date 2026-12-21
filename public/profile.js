const photo = document.querySelector('[data-avatar]');
if (photo && window.createImageBitmap && window.DataTransfer) {
    const preview = photo.form.querySelector('.photo-preview');
    const notice = photo.form.querySelector('[data-photo-status]');
    const remove = photo.form.querySelector('[name="remove_avatar"]');
    const submit = photo.form.querySelector('button');
    remove?.addEventListener('change', () => {
        if (remove.checked) {
            photo.value = '';
            photo.setCustomValidity('');
            preview.hidden = true;
            notice.textContent = '';
        }
    });
    photo.addEventListener('change', async () => {
        const original = photo.files[0];
        photo.setCustomValidity('');
        preview.hidden = true;
        notice.textContent = '';
        if (!original) return;
        if (remove) remove.checked = false;
        if (original.size > 2 * 1024 * 1024 || !['image/jpeg','image/png','image/webp'].includes(original.type)) {
            notice.textContent = uiText('اختر صورة JPG أو PNG أو WebP لا تتجاوز ٢ ميغابايت.');
            photo.setCustomValidity(notice.textContent);
            return;
        }
        submit.disabled = true;
        try {
            const bitmap = await createImageBitmap(original);
            const side = Math.min(bitmap.width, bitmap.height);
            const size = Math.min(512, side);
            preview.width = preview.height = size;
            const context = preview.getContext('2d');
            context.fillStyle = '#fff';
            context.fillRect(0, 0, size, size);
            context.drawImage(bitmap, (bitmap.width - side) / 2, (bitmap.height - side) / 2, side, side, 0, 0, size, size);
            bitmap.close();
            const blob = await new Promise(resolve => preview.toBlob(resolve, 'image/jpeg', 0.9));
            if (photo.files[0] !== original || !blob) return;
            const transfer = new DataTransfer();
            transfer.items.add(new File([blob], 'avatar.jpg', {type: 'image/jpeg'}));
            photo.files = transfer.files;
            preview.hidden = false;
            notice.textContent = uiText('معاينة الصورة بعد القص. اضغط حفظ التعديلات لاعتمادها.');
        } catch {
            notice.textContent = uiText('تعذّرت المعاينة. اختر صورة أخرى.');
            photo.setCustomValidity(notice.textContent);
        } finally { submit.disabled = false; }
    });
}

// Only acknowledge messages displayed in a visible conversation.
