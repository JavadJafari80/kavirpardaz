window.KpRichEditor = window.KpRichEditor || {
    booted: false,
    instances: {},

    ensureTinyMce() {
        return typeof window.tinymce !== 'undefined';
    },

    destroy(id) {
        if (!this.ensureTinyMce()) {
            return;
        }

        const existing = window.tinymce.get(id);
        if (existing) {
            existing.remove();
        }

        delete this.instances[id];
    },

    mount(root) {
        if (!root || !this.ensureTinyMce()) {
            return;
        }

        const id = root.dataset.editorId;
        const model = root.dataset.model || 'description';
        const textarea = document.getElementById(id);

        if (!id || !textarea) {
            return;
        }

        this.destroy(id);

        window.tinymce.init({
            selector: '#' + CSS.escape(id),
            license_key: 'gpl',
            directionality: 'rtl',
            language: 'fa',
            height: 420,
            menubar: 'file edit view insert format tools table',
            branding: false,
            promotion: false,
            convert_urls: false,
            relative_urls: false,
            remove_script_host: false,
            entity_encoding: 'raw',
            plugins: [
                'advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview',
                'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
                'insertdatetime', 'media', 'table', 'wordcount', 'directionality',
                'emoticons', 'codesample', 'pagebreak', 'nonbreaking', 'quickbars'
            ].join(' '),
            toolbar: [
                'undo redo | blocks fontfamily fontsize | bold italic underline strikethrough | forecolor backcolor',
                'alignright aligncenter alignleft alignjustify | bullist numlist outdent indent | ltr rtl',
                'link image media table | blockquote hr charmap emoticons | removeformat code fullscreen preview'
            ].join(' | '),
            toolbar_mode: 'sliding',
            font_family_formats: [
                'وزیرمتن=Vazirmatn,Tahoma,sans-serif',
                'تاهوما=Tahoma,Arial,sans-serif',
                'Arial=Arial,Helvetica,sans-serif',
                'Georgia=Georgia,serif',
                'Courier New=Courier New,monospace'
            ].join('; '),
            font_size_formats: '12px 14px 16px 18px 20px 24px 28px 32px',
            block_formats: 'پاراگراف=p; عنوان ۱=h1; عنوان ۲=h2; عنوان ۳=h3; عنوان ۴=h4; نقل‌قول=blockquote; پیش‌فرمت=pre',
            image_title: true,
            image_description: false,
            image_dimensions: true,
            automatic_uploads: Boolean(root.dataset.uploadUrl),
            images_upload_url: root.dataset.uploadUrl || undefined,
            images_upload_credentials: true,
            file_picker_types: 'image',
            images_upload_handler: root.dataset.uploadUrl
                ? (blobInfo, progress) => new Promise((resolve, reject) => {
                    const formData = new FormData();
                    formData.append('file', blobInfo.blob(), blobInfo.filename());
                    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
                        || document.querySelector('input[name="_token"]')?.value
                        || '';

                    const xhr = new XMLHttpRequest();
                    xhr.open('POST', root.dataset.uploadUrl);
                    xhr.withCredentials = true;
                    if (csrf) {
                        xhr.setRequestHeader('X-CSRF-TOKEN', csrf);
                        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
                    }
                    xhr.upload.onprogress = (e) => {
                        if (e.lengthComputable) {
                            progress(e.loaded / e.total * 100);
                        }
                    };
                    xhr.onload = () => {
                        if (xhr.status < 200 || xhr.status >= 300) {
                            reject('آپلود تصویر ناموفق بود: ' + xhr.status);
                            return;
                        }
                        try {
                            const json = JSON.parse(xhr.responseText);
                            if (!json || typeof json.location !== 'string') {
                                reject('پاسخ سرور نامعتبر است.');
                                return;
                            }
                            resolve(json.location);
                        } catch (err) {
                            reject('پاسخ سرور نامعتبر است.');
                        }
                    };
                    xhr.onerror = () => reject('خطای شبکه هنگام آپلود تصویر.');
                    xhr.send(formData);
                })
                : undefined,
            quickbars_selection_toolbar: 'bold italic underline | quicklink h2 h3 blockquote',
            quickbars_insert_toolbar: 'quickimage quicktable hr',
            content_style: [
                'body{font-family:Vazirmatn,Tahoma,sans-serif;font-size:15px;line-height:1.9;direction:rtl;text-align:right;padding:12px 16px;color:#1f2933;}',
                'img{max-width:100%;height:auto;}',
                'table{border-collapse:collapse;width:100%;}',
                'table td,table th{border:1px solid #d7e0da;padding:8px;}'
            ].join(''),
            setup: (editor) => {
                let debounceTimer = null;

                const dispatchValue = () => {
                    if (!window.Livewire) {
                        return;
                    }

                    const payload = { model: model, value: editor.getContent() };
                    window.Livewire.dispatch('rich-editor-updated', payload);
                    window.Livewire.dispatch('ckeditor-updated', payload);
                };

                const pushValue = (immediate = false) => {
                    clearTimeout(debounceTimer);
                    if (immediate) {
                        dispatchValue();
                        return;
                    }

                    debounceTimer = setTimeout(dispatchValue, 150);
                };

                editor.on('init', () => {
                    if (textarea.value) {
                        editor.setContent(textarea.value);
                    }
                });

                editor.on('change keyup undo redo input', () => pushValue(false));
                editor.on('blur', () => pushValue(true));
                this.instances[id] = editor;
            },
        });
    },

    mountAll() {
        document.querySelectorAll('.kp-rich-editor').forEach((root) => this.mount(root));
    },

    getContent(model) {
        if (!this.ensureTinyMce()) {
            return null;
        }

        const root = document.querySelector('.kp-rich-editor[data-model="' + model + '"]');
        const id = root?.dataset?.editorId;
        const editor = id ? window.tinymce.get(id) : null;

        return editor ? editor.getContent() : null;
    },

    async syncWire(wire, model = 'description') {
        const html = this.getContent(model);
        if (html === null || !wire) {
            return;
        }

        await wire.set(model, html);
    },

    flushAll() {
        if (!this.ensureTinyMce() || !window.Livewire) {
            return;
        }

        Object.entries(this.instances).forEach(([id, editor]) => {
            const root = document.querySelector('[data-editor-id="' + id + '"]');
            const model = root?.dataset?.model || 'description';
            const payload = { model: model, value: editor.getContent() };
            window.Livewire.dispatch('rich-editor-updated', payload);
            window.Livewire.dispatch('ckeditor-updated', payload);
        });
    },

    boot() {
        if (this.booted) {
            this.mountAll();
            return;
        }

        this.booted = true;

        const start = () => this.mountAll();

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', start);
        } else {
            start();
        }

        document.addEventListener('livewire:navigated', () => this.mountAll());

        document.addEventListener('livewire:init', () => {
            if (!window.Livewire) {
                return;
            }

            window.Livewire.hook('morph.updated', () => {
                document.querySelectorAll('.kp-rich-editor').forEach((root) => {
                    const id = root.dataset.editorId;
                    if (id && this.ensureTinyMce() && !window.tinymce.get(id)) {
                        this.mount(root);
                    }
                });
            });

            window.Livewire.on('clearCKEditor', () => {
                Object.values(this.instances).forEach((editor) => editor.setContent(''));
            });

            window.Livewire.on('fillCKEditor', (payload) => {
                const content = typeof payload === 'string'
                    ? payload
                    : (payload?.content ?? payload?.value ?? '');
                Object.values(this.instances).forEach((editor) => editor.setContent(content || ''));
            });
        });
    },
};

window.KpRichEditor.boot();
