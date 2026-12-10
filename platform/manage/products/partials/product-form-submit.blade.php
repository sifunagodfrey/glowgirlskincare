<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById(@json($formId));
    const errorBox = document.getElementById('productSaveErrors');
    const list = errorBox.querySelector('ul');
    let saving = false;

    function showErrors(errors) {
        list.replaceChildren(...Object.values(errors).flat().map(message => {
            const item = document.createElement('li');
            item.textContent = message;
            return item;
        }));
        for (const key of Object.keys(errors)) {
            const [field, ...parts] = key.split('.');
            const input = form.elements.namedItem(field + parts.map(part => '[' + part + ']').join(''));
            const card = input?.closest?.('.variant-card');
            if (card) {
                card.open = true;
                card.hidden = false;
            }
        }
        errorBox.hidden = false;
        errorBox.focus();
    }

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (saving) return;
        if (document.getElementById('is_variant_toggle').checked && form.querySelector('.filter-picker-row[aria-busy="true"]')) {
            showErrors({filter: 'Wait for the new filter or value to finish saving, then try again.'});
            return;
        }

        if (form.querySelector('[data-description-editor][aria-busy="true"]')) {
            showErrors({description: 'Wait for the description images to finish uploading, then save the product.'});
            return;
        }

        saving = true;
        errorBox.hidden = true;
        const submitters = Array.from(form.querySelectorAll('button[name="publish_action"]'));
        const submit = event.submitter || submitters[0];
        try {
            const body = new FormData(form);
            if (submit) body.set('publish_action', submit.value);
            submitters.forEach(button => { button.disabled = true; });
            form.setAttribute('aria-busy', 'true');
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {Accept: 'application/json'},
                body,
            });
            const result = await response.json().catch(() => ({}));
            if (response.ok && result.redirect) {
                const location = new URL(result.redirect, window.location.href);
                if (location.origin !== window.location.origin) throw new Error('Unexpected redirect');
                window.location.assign(location.href);
                return;
            }

            if (response.status === 422 && result.errors) {
                showErrors(result.errors);
            } else if (response.status === 401 || response.status === 419 || response.redirected) {
                showErrors({session: 'Your admin session may have expired. Sign in again in another tab, then retry here.'});
            } else if (response.status === 413) {
                showErrors({upload: 'The combined image uploads are too large. Reduce their size and try again.'});
            } else {
                showErrors({save: 'The product could not be saved. Your changes are still here. Please try again.'});
            }
        } catch {
            showErrors({connection: 'The save could not be confirmed. Your changes are still here.'});
        } finally {
            saving = false;
            submitters.forEach(button => { button.disabled = false; });
            form.removeAttribute('aria-busy');
        }
    });
});
</script>
