<script>
function syncProductPricing(isVariant) {
    document.getElementById('variantSection').classList.toggle('hidden', !isVariant);
    document.getElementById('variantFields').disabled = !isVariant;
    document.querySelectorAll('[data-simple-pricing], [data-simple-stock]').forEach(section => {
        section.hidden = isVariant;
        section.querySelectorAll('input').forEach(input => { input.disabled = isVariant; });
    });
    document.getElementById('selling_price').required = !isVariant;
}

function filterVariantCards(value) {
    const term = value.trim().toLowerCase();
    document.querySelectorAll('#variantCards .variant-card').forEach(card => {
        const sku = card.querySelector('input[name$="[sku]"]').value;
        card.hidden = ![card.dataset.label, sku].join(' ').toLowerCase().includes(term);
    });
}

function renderVariantCards() {
    const table = document.getElementById('variantsTable');
    let host = document.getElementById('variantCards');
    if (!host) {
        host = document.createElement('div');
        host.id = 'variantCards';
        table.insertAdjacentElement('afterend', host);
    }

    const labels = ['SKU', 'Cost Price (KSh)', 'Selling Price (KSh)', 'Lowest Price (KSh)', 'Strike-through Price (KSh)', 'Stock quantity', 'Variant Image'];
    for (const row of document.querySelectorAll('#variantRows tr')) {
        const card = document.createElement('details');
        card.className = 'variant-card';
        card.dataset.code = row.dataset.code;
        card.dataset.label = row.dataset.label;

        const summary = document.createElement('summary');
        const name = document.createElement('span');
        name.textContent = card.dataset.label;
        summary.append(name);

        const fields = document.createElement('div');
        fields.className = 'variant-fields';
        fields.append(row.cells[0].querySelector('input[type="hidden"]'));
        Array.from(row.cells).slice(1).forEach((cell, index) => {
            const field = document.createElement('div');
            field.className = 'variant-field';
            const input = cell.querySelector('input');
            input.id = input.name.replace(/\W/g, '-');
            const label = document.createElement('label');
            label.htmlFor = input.id;
            label.textContent = labels[index];
            if (input.required) {
                const star = document.createElement('span');
                star.className = 'text-red-500';
                star.textContent = ' *';
                label.append(star);
            }
            field.append(label, ...cell.childNodes);
            fields.append(field);
        });
        card.append(summary, fields);
        host.append(card);
        row.remove();
    }
    table.classList.add('hidden');
    filterVariantCards(document.getElementById('variantSearch').value);
}

function generateProductVariants(buildSku, selectedCodes = null) {
    if (document.querySelector('.filter-picker-row[aria-busy="true"]')) {
        alert('Wait for the new filter or value to finish saving.');
        return;
    }
    const attributes = Array.from(document.querySelectorAll('#attributesContainer .attribute-group'), row => ({
        picker: row.querySelector('.filter-kind'),
        name: row.querySelector('input[name$="[name]"]').value,
        values: row.querySelector('input[name$="[values]"]').value.split(',').filter(Boolean),
    }));

    for (const {picker, values} of attributes) {
        if (picker && !picker.reportValidity()) return;
        if (!values.length) {
            alert('Select at least one value for each filter.');
            return;
        }
    }
    if (!attributes.length || new Set(attributes.map(attribute => attribute.name)).size !== attributes.length) {
        alert('Select at least one filter and use each filter only once.');
        return;
    }

    const planned = selectedCodes
        ? Array.from(selectedCodes, code => code.split(' / '))
        : attributes.reduce((rows, {values}) =>
        rows.flatMap(row => values.map(value => [...row, value])), [[]]);
    const existing = new Map(Array.from(document.querySelectorAll('#variantCards .variant-card'),
        card => [card.dataset.code, card]));
    const tbody = document.getElementById('variantRows');
    document.getElementById('variantCards').replaceChildren();

    const fields = [
        ['sku', 'text', 'SKU'],
        ['cost_price', 'number', 'Cost'],
        ['selling_price', 'number', 'Selling'],
        ['min_price', 'number', 'Lowest'],
        ['strikethrough_price', 'number', 'Strike-through'],
        ['stock', 'number', '0'],
        ['image', 'file', ''],
    ];
    planned.forEach((values, index) => {
        const code = values.join(' / ');
        const label = values.map((value, position) => {
            const name = attributes[position].name;
            return name.toLowerCase() === 'memory' ? name + ' ' + value : value + ' ' + name;
        }).join(' / ');
        const previous = existing.get(code);
        const row = tbody.insertRow();
        row.dataset.code = code;
        row.dataset.label = label;
        const codeInput = document.createElement('input');
        codeInput.type = 'hidden';
        codeInput.name = `variants[${index}][variant_code]`;
        codeInput.value = code;
        row.insertCell().append(codeInput);

        for (const [field, type, placeholder] of fields) {
            const prior = previous?.querySelector(`input[name$="[${field}]"]`);
            const input = prior || document.createElement('input');
            const cell = row.insertCell();
            input.name = `variants[${index}][${field}]`;
            if (!prior) {
                input.type = type;
                input.placeholder = placeholder;
                if (field === 'sku') input.value = buildSku(code);
                if (type === 'number') {
                    input.min = '0';
                    input.step = field === 'stock' ? '1' : '0.01';
                }
                if (field === 'stock') {
                    input.value = '0';
                    input.max = '2147483647';
                }
                if (type === 'file') input.accept = 'image/jpeg,image/png,image/webp,image/avif,.avif';
            }
            input.required = field === 'selling_price';
            if (type === 'file' && prior) cell.append(...prior.parentElement.querySelectorAll('img'));
            cell.append(input);
            if (field === 'stock' && prior) {
                const original = previous.querySelector('input[name$="[stock_before]"]');
                if (original) {
                    original.name = `variants[${index}][stock_before]`;
                    cell.append(original);
                }
            }
        }
    });
    renderVariantCards();
}

document.addEventListener('DOMContentLoaded', renderVariantCards);
document.addEventListener('invalid', event => {
    const card = event.target.closest?.('.variant-card');
    if (card) {
        card.open = true;
        card.hidden = false;
    }
}, true);
</script>
