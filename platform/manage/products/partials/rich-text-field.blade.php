{{-- Shared Quill editor: converts an existing textarea to a rich-text field without changing its name. --}}
@once
    @push('styles')
        <link href="https://cdn.quilljs.com/1.3.7/quill.snow.css" rel="stylesheet">
        <style>
            .glowgirl-rich-field .ql-toolbar { border:1px solid #e2e8f0; border-radius:9px 9px 0 0; background:#f8fafc; }
            .glowgirl-rich-field .ql-container { border:1px solid #e2e8f0; border-top:0; border-radius:0 0 9px 9px; background:white; font-family:inherit; }
            .glowgirl-rich-field .ql-editor { min-height:150px; font-size:14px; line-height:1.65; }
            .glowgirl-rich-field .ql-editor h2 {font-size:1.25rem;font-weight:700}
            .glowgirl-rich-field .ql-editor h3 {font-size:1.1rem;font-weight:600}
        </style>
    @endpush
    @push('scripts')
        <script src="https://cdn.quilljs.com/1.3.7/quill.min.js"></script>
        <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof Quill === 'undefined') return;
            document.querySelectorAll('textarea[data-glowgirl-rich]').forEach(function(field) {
                const wrap = document.createElement('div');
                wrap.className = 'glowgirl-rich-field';
                field.parentNode.insertBefore(wrap, field);
                const editorEl = document.createElement('div');
                wrap.appendChild(editorEl);
                const saved = field.value || '';
                const editor = new Quill(editorEl, {
                    theme:'snow',
                    placeholder: field.dataset.placeholder || 'Write a description…',
                    modules:{ toolbar:[
                        [{header:[2,3,false]}],['bold','italic','underline','strike'],
                        [{list:'ordered'},{list:'bullet'}],['blockquote','link'],['clean']
                    ] }
                });
                if (saved) {
                    if (/<[a-z][\s\S]*>/i.test(saved)) editor.setContents(editor.clipboard.convert(saved), 'silent');
                    else editor.setText(saved, 'silent');
                }
                field.hidden = true;
                // Keep the original textarea as the submitted field, synced before validation/submission.
                const sync = function () {
                    field.value = editor.getText().trim() ? editor.root.innerHTML : '';
                    field.dispatchEvent(new Event('glowgirl-rich-updated', {bubbles:true}));
                };
                field.addEventListener('glowgirl-replace-rich-text', event => {
                    editor.clipboard.dangerouslyPasteHTML(event.detail, 'user');
                    sync();
                });
                editor.on('text-change', sync);
                if (field.form) field.form.addEventListener('submit',sync);
                sync();
            });
        });
        </script>
    @endpush
@endonce
