<div wire:ignore>
    <textarea
        id="editor-{{ $model }}"
        class="w-full h-64 border rounded"
    >{{ $value ?? '' }}</textarea>
</div>

<script>
    document.addEventListener('livewire:init', () => {
        let editorInstance;

        const editorConfig = {
            plugins: [
                'Essentials','Alignment','BlockQuote','Bold','Code','CodeBlock','Heading',
                'FontBackgroundColor','FontColor','FontFamily','FontSize',
                'GeneralHtmlSupport','HorizontalLine','Highlight','Indent','IndentBlock',
                'Italic','Link','List','Paragraph','PasteFromOffice','SourceEditing',
                'SpecialCharacters','Subscript','Superscript','Table','TodoList','Underline',
            ],
            toolbar: {
                items: [
                    'selectAll','|','heading','|',
                    'bold','italic','underline','subscript','superscript','|',
                    'bulletedList','numberedList','todoList','|',
                    'outdent','indent','|',
                    'undo','redo',
                    'fontSize','fontFamily','fontColor','fontBackgroundColor','highlight','|',
                    'alignment','|',
                    'link','blockQuote','insertTable','|',
                    'specialCharacters','horizontalLine','|',
                ],
                shouldNotGroupWhenFull: true
            },
            heading: {
                options: [
                    { model: 'paragraph', title: 'Paragraph' },
                    { model: 'heading1', view: 'h1', title: 'Heading 1' },
                    { model: 'heading2', view: 'h2', title: 'Heading 2' },
                    { model: 'heading3', view: 'h3', title: 'Heading 3' },
                    { model: 'heading4', view: 'h4', title: 'Heading 4' },
                    { model: 'heading5', view: 'h5', title: 'Heading 5' },
                    { model: 'heading6', view: 'h6', title: 'Heading 6' }
                ]
            },
            placeholder: 'توضیحات محصول را وارد نمایید...',
            fontFamily: {
                options: [
                    'default','iransans','iransans-fanum','iranyekan',
                    'sahel','iransansdn','iransansdn-fa'
                ],
                supportAllValues: true
            },
            fontSize: {
                options: [10,12,14,'default',18,20,22],
                supportAllValues: true
            },
            htmlSupport: {
                allow: [{ name: /.*/, attributes: true, classes: true, styles: true }]
            },
            link: {
                decorators: {
                    addTargetToExternalLinks: true,
                    defaultProtocol: 'https://',
                    toggleDownloadable: {
                        mode: 'manual',
                        label: 'Downloadable',
                        attributes: { download: 'file' }
                    }
                }
            },
            language: {
                ui: 'fa',
                content: 'fa'
            }
        };

        ClassicEditor
            .create(document.querySelector('#editor-{{ $model }}'), editorConfig)
            .then(editor => {
                editorInstance = editor;

                // 👇 اینجا ارتفاع بده
                editor.editing.view.change(writer => {
                    writer.setStyle(
                        'min-height',
                        '250px',
                        editor.editing.view.document.getRoot()
                    );
                });

                let debounceTimeout;
                editor.model.document.on('change:data', () => {
                    clearTimeout(debounceTimeout);
                    debounceTimeout = setTimeout(() => {
                        Livewire.dispatch('ckeditorUpdated', {
                            content: editor.getData()
                        });
                    }, 500);
                });

                editor.setData(@js($value ?? ''));

                Livewire.on('clearCKEditor', () => editor.setData(''));
                Livewire.on('fillCKEditor', content => editor.setData(content || ''));
            })
            .catch(error => console.error(error));
    });
</script>
