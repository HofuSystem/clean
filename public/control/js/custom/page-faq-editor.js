document.querySelectorAll('.page-faq-editor').forEach(editor => {
    const ar = editor.dataset.locale === 'ar';
    const labels = {
        missing: ar ? 'أدخل الحقول المطلوبة باللغتين.' : 'Enter the required fields in both languages.',
        saved: ar ? 'تم الحفظ بنجاح.' : 'Saved successfully.',
        deleted: ar ? 'تم الحذف بنجاح.' : 'Deleted successfully.',
        failed: ar ? 'تعذّر تنفيذ الطلب. تحقق من البيانات وحاول مرة أخرى.' : 'The request failed. Check the values and try again.',
        confirmDelete: ar ? 'هل تريد حذف هذا العنصر؟' : 'Delete this item?',
    };
    const list = editor.querySelector('.page-faq-list');
    const endpoint = (pattern, id) => pattern.replace('__ID__', encodeURIComponent(id));

    editor.querySelector('.page-faq-add')?.addEventListener('click', () => {
        const entry = editor.querySelector('.page-faq-template').content.firstElementChild.cloneNode(true);
        entry.open = true;
        list.append(entry);
        if (typeof drawMediaCenters === 'function') drawMediaCenters($(entry));
        entry.querySelector('.page-faq-question')?.focus();
    });

    list.addEventListener('click', async event => {
        const button = event.target.closest('.page-faq-save, .page-faq-delete');
        if (!button) return;
        const entry = button.closest('.page-faq-entry');
        const status = entry.querySelector('.page-faq-status');
        const id = entry.dataset.id;
        const deleting = button.classList.contains('page-faq-delete');
        if (deleting && !window.confirm(labels.confirmDelete)) return;
        const data = new FormData();
        data.append('_token', editor.dataset.csrf);
        if (deleting) {
            data.append('_method', 'DELETE');
        } else {
            if (editor.dataset.staticTemplate === 'home-closing-cta') {
                for (const locale of ['ar', 'en']) {
                    const prompt = entry.querySelector(`[data-closing-contact="prompt"][data-locale="${locale}"]`).value.trim();
                    const link = entry.querySelector(`[data-closing-contact="link"][data-locale="${locale}"]`).value.trim();
                    if (!prompt || !link) { status.textContent = labels.missing; return; }
                    entry.querySelector(`[data-field="steps_text"][data-locale="${locale}"]`).value = JSON.stringify({ prompt, link });
                }
            }
            for (const locale of ['ar', 'en']) {
                for (const field of (editor.dataset.fields || '').split(',').filter(Boolean)) {
                    const value = entry.querySelector(`[data-field="${field}"][data-locale="${locale}"]`).value.trim();
                    if (!value && !(editor.dataset.optionalFields || '').split(',').includes(field)) { status.textContent = labels.missing; return; }
                    data.append(`translations[${locale}][${field}]`, value);
                }
            }
            for (const field of (editor.dataset.plainFields || '').split(',').filter(Boolean)) {
                const value = entry.querySelector(`[data-plain-field="${field}"]`).value.trim();
                if (!value && !(editor.dataset.optionalPlainFields || '').split(',').includes(field)) { status.textContent = labels.missing; return; }
                data.append(field, value);
            }
            const order = entry.querySelector('.page-faq-order')?.value;
            if (order != null && order !== '' && editor.dataset.orderKey) data.append(editor.dataset.orderKey, order);
            const active = entry.querySelector('.page-resource-active');
            if (active) data.append('is_active', active.checked ? '1' : '0');
            if (editor.dataset.staticSection) data.append('section', editor.dataset.staticSection);
            if (editor.dataset.staticTemplate) {
                data.append('template', editor.dataset.staticTemplate);
                data.append('page_id', editor.dataset.pageId);
            }
            const icon = entry.querySelector('.page-resource-icon');
            if (icon) {
                if (!icon.value.trim()) { status.textContent = labels.missing; return; }
                data.append('icon', icon.value.trim());
            }
            const avatar = entry.querySelector('.page-resource-avatar');
            if (avatar) data.append('avatar', avatar.value);
            const image = entry.querySelector('.page-resource-image');
            if (image) data.append('image', image.value);
            const rating = entry.querySelector('.page-resource-rating');
            if (rating) data.append('rating', rating.value);
            if (id) data.append('_method', 'PUT');
        }
        const url = deleting ? endpoint(editor.dataset.deleteUrl, id) : id ? endpoint(editor.dataset.editUrl, id) : editor.dataset.createUrl;
        button.disabled = true;
        status.textContent = '';
        try {
            const result = await fetch(url, { method: 'POST', body: data, headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            const response = await result.json();
            if (!result.ok || response.status === false) throw new Error('request failed');
            if (deleting) {
                if (editor.dataset.staticTemplate) document.dispatchEvent(new CustomEvent('page-hero-item-change', { detail: { deletedId: id } }));
                entry.remove();
                const message = document.createElement('p');
                message.setAttribute('role', 'status');
                message.textContent = labels.deleted;
                list.prepend(message);
            } else {
                entry.dataset.id = response.entity.id;
                if (editor.dataset.staticTemplate) document.dispatchEvent(new CustomEvent('page-hero-item-change', { detail: { entity: response.entity } }));
                if (editor.dataset.summaryField) {
                    const summaryInput = entry.querySelector(`[data-field="${editor.dataset.summaryField}"][data-locale="${ar ? 'ar' : 'en'}"]`) || entry.querySelector(`[data-plain-field="${editor.dataset.summaryField}"]`);
                    entry.querySelector('.page-faq-summary').textContent = summaryInput.value;
                }
                const deleteButton = entry.querySelector('.page-faq-delete');
                if (deleteButton) deleteButton.hidden = false;
                if (editor.dataset.canEdit !== '1') button.remove();
                status.textContent = labels.saved;
            }
        } catch (_) {
            status.textContent = labels.failed;
        } finally {
            button.disabled = false;
        }
    });
});
