(function () {
    const selectedImage = new WeakMap();

    document.addEventListener('click', event => {
        if (event.target.tagName !== 'IMG') return;
        const editor = event.target.closest('.editor-container');
        const panel = editor?.nextElementSibling;
        if (!panel?.classList.contains('article-image-alt')) return;
        selectedImage.set(panel, event.target);
        panel.querySelector('input').value = event.target.getAttribute('alt') || '';
        panel.hidden = false;
    });

    document.addEventListener('input', event => {
        if (!event.target.matches('.article-image-alt-input')) return;
        const panel = event.target.closest('.article-image-alt');
        const image = selectedImage.get(panel);
        const editor = panel.previousElementSibling.querySelector('.ql-container');
        const quill = editor && Quill.find(editor);
        if (!image || !quill?.root.contains(image)) return;
        const blot = Quill.find(image);
        if (blot) quill.formatText(quill.getIndex(blot), 1, 'alt', event.target.value, 'user');
    });

    const manager = document.getElementById('website-articles');
    if (!manager) return;

    const modalElement = document.getElementById('website-article-modal');
    const modal = bootstrap.Modal.getOrCreateInstance(modalElement);
    const formContainer = modalElement.querySelector('[data-article-form]');
    const title = document.getElementById('website-article-modal-label');
    const rows = manager.querySelector('[data-article-rows]');
    const status = manager.querySelector('[data-article-status]');
    const heading = document.getElementById('website-articles-heading');
    const arabic = document.documentElement.lang === 'ar';
    const message = (ar, en) => arabic ? ar : en;
    let articleRequest;
    let listRequest;
    let returnFocus;
    let saved = false;
    let articleShown = false;
    let openingMedia = false;
    let mediaFocus;
    let articleScroll;

    async function loadMarkup(url, signal) {
        const response = await fetch(url, {
            signal,
            cache: 'no-store',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        if (!response.ok || response.redirected) throw new Error('Could not load articles');
        return response.text();
    }

    async function loadRows(page) {
        listRequest?.abort();
        const request = new AbortController();
        listRequest = request;
        const url = new URL(manager.dataset.listUrl, window.location.href);
        url.searchParams.set('article_page', page);
        rows.setAttribute('aria-busy', 'true');
        try {
            const html = await loadMarkup(url, request.signal);
            if (request.signal.aborted) return true;
            const focusWasInTable = rows.contains(document.activeElement);
            rows.innerHTML = html;
            manager.dataset.currentPage = page;
            if (focusWasInTable) heading.focus();
            return true;
        } catch (error) {
            return error.name === 'AbortError';
        } finally {
            if (listRequest === request) rows.removeAttribute('aria-busy');
        }
    }

    async function openArticle(trigger) {
        articleRequest?.abort();
        const request = new AbortController();
        articleRequest = request;
        returnFocus = trigger;
        saved = false;
        title.textContent = trigger.title;
        formContainer.textContent = message('جارٍ تحميل المقال…', 'Loading article…');
        modal.show();
        try {
            const html = await loadMarkup(trigger.dataset.articleFormUrl, request.signal);
            if (request.signal.aborted) return;
            formContainer.innerHTML = html;
            const form = document.getElementById('website-article-form');
            if (!form) throw new Error('Article editor is unavailable');
            $(document).trigger('crud:initialize-editors', [form]);
            if (modalElement.classList.contains('show')) form.querySelector('[name="slug"]')?.focus();
        } catch (error) {
            if (error.name !== 'AbortError') {
                formContainer.textContent = message('تعذّر تحميل المقال. أغلق النافذة وحاول مرة أخرى.', 'Could not load the article. Close the dialog and try again.');
            }
        }
    }

    async function deleteArticle(button) {
        if (button.disabled) return;
        button.disabled = true;
        try {
            const choice = await Swal.fire({
                text: message('هل تريد نقل هذه التدوينة إلى سلة المحذوفات؟', 'Move this post to the trash?'),
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: message('نقل إلى السلة', 'Move to trash'),
                cancelButtonText: message('إلغاء', 'Cancel')
            });
            if (!choice.isConfirmed) return;

            const response = await fetch(button.dataset.articleDeleteUrl, {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });
            if (!response.ok || response.redirected) throw new Error('Could not delete article');
            const result = await response.json();
            if (result.status !== true) throw new Error('Could not delete article');

            const page = Number(manager.dataset.currentPage);
            button.closest('tr').remove();
            heading.focus();
            let refreshed = await loadRows(page);
            if (refreshed && page > 1 && !rows.querySelector('[data-article-row]')) {
                refreshed = await loadRows(page - 1);
            }
            status.textContent = refreshed ? result.message : message('تم حذف المقال. تعذّر تحديث الجدول.', 'Article deleted. Could not refresh the table.');
            status.hidden = false;
        } catch (error) {
            await Swal.fire({ icon: 'error', text: message('تعذّر حذف المقال.', 'Could not delete the article.') });
        } finally {
            button.disabled = false;
        }
    }

    manager.addEventListener('click', async event => {
        const trigger = event.target.closest('[data-article-form-url]');
        if (trigger) {
            await openArticle(trigger);
            return;
        }
        const remove = event.target.closest('[data-article-delete-url]');
        if (remove) {
            await deleteArticle(remove);
            return;
        }
        const pagination = event.target.closest('[data-article-page]');
        if (!pagination) return;
        status.hidden = await loadRows(pagination.dataset.articlePage);
        if (!status.hidden) status.textContent = message('تعذّر تحديث جدول المقالات.', 'Could not refresh the articles table.');
        if (!pagination.isConnected) heading.focus();
    });

    modalElement.addEventListener('shown.bs.modal', () => {
        articleShown = true;
        if (openingMedia) return;
        if (mediaFocus) {
            mediaFocus.focus({ preventScroll: true });
            formContainer.scrollTop = articleScroll;
            mediaFocus = null;
            return;
        }
        formContainer.querySelector('[name="slug"]')?.focus();
    });
    modalElement.addEventListener('hide.bs.modal', event => {
        if (!saved && formContainer.querySelector('button[type="submit"]:disabled')) event.preventDefault();
    });
    modalElement.addEventListener('hidden.bs.modal', () => {
        articleShown = false;
        if (openingMedia) return;
        articleRequest?.abort();
        formContainer.replaceChildren();
        (returnFocus?.isConnected ? returnFocus : heading).focus();
    });

    const mediaElement = document.getElementById('mediaModal');
    if (mediaElement) {
        // Bootstrap can trap focus in only one dialog at a time.
        mediaElement.addEventListener('show.bs.modal', event => {
            if (!modalElement.classList.contains('show')) return;
            event.preventDefault();
            if (formContainer.querySelector('button[type="submit"]:disabled')) return;

            openingMedia = true;
            mediaFocus = formContainer.contains(document.activeElement)
                ? document.activeElement
                : formContainer.querySelector('[name="slug"]');
            articleScroll = formContainer.scrollTop;
            modalElement.addEventListener('hidden.bs.modal', () => {
                bootstrap.Modal.getOrCreateInstance(mediaElement).show();
            }, { once: true });
            if (articleShown) {
                modal.hide();
            } else {
                modalElement.addEventListener('shown.bs.modal', () => modal.hide(), { once: true });
            }
        });
        mediaElement.addEventListener('hidden.bs.modal', () => {
            if (!openingMedia) return;
            openingMedia = false;
            modal.show();
        });
    }

    $(modalElement).on('website-article-saved', '#website-article-form', async function (event, response) {
        saved = true;
        const page = this.dataset.mode === 'new' ? 1 : manager.dataset.currentPage;
        modal.hide();
        const refreshed = await loadRows(page);
        status.textContent = refreshed ? response.message : message('تم حفظ المقال. تعذّر تحديث الجدول.', 'Article saved. Could not refresh the table.');
        status.hidden = false;
    });
})();
