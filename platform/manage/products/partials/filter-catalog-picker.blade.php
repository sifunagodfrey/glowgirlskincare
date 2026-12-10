@php
    $catalogGroups = \Illuminate\Support\Facades\DB::table('su_filter_groups')->where('name', '!=', 'Price')->orderBy('sort_order')->orderBy('name')->get();
    $catalogOptions = \Illuminate\Support\Facades\DB::table('su_filter_options')->orderBy('sort_order')->get()->groupBy('filter_group_id');
    $catalogData = $catalogGroups->map(fn ($group) => [
        'name' => $group->name,
        'options' => $catalogOptions->get($group->id, collect())->pluck('value')->all(),
        'option_url' => route('manage.products.filters.option', $group->id),
    ])->values();
@endphp
<template id="variantFilterPicker">
    <div class="filter-picker-row col-span-full grid gap-3 sm:grid-cols-2">
        <div class="space-y-2">
            <label class="block text-xs text-muted">Filter type <span class="text-red-500">*</span></label>
            <input type="search" autocomplete="off" placeholder="Search filters…" class="filter-kind w-full rounded-lg border border-border p-2">
            <div class="filter-group-results space-y-1" aria-label="Matching filters" hidden></div>
            <button type="button" class="filter-add-group rounded-lg border border-border px-3 py-2 text-xs font-semibold text-primary" hidden>Add filter</button>
        </div>
        <div class="space-y-2">
            <label class="block text-xs text-muted">Search available values <span class="text-red-500">*</span></label>
            <input type="search" placeholder="Search values…" class="filter-search w-full rounded-lg border border-border p-2">
            <div class="filter-choices space-y-1"></div>
            <button type="button" class="filter-add-value rounded-lg border border-border px-3 py-2 text-xs font-semibold text-primary" hidden>Add value</button>
        </div>
        <p class="filter-status col-span-full text-xs text-muted" aria-live="polite" hidden></p>
    </div>
</template>
<script>
(() => {
    const container = document.getElementById('attributesContainer');
    const form = container.closest('form');
    const catalog = {{ \Illuminate\Support\Js::from($catalogData) }};
    // Use the same application base path as the main product form.
    const groupUrl = {{ \Illuminate\Support\Js::from(route('manage.products.filters.group')) }};
    const sessionUrl = {{ \Illuminate\Support\Js::from(route('manage.products.filters.session')) }};
    const template = document.getElementById('variantFilterPicker');
    const normalize = value => value.normalize('NFKC').trim().replace(/\s+/g, ' ').toLowerCase();
    const suggestionLimit = 5;
    const jsonHeaders = {Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest'};

    function findGroup(name) {
        return catalog.find(group => normalize(group.name) === normalize(name));
    }

    function matchingGroups(name) {
        const term = normalize(name);
        return catalog.filter(group => normalize(group.name).includes(term));
    }

    async function createEntry(url, data) {
        const token = form.elements.namedItem('_token');
        const send = () => fetch(url, {
            method: 'POST',
            headers: jsonHeaders,
            body: new URLSearchParams({...data, _token: token.value}),
        });

        let response = await send();
        if (response.status === 419) {
            const session = await fetch(sessionUrl, {headers: jsonHeaders, cache: 'no-store'});
            const sessionData = await session.json().catch(() => ({}));
            if (session.ok && !session.redirected && sessionData.token) {
                token.value = sessionData.token;
                response = await send();
            }
        }

        const result = await response.json().catch(() => ({}));
        const isGroup = Object.hasOwn(data, 'name');
        if (response.ok && !response.redirected && (isGroup
            ? typeof result.name === 'string' && Array.isArray(result.options) && typeof result.option_url === 'string'
            : typeof result.value === 'string')) {
            return result;
        }

        if (response.status === 422) {
            throw new Error(Object.values(result.errors || {}).flat()[0] || 'Check the entered name and try again.');
        }
        if (response.status === 401 || response.status === 419 || (response.redirected && /\/login(?:[/?#]|$)/.test(response.url))) {
            throw new Error('Your admin session expired. Sign in again in another tab, then retry here.');
        }
        if (response.status === 403) throw new Error('You do not have permission to add this filter or value.');
        if (response.status === 404) throw new Error('The filter or save route was not found (HTTP 404). Check the deployed files and route cache.');
        if (response.status >= 500) throw new Error('The server could not save this entry (HTTP ' + response.status + '). Check the Laravel log.');
        throw new Error('The server returned an unexpected response. Check that the filter controller and view are from the same update.');
    }

    function enhance(row) {
        const name = row.querySelector('input[name$="[name]"]:not([type="hidden"])');
        const values = row.querySelector('input[name$="[values]"]');
        if (!name || !values) return;

        name.type = values.type = 'hidden';
        name.parentElement.hidden = values.parentElement.hidden = true;
        const panel = template.content.firstElementChild.cloneNode(true);
        row.prepend(panel);
        const kind = panel.querySelector('.filter-kind');
        const search = panel.querySelector('.filter-search');
        const choices = panel.querySelector('.filter-choices');
        const results = panel.querySelector('.filter-group-results');
        const addGroup = panel.querySelector('.filter-add-group');
        const addValue = panel.querySelector('.filter-add-value');
        const status = panel.querySelector('.filter-status');
        const index = name.name.match(/\d+/)[0];
        kind.id = 'variant-filter-' + index;
        search.id = 'variant-values-' + index;
        results.id = 'variant-filter-results-' + index;
        kind.setAttribute('aria-controls', results.id);
        panel.querySelectorAll('label')[0].htmlFor = kind.id;
        panel.querySelectorAll('label')[1].htmlFor = search.id;

        const originalName = name.value.trim();
        const originalValues = values.value.split(',').map(value => value.trim()).filter(Boolean);
        let selected = [...originalValues];
        let busy = false;
        let searching = false;
        let filterQuery = '';
        let suggestingValues = false;
        kind.value = originalName;
        values.value = selected.join(',');

        function groupForRow() {
            return findGroup(kind.value) || (originalName && kind.value.trim() === originalName
                ? {name: originalName, options: []}
                : null);
        }

        function showStatus(message) {
            status.textContent = message;
            status.hidden = !message;
        }

        function draw() {
            const groupTerm = normalize(filterQuery);
            const groupMatches = searching ? matchingGroups(groupTerm) : [];
            results.hidden = !searching;
            results.replaceChildren();
            if (!results.hidden) {
                for (const match of groupMatches.slice(0, suggestionLimit)) {
                    const choice = document.createElement('button');
                    choice.type = 'button';
                    choice.className = 'block w-full rounded px-2 py-1 text-left text-sm hover:bg-background focus:bg-background';
                    choice.textContent = match.name;
                    choice.disabled = busy;
                    choice.addEventListener('click', () => {
                        selectGroup(match);
                        search.focus();
                    });
                    results.append(choice);
                }
                if (!groupMatches.length) {
                    const empty = document.createElement('p');
                    empty.className = 'text-xs text-muted';
                    empty.textContent = 'No matching filters.';
                    results.append(empty);
                }
            }
            const group = groupForRow();
            const term = normalize(search.value);
            const options = [...new Set([
                ...(group?.options ?? []),
                ...(group?.name === originalName ? originalValues : []),
            ])];

            kind.required = true;
            kind.setCustomValidity(!group && kind.value.trim() ? 'Choose a listed filter or add it first.' : '');
            search.disabled = !group;
            const valueMatches = options.filter(value => normalize(value).includes(term));
            const displayedValues = term
                ? valueMatches.slice(0, suggestionLimit)
                : [...selected, ...(suggestingValues ? valueMatches.filter(value => !selected.includes(value)).slice(0, suggestionLimit) : [])];
            addGroup.hidden = !searching || !groupTerm || groupMatches.length > 0;
            addGroup.disabled = busy;
            addGroup.textContent = 'Add filter “' + kind.value.trim() + '”';
            addValue.hidden = !suggestingValues || !group?.option_url || !term || valueMatches.length > 0;
            addValue.disabled = busy;
            addValue.textContent = 'Add value “' + search.value.trim() + '”';
            choices.replaceChildren();

            if (!group) return;
            for (const value of displayedValues) {
                const label = document.createElement('label');
                label.className = 'flex items-center gap-2 text-sm';
                const box = document.createElement('input');
                box.type = 'checkbox';
                box.checked = selected.includes(value);
                box.addEventListener('change', () => {
                    selected = box.checked ? [...selected, value] : selected.filter(item => item !== value);
                    values.value = selected.join(',');
                    if (!term && !suggestingValues) {
                        draw();
                        search.focus();
                    }
                });
                label.append(box, document.createTextNode(value));
                choices.append(label);
            }
            if (!choices.childElementCount) {
                const empty = document.createElement('p');
                empty.className = 'text-xs text-muted';
                empty.textContent = term ? 'No matching values.' : 'Search to add values.';
                choices.append(empty);
            }
        }

        function selectGroup(group) {
            searching = false;
            filterQuery = '';
            if (name.value !== group.name) selected = [];
            name.value = kind.value = group.name;
            values.value = selected.join(',');
            search.value = '';
            draw();
        }

        kind.addEventListener('focus', () => {
            searching = true;
            filterQuery = '';
            draw();
        });
        kind.parentElement.addEventListener('focusout', event => {
            if (!kind.parentElement.contains(event.relatedTarget) && !busy) {
                searching = false;
                draw();
            }
        });
        kind.addEventListener('input', () => {
            const query = kind.value;
            const group = groupForRow();
            if (group && group.name !== name.value) selectGroup(group);
            searching = true;
            filterQuery = query;
            showStatus('');
            draw();
        });
        // Keep the suggestions open when clicking the text of a checkbox label.
        choices.addEventListener('mousedown', event => {
            if (event.target.closest('label')) event.preventDefault();
        });
        search.addEventListener('focus', () => {
            suggestingValues = true;
            draw();
        });
        search.parentElement.addEventListener('focusout', event => {
            if (!search.parentElement.contains(event.relatedTarget) && !busy) {
                suggestingValues = false;
                search.value = '';
                draw();
            }
        });
        search.addEventListener('input', () => {
            suggestingValues = true;
            showStatus('');
            draw();
        });
        kind.addEventListener('keydown', event => {
            if (event.key === 'Enter') {
                event.preventDefault();
                const matches = matchingGroups(kind.value);
                const group = findGroup(kind.value) || (normalize(kind.value) && matches.length === 1 ? matches[0] : null);
                if (group) {
                    selectGroup(group);
                    search.focus();
                }
            }
            if (event.key === 'Escape') {
                searching = false;
                draw();
            }
        });
        search.addEventListener('keydown', event => {
            if (event.key === 'Enter') event.preventDefault();
            if (event.key === 'Escape') {
                suggestingValues = false;
                search.value = '';
                draw();
            }
        });
        panel.addEventListener('variant-catalog-updated', draw);

        async function add(url, data, apply) {
            busy = true;
            panel.setAttribute('aria-busy', 'true');
            kind.readOnly = search.readOnly = true;
            showStatus('Adding…');
            draw();
            try {
                apply(await createEntry(url, data));
                container.querySelectorAll('.filter-picker-row').forEach(picker => {
                    picker.dispatchEvent(new Event('variant-catalog-updated'));
                });
            } catch (error) {
                showStatus(error instanceof TypeError ? 'The connection failed. Check the filter list before trying again.' : error.message);
            } finally {
                busy = false;
                panel.removeAttribute('aria-busy');
                kind.readOnly = search.readOnly = false;
                draw();
            }
        }

        addGroup.addEventListener('click', () => add(groupUrl, {name: kind.value.trim()}, result => {
            const known = findGroup(result.name);
            if (known) Object.assign(known, result);
            else catalog.push(result);
            selectGroup(result);
            showStatus(result.created === false ? 'Existing filter selected.' : 'Filter added. Search or enter a value to add it.');
            search.focus();
        }));
        addValue.addEventListener('click', () => {
            const group = groupForRow();
            add(group.option_url, {value: search.value.trim()}, result => {
                if (!group.options.includes(result.value)) group.options.push(result.value);
                selected = [...new Set([...selected, result.value])];
                values.value = selected.join(',');
                search.value = '';
                showStatus(result.created === false ? 'Existing value selected.' : 'Value added and selected.');
            });
        });
        draw();
    }

    container.querySelectorAll('.attribute-group').forEach(enhance);
    new MutationObserver(records => {
        for (const record of records) {
            for (const node of record.addedNodes) {
                if (node instanceof HTMLElement && node.matches('.attribute-group')) enhance(node);
            }
        }
    }).observe(container, {childList: true});
})();
</script>
