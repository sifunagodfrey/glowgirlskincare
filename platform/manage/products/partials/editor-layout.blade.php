@push('styles')
<style>
    .product-editor-layout {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        align-items: start;
        gap: 1.5rem;
    }

    .product-editor-main,
    .product-editor-sidebar {
        display: flex;
        min-width: 0;
        flex-direction: column;
        gap: 1.25rem;
    }

    .product-editor-layout > .product-editor-sidebar {
        position: static;
    }

    .product-editor-form .product-editor-card,
    .product-editor-page [data-editor-card],
    .product-editor-form #variantCards .variant-card,
    #mediaLibraryModal [data-editor-card] {
        min-width: 0;
        border-radius: 4px;
    }

    .product-editor-form .variant-card summary > span {
        min-width: 0;
        overflow-wrap: anywhere;
    }

    .product-editor-form [data-simple-stock][hidden] {
        display: none;
    }

    @media (min-width: 1024px) {
        .product-editor-layout {
            grid-template-columns: minmax(0, 1fr) minmax(16rem, 32%);
        }
    }
</style>
@endpush
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById(@json($formId));
    if (!form || form.dataset.editorLayoutReady) return;
    form.dataset.editorLayoutReady = '1';

    const sections = Array.from(form.children).filter((node) => node.tagName === 'DIV');
    const classification = sections.find((node) => node.querySelector('#category_id'));
    const media = sections.find((node) => node.querySelector('#thumbnail'));
    const publishing = sections.find((node) => node.querySelector('button[type="submit"]'));

    const layout = document.createElement('div');
    layout.className = 'product-editor-layout';
    const main = document.createElement('div');
    main.className = 'product-editor-main';
    main.setAttribute('role', 'region');
    main.setAttribute('aria-label', 'Product details and stock');
    const sidebar = document.createElement('aside');
    sidebar.className = 'product-editor-sidebar';
    sidebar.setAttribute('aria-label', 'Product media and publishing');
    layout.append(main, sidebar);
    form.appendChild(layout);

    sections.forEach((section) => {
        section.classList.add('product-editor-card');
        if ([classification, media, publishing].includes(section)) {
            sidebar.appendChild(section);
        } else {
            main.appendChild(section);
        }
    });

    // The merchandising card is a <section>, so the loop above skips it. Place it under the main fields.
    const merchandising = form.querySelector(':scope > #merchandisingCard');
    if (merchandising) main.appendChild(merchandising);

    if (classification) {
        classification.classList.remove('lg:grid-cols-3');
        classification.classList.add('grid-cols-1');
        classification.insertAdjacentHTML('afterbegin', '<div class="product-editor-card-title"><i class="fa-solid fa-layer-group"></i><span>Classification</span></div>');
    }
    if (media) {
        media.classList.remove('lg:grid-cols-2');
        media.classList.add('grid-cols-1');
        media.insertAdjacentHTML('afterbegin', '<div class="product-editor-card-title"><i class="fa-regular fa-images"></i><span>Product media</span></div>');
    }
    if (publishing) {
        publishing.classList.remove('sm:flex-row', 'sm:justify-end', 'justify-end', 'border-t', 'pt-4', 'pt-6');
        publishing.classList.add('flex-col', 'items-stretch');
        publishing.insertAdjacentHTML('afterbegin', '<div class="product-editor-card-title"><i class="fa-solid fa-paper-plane"></i><span>Publish</span></div>');
        publishing.querySelectorAll('a, button').forEach((element) => element.classList.add('w-full', 'justify-center'));
    }
});
</script>
@endpush
