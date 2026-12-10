<div class="space-y-2" data-description-editor>
    <label id="detailedDescriptionLabel" class="block text-sm font-medium text-text" for="detailed_description">Detailed Description</label>
    <p id="descriptionImageHelp" class="text-xs text-muted" hidden>Click a picture or video and drag its corner to resize it. Paste or drop media to insert it.</p>
    <div class="description-editor-frame" hidden>
        <div class="mb-2 flex flex-wrap gap-2">
            <button type="button" data-description-video-upload class="rounded-lg border border-border px-3 py-1.5 text-xs font-semibold">Upload video</button>
            <button type="button" data-description-select-video class="rounded-lg border border-border px-3 py-1.5 text-xs font-semibold">Select video to resize</button>
            <button type="button" data-description-alt class="rounded-lg border border-border px-3 py-1.5 text-xs font-semibold">Edit selected image alt</button>
        </div>
        <div id="detailed_description_editor"></div>
        <div class="description-image-outline" hidden>
            <button type="button" aria-label="Resize media. Use left and right arrow keys to change the width."></button>
        </div>
    </div>
    <textarea id="detailed_description" name="detailed_description" rows="6"
        class="w-full rounded-[4px] border border-border bg-background px-4 py-3 text-sm">{{ old('detailed_description', $product->detailed_description ?? '') }}</textarea>
    <div class="flex justify-between gap-3">
        <p class="text-xs text-muted" data-description-status role="status"></p>
        <p class="text-xs text-muted" data-description-word-count></p>
    </div>
    @error('detailed_description')<p class="text-sm text-red-500">{{ $message }}</p>@enderror
</div>

@push('styles')
<style>
    .description-editor-frame { position: relative; min-width: 0; }
    .description-editor-frame .ql-toolbar.ql-snow { border-radius: 4px 4px 0 0; }
    .description-editor-frame .ql-container.ql-snow { border-radius: 0 0 4px 4px; }
    .description-editor-frame .ql-editor { min-height: 220px; font-size: .875rem; }
    .description-editor-frame .ql-editor img, .description-editor-frame .ql-editor video { max-width: 100%; height: auto; }
    .description-editor-frame .ql-editor iframe { max-width: 100%; }
    .description-image-outline {
        position: absolute;
        z-index: 2;
        box-sizing: border-box;
        border: 2px solid var(--primary-color, #5142a6);
        pointer-events: none;
    }
    .description-image-outline button {
        position: absolute;
        right: -1px;
        bottom: -1px;
        width: 22px;
        height: 22px;
        border: 2px solid white;
        border-radius: 4px;
        background: var(--primary-color, #5142a6);
        cursor: nwse-resize;
        pointer-events: auto;
        touch-action: none;
    }
    .description-image-outline button::after {
        content: '↘';
        color: white;
    }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const panel = document.querySelector('[data-description-editor]');
    const frame = panel.querySelector('.description-editor-frame');
    const field = panel.querySelector('textarea');
    const status = panel.querySelector('[data-description-status]');
    const wordCount = panel.querySelector('[data-description-word-count]');
    const form = field.form;
    if (typeof Quill === 'undefined') return;

    const uploadUrl = {{ \Illuminate\Support\Js::from(route('manage.products.uploadMedia')) }};
    const mediaBase = new URL({{ \Illuminate\Support\Js::from(asset('uploads/products/images/')) }});
    const storefrontUrl = {{ \Illuminate\Support\Js::from(config('app.url')) }};
    const mediaOrigins = new Set([window.location.origin, mediaBase.origin, new URL(storefrontUrl, window.location.origin).origin]);
    const BlockEmbed = Quill.import('blots/block/embed');
    class UploadedVideo extends BlockEmbed {
        static create(value) {
            const node = super.create();
            const source = uploadedVideo(value);
            if (source) node.setAttribute('src', source);
            node.setAttribute('controls', '');
            node.setAttribute('preload', 'metadata');
            return node;
        }
        static value(node) { return node.getAttribute('src'); }
        static formats(node) { return node.hasAttribute('width') ? {width: node.getAttribute('width')} : {}; }
        format(name, value) {
            if (name === 'width' && /^[0-9]{1,4}$/.test(value)) this.domNode.setAttribute('width', value);
            else super.format(name, value);
        }
    }
    UploadedVideo.blotName = 'uploadedVideo';
    UploadedVideo.tagName = 'VIDEO';
    Quill.register(UploadedVideo, true);

    function uploadedVideo(value) {
        try {
            const url = new URL(value, window.location.origin);
            if (mediaOrigins.has(url.origin) && /\/uploads\/products\/images\/[a-z0-9_%.-]+\.(mp4|webm|ogg)$/i.test(url.pathname)) return url.origin === window.location.origin ? url.pathname : url.href;
        } catch {}
        return null;
    }

    function embedUrl(value) {
        try {
            const url = new URL(value);
            if (url.protocol !== 'https:') return null;
            let id;
            if (['youtube.com','www.youtube.com','www.youtube-nocookie.com','youtu.be'].includes(url.hostname)) {
                id = url.searchParams.get('v') || url.pathname.split('/').filter(Boolean).pop();
                return /^[\w-]{11}$/.test(id || '') ? 'https://www.youtube-nocookie.com/embed/' + id : null;
            }
            if (['vimeo.com','www.vimeo.com','player.vimeo.com'].includes(url.hostname)) {
                id = url.pathname.split('/').filter(Boolean).pop();
                return /^[0-9]{1,15}$/.test(id || '') ? 'https://player.vimeo.com/video/' + id : null;
            }
        } catch {}
        return null;
    }

    function chooseVideoLink() {
        const value = window.prompt('Paste a YouTube or Vimeo video link.');
        if (!value) return;
        const embed = embedUrl(value);
        if (!embed) { status.textContent = 'Use a supported YouTube or Vimeo link.'; return; }
        quill.insertEmbed(quill.getSelection()?.index ?? quill.getLength() - 1, 'video', embed, 'user');
    }

    const quill = new Quill('#detailed_description_editor', {
        theme: 'snow',
        modules: {
            toolbar: {
                container: [
                    ['bold', 'italic', 'underline', 'strike'],
                    [{list: 'ordered'}, {list: 'bullet'}],
                    [{header: [1, 2, 3, 4, false]}],
                    ['link', 'image', 'video'],
                    ['clean'],
                ],
                handlers: {image: chooseImages, video: chooseVideoLink},
            },
        },
        placeholder: 'Write a detailed product description…',
    });

    frame.hidden = false;
    panel.querySelector('#descriptionImageHelp').hidden = false;
    field.hidden = true;
    field.addEventListener('glowgirl-replace-rich-text', event => {
        quill.clipboard.dangerouslyPasteHTML(event.detail, 'user');
        sync();
    });
    quill.root.setAttribute('aria-labelledby', 'detailedDescriptionLabel');
    quill.root.setAttribute('aria-describedby', 'descriptionImageHelp');
    if (field.value) quill.setContents(quill.clipboard.convert(field.value), 'silent');

    const outline = frame.querySelector('.description-image-outline');
    const handle = outline.querySelector('button');
    let image = null;
    let drag = null;
    let upload = null;

    function sync() {
        field.value = quill.root.innerHTML;
        const words = quill.getText().trim().split(/\s+/).filter(Boolean).length;
        wordCount.textContent = words + ' words';
    }

    function positionOutline(width) {
        if (!image || !quill.root.contains(image)) {
            image = null;
            outline.hidden = true;
            return;
        }

        const imageRect = image.getBoundingClientRect();
        const frameRect = frame.getBoundingClientRect();
        if (!imageRect.width || !imageRect.height) {
            outline.hidden = true;
            return;
        }
        const previewWidth = width ?? imageRect.width;
        Object.assign(outline.style, {
            left: (imageRect.left - frameRect.left) + 'px',
            top: (imageRect.top - frameRect.top) + 'px',
            width: previewWidth + 'px',
            height: (imageRect.height * previewWidth / imageRect.width) + 'px',
        });
        outline.hidden = false;
    }

    function boundWidth(width) {
        const style = getComputedStyle(quill.root);
        const available = Math.floor(quill.root.clientWidth - parseFloat(style.paddingLeft) - parseFloat(style.paddingRight));
        return Math.round(Math.min(Math.max(32, width), Math.max(1, available)));
    }

    function resizeImage(width) {
        if (!image || !quill.root.contains(image)) return;
        const previous = image.getBoundingClientRect();
        const next = boundWidth(width);
        if (image.tagName === 'IFRAME' && previous.width) image.setAttribute('height', String(Math.round(previous.height * next / previous.width)));
        else image.removeAttribute('height');
        image.setAttribute('width', String(next));
        quill.update('user');
        sync();
        positionOutline();
    }

    document.addEventListener('pointerdown', event => {
        if (outline.contains(event.target) || drag || event.target.closest?.('[data-description-alt], [data-description-select-video]')) return;
        image = event.target.matches?.('img, video, iframe') && quill.root.contains(event.target) ? event.target : null;
        positionOutline();
    });
    quill.root.addEventListener('load', () => positionOutline(), true);
    window.addEventListener('resize', () => positionOutline());
    if (typeof ResizeObserver !== 'undefined') {
        new ResizeObserver(() => {
            if (!drag) positionOutline();
        }).observe(frame);
    }

    handle.addEventListener('pointerdown', event => {
        if (!image || event.button !== 0) return;
        event.preventDefault();
        drag = {pointerId: event.pointerId, x: event.clientX, width: image.getBoundingClientRect().width};
        handle.setPointerCapture(event.pointerId);
        handle.focus({preventScroll: true});
    });
    handle.addEventListener('pointermove', event => {
        if (drag?.pointerId === event.pointerId) {
            positionOutline(boundWidth(drag.width + event.clientX - drag.x));
        }
    });
    handle.addEventListener('pointerup', event => {
        if (drag?.pointerId !== event.pointerId) return;
        const change = event.clientX - drag.x;
        const width = drag.width + change;
        drag = null;
        if (change) resizeImage(width);
        else positionOutline();
    });
    handle.addEventListener('lostpointercapture', () => {
        drag = null;
        positionOutline();
    });
    handle.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            quill.focus();
            image = null;
            positionOutline();
        }
        if (image && (event.key === 'ArrowLeft' || event.key === 'ArrowRight')) {
            event.preventDefault();
            const step = event.key === 'ArrowLeft' ? -16 : 16;
            resizeImage(image.getBoundingClientRect().width + step);
        }
    });

    panel.querySelector('[data-description-video-upload]').addEventListener('click', () => {
        const index = quill.getSelection()?.index ?? quill.getLength() - 1;
        const chooser = document.createElement('input');
        chooser.type = 'file';
        chooser.accept = 'video/mp4,video/webm,video/ogg,.mp4,.webm,.ogg';
        chooser.addEventListener('change', () => uploadMedia(Array.from(chooser.files), index));
        chooser.click();
    });
    panel.querySelector('[data-description-select-video]').addEventListener('click', () => {
        const videos = [...quill.root.querySelectorAll('iframe, video')];
        if (!videos.length) {
            status.textContent = 'Add a video first.';
            return;
        }
        image = videos[(videos.indexOf(image) + 1) % videos.length];
        image.scrollIntoView({block: 'nearest'});
        positionOutline();
        handle.focus({preventScroll: true});
    });
    panel.querySelector('[data-description-alt]').addEventListener('click', () => {
        if (!image || image.tagName !== 'IMG') {
            status.textContent = 'Select an image first.';
            return;
        }
        const value = window.prompt('Describe this image for a screen reader.', image.getAttribute('alt') || '');
        if (value === null) return;
        image.setAttribute('alt', value.slice(0, 255));
        quill.update('user');
        sync();
    });

    function chooseImages() {
        const index = quill.getSelection()?.index ?? quill.getLength() - 1;
        const chooser = document.createElement('input');
        chooser.type = 'file';
        chooser.accept = 'image/jpeg,image/png,image/webp,image/gif,image/avif,.avif';
        chooser.multiple = true;
        chooser.addEventListener('change', () => uploadMedia(Array.from(chooser.files), index));
        chooser.click();
    }

    function mediaFiles(files) {
        return Array.from(files).filter(file => ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/avif'].includes(file.type)
            || /\.(jpe?g|png|webp|gif|avif|mp4|webm|ogg)$/i.test(file.name)
            || ['video/mp4','video/webm','video/ogg'].includes(file.type));
    }

    function dropIndex(event) {
        const range = document.caretRangeFromPoint?.(event.clientX, event.clientY);
        if (range && quill.root.contains(range.startContainer)) {
            const selection = document.getSelection();
            selection.removeAllRanges();
            selection.addRange(range);
        }
        return quill.getSelection()?.index ?? quill.getLength() - 1;
    }

    async function uploadMedia(files, index) {
        if (!files.length || upload) return;

        upload = {index};
        panel.setAttribute('aria-busy', 'true');
        status.textContent = 'Uploading media…';
        let failed = 0;
        try {
            for (const file of files) {
                const body = new FormData();
                body.append('file', file);
                body.append('_token', form.elements.namedItem('_token').value);
                try {
                    const response = await fetch(uploadUrl, {method: 'POST', headers: {Accept: 'application/json'}, body});
                    const result = await response.json();
                    if (!response.ok || !result.url) throw new Error('Upload failed');

                    const index = Math.min(upload.index, quill.getLength() - 1);
                    const video = uploadedVideo(result.url);
                    quill.insertEmbed(index, video ? 'uploadedVideo' : 'image', video || result.url, 'user');
                    upload.index = index + 1;
                } catch {
                    ++failed;
                }
            }
            status.textContent = failed ? failed + ' media upload(s) failed. Check the file type and size and try again.' : '';
        } finally {
            upload = null;
            panel.removeAttribute('aria-busy');
        }
    }

    quill.root.addEventListener('paste', event => {
        const files = mediaFiles(event.clipboardData?.files ?? []);
        const index = quill.getSelection()?.index ?? quill.getLength() - 1;
        const embed = !files.length ? embedUrl((event.clipboardData?.getData('text/plain') || '').trim()) : null;
        if (!files.length && !embed) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        if (embed) quill.insertEmbed(index, 'video', embed, 'user');
        else uploadMedia(files, index);
    }, true);
    quill.root.addEventListener('dragover', event => {
        if (event.dataTransfer?.types.includes('Files')) event.preventDefault();
    });
    quill.root.addEventListener('drop', event => {
        if (!event.dataTransfer?.files.length) return;
        event.preventDefault();
        uploadMedia(mediaFiles(event.dataTransfer.files), dropIndex(event));
    });
    quill.on('text-change', delta => {
        if (upload) upload.index = delta.transformPosition(upload.index, true);
        sync();
        if (!drag) positionOutline();
    });
    form.addEventListener('submit', sync);
    sync();
});
</script>
@endpush
