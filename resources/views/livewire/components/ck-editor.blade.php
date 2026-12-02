@php
    $editorId = 'rich-editor-'.preg_replace('/[^a-zA-Z0-9_-]/', '-', $model);
@endphp

<div
    class="kp-rich-editor"
    wire:ignore
    data-editor-id="{{ $editorId }}"
    data-model="{{ $model }}"
    @if (! empty($uploadUrl)) data-upload-url="{{ $uploadUrl }}" @endif
>
    <textarea id="{{ $editorId }}" class="kp-rich-editor__textarea">{{ $value ?? '' }}</textarea>
</div>

@script
<script>
    queueMicrotask(() => {
        const root = document.querySelector('[data-editor-id="{{ $editorId }}"]');
        if (root && window.KpRichEditor) {
            window.KpRichEditor.mount(root);
        }
    });
</script>
@endscript
