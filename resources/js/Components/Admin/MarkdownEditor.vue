<script setup>
/**
 * Editor visual (Tiptap v3, MIT) untuk konten yang disimpan sebagai Markdown (ADR 0003).
 * v-model selalu berisi string Markdown; server tetap merender dan meng-escape-nya.
 * Editor dibuat saat onMounted, jadi SSR dan sebelum JS siap menampilkan textarea biasa.
 */
import CodeBlockLowlight from '@tiptap/extension-code-block-lowlight';
import Image from '@tiptap/extension-image';
import { TaskItem, TaskList } from '@tiptap/extension-list';
import { TableKit } from '@tiptap/extension-table';
import { CharacterCount, Placeholder } from '@tiptap/extensions';
import { Markdown } from '@tiptap/markdown';
import StarterKit from '@tiptap/starter-kit';
import { EditorContent, useEditor } from '@tiptap/vue-3';
import { common, createLowlight } from 'lowlight';
import { computed, nextTick, onBeforeUnmount, ref, useId, watch } from 'vue';
import { ACCEPTED_IMAGE_TYPES, uploadImage } from '@/Components/Admin/uploadImage.js';
import Icon from '@/Components/Icon.vue';

const model = defineModel({ type: String, default: '' });

const props = defineProps({
    id: { type: String, required: true },
    label: { type: String, required: true },
    describedby: { type: String, default: undefined },
    invalid: { type: Boolean, default: false },
    placeholder: { type: String, default: 'Mulai menulis di sini…' },
});

const languages = [
    ['', 'Deteksi otomatis'],
    ['plaintext', 'Teks biasa'],
    ['bash', 'Bash / terminal'],
    ['php', 'PHP'],
    ['javascript', 'JavaScript'],
    ['typescript', 'TypeScript'],
    ['html', 'HTML'],
    ['css', 'CSS'],
    ['json', 'JSON'],
    ['sql', 'SQL'],
    ['python', 'Python'],
    ['yaml', 'YAML'],
    ['ini', 'INI / .env'],
    ['go', 'Go'],
    ['java', 'Java'],
    ['markdown', 'Markdown'],
    ['diff', 'Diff'],
];

const uid = useId();
const markdownMode = ref(false);
/** Panel URL tautan/gambar: null, 'link', atau 'image'. */
const panel = ref(null);
const panelUrl = ref('');
const panelAlt = ref('');
const panelError = ref('');
const panelInput = ref(null);
const altInput = ref(null);
const fileInput = ref(null);
const uploading = ref(false);
let lastEmitted = model.value;

/** Gambar hasil paste/drop: unggah, lalu minta deskripsi lewat panel gambar. */
function imageFrom(files) {
    return Array.from(files ?? []).find((file) => file.type.startsWith('image/'));
}

function handleFiles(files) {
    const file = imageFrom(files);

    if (!file) {
        return false;
    }

    startUpload(file);

    return true;
}

async function startUpload(file) {
    if (panel.value !== 'image') {
        await openPanel('image');
    }

    uploading.value = true;
    panelError.value = '';

    try {
        const result = await uploadImage(file);
        panelUrl.value = result.url;
        await nextTick();
        altInput.value?.focus();
    } catch (error) {
        panelError.value = error.message;
    } finally {
        uploading.value = false;
    }
}

function onFileChosen(event) {
    const file = event.target.files?.[0];
    event.target.value = '';

    if (file) {
        startUpload(file);
    }
}

function editorProps() {
    return {
        attributes: editorAttributes(),
        handlePaste: (view, event) => {
            if (!imageFrom(event.clipboardData?.files)) {
                return false;
            }

            event.preventDefault();

            return handleFiles(event.clipboardData.files);
        },
        handleDrop: (view, event, slice, moved) => {
            if (moved || !imageFrom(event.dataTransfer?.files)) {
                return false;
            }

            event.preventDefault();

            return handleFiles(event.dataTransfer.files);
        },
    };
}

function editorAttributes() {
    return {
        role: 'textbox',
        'aria-multiline': 'true',
        'aria-label': props.label,
        ...(props.describedby ? { 'aria-describedby': props.describedby } : {}),
        ...(props.invalid ? { 'aria-invalid': 'true' } : {}),
        class: 'content-body min-h-96 px-4 py-4 focus:outline-none sm:px-6',
    };
}

const editor = useEditor({
    content: model.value,
    contentType: 'markdown',
    extensions: [
        StarterKit.configure({
            heading: { levels: [2, 3, 4] },
            // Diganti CodeBlockLowlight (pewarnaan sintaks).
            codeBlock: false,
            // Underline tidak punya sintaks Markdown standar; akan tampil sebagai simbol di situs.
            underline: false,
            link: {
                openOnClick: false,
                autolink: true,
                defaultProtocol: 'https',
                protocols: ['http', 'https', 'mailto'],
            },
        }),
        CodeBlockLowlight.configure({ lowlight: createLowlight(common) }),
        TaskList,
        TaskItem.configure({ nested: true }),
        TableKit.configure({ table: { resizable: false } }),
        Image.configure({ allowBase64: false }),
        Placeholder.configure({ placeholder: props.placeholder }),
        CharacterCount,
        Markdown.configure({ markedOptions: { gfm: true } }),
    ],
    editorProps: editorProps(),
    onUpdate: ({ editor: instance }) => {
        lastEmitted = instance.getMarkdown();
        model.value = lastEmitted;
    },
});

// Sinkron bila nilai diganti dari luar (mis. form di-reset), bukan dari ketikan di editor.
watch(model, (value) => {
    if (!editor.value || markdownMode.value || value === lastEmitted) {
        return;
    }

    lastEmitted = value;
    editor.value.commands.setContent(value, { contentType: 'markdown', emitUpdate: false });
});

watch(
    () => [props.describedby, props.invalid, props.label],
    () => editor.value?.setOptions({ editorProps: editorProps() }),
);

onBeforeUnmount(() => editor.value?.destroy());

const words = computed(() => (editor.value ? editor.value.storage.characterCount.words() : 0));
const inTable = computed(() => editor.value?.isActive('table') ?? false);
const inCodeBlock = computed(() => editor.value?.isActive('codeBlock') ?? false);
const codeLanguage = computed(() => editor.value?.getAttributes('codeBlock').language ?? '');

function run(callback) {
    callback(editor.value.chain().focus()).run();
}

const groups = computed(() => [
    [
        { label: 'Subjudul', text: 'H2', active: () => editor.value.isActive('heading', { level: 2 }), action: (c) => c.toggleHeading({ level: 2 }) },
        { label: 'Sub-subjudul', text: 'H3', active: () => editor.value.isActive('heading', { level: 3 }), action: (c) => c.toggleHeading({ level: 3 }) },
        { label: 'Judul kecil', text: 'H4', active: () => editor.value.isActive('heading', { level: 4 }), action: (c) => c.toggleHeading({ level: 4 }) },
    ],
    [
        { label: 'Tebal (Ctrl+B)', text: 'B', textClass: 'font-bold', active: () => editor.value.isActive('bold'), action: (c) => c.toggleBold() },
        { label: 'Miring (Ctrl+I)', text: 'I', textClass: 'italic font-serif', active: () => editor.value.isActive('italic'), action: (c) => c.toggleItalic() },
        { label: 'Coret (Ctrl+Shift+S)', text: 'S', textClass: 'line-through', active: () => editor.value.isActive('strike'), action: (c) => c.toggleStrike() },
        { label: 'Kode dalam baris (Ctrl+E)', icon: 'codeBracket', active: () => editor.value.isActive('code'), action: (c) => c.toggleCode() },
        { label: 'Tautan (Ctrl+K)', icon: 'link', active: () => editor.value.isActive('link'), onClick: () => openPanel('link') },
    ],
    [
        { label: 'Daftar berbutir', icon: 'listBullet', active: () => editor.value.isActive('bulletList'), action: (c) => c.toggleBulletList() },
        { label: 'Daftar bernomor', icon: 'listNumbered', active: () => editor.value.isActive('orderedList'), action: (c) => c.toggleOrderedList() },
        { label: 'Daftar centang', icon: 'check', active: () => editor.value.isActive('taskList'), action: (c) => c.toggleTaskList() },
    ],
    [
        { label: 'Kutipan', icon: 'quote', active: () => editor.value.isActive('blockquote'), action: (c) => c.toggleBlockquote() },
        { label: 'Blok kode', text: '{ }', textClass: 'font-mono text-xs', active: () => editor.value.isActive('codeBlock'), action: (c) => c.toggleCodeBlock() },
        { label: 'Tabel', icon: 'tableCells', active: () => inTable.value, action: (c) => c.insertTable({ rows: 3, cols: 3, withHeaderRow: true }) },
        { label: 'Gambar', icon: 'photo', active: () => editor.value.isActive('image'), onClick: () => openPanel('image') },
        { label: 'Garis pemisah', icon: 'minus', active: () => false, action: (c) => c.setHorizontalRule() },
    ],
    [
        { label: 'Urungkan (Ctrl+Z)', icon: 'undo', active: () => false, disabled: () => !editor.value.can().undo(), action: (c) => c.undo() },
        { label: 'Ulangi (Ctrl+Shift+Z)', icon: 'redo', active: () => false, disabled: () => !editor.value.can().redo(), action: (c) => c.redo() },
    ],
]);

function press(button) {
    if (button.onClick) {
        button.onClick();
    } else {
        run(button.action);
    }
}

const tableActions = [
    { label: '+ Baris', action: (c) => c.addRowAfter() },
    { label: '+ Kolom', action: (c) => c.addColumnAfter() },
    { label: 'Hapus baris', action: (c) => c.deleteRow() },
    { label: 'Hapus kolom', action: (c) => c.deleteColumn() },
    { label: 'Hapus tabel', action: (c) => c.deleteTable(), danger: true },
];

async function openPanel(type) {
    panel.value = type;
    panelError.value = '';
    panelUrl.value = type === 'link' ? (editor.value.getAttributes('link').href ?? '') : (editor.value.getAttributes('image').src ?? '');
    panelAlt.value = type === 'image' ? (editor.value.getAttributes('image').alt ?? '') : '';
    await nextTick();
    panelInput.value?.focus();
}

function closePanel() {
    panel.value = null;
    editor.value?.commands.focus();
}

/** Lengkapi skema yang hilang; tolak skema selain http(s)/mailto (mis. `javascript:`). */
function normalizeUrl(value, allowMailto) {
    const url = value.trim();

    if (url === '' || url.startsWith('/') || url.startsWith('#')) {
        return url;
    }

    if (/^https?:\/\//i.test(url) || (allowMailto && /^mailto:/i.test(url))) {
        return url;
    }

    return /^[a-z][a-z0-9+.-]*:/i.test(url) ? null : `https://${url}`;
}

/** Enter di kolom isian memasang; Enter di tombol tetap menjalankan tombolnya. */
function onPanelEnter(event) {
    if (event.target.tagName === 'INPUT') {
        event.preventDefault();
        applyPanel();
    }
}

function applyPanel() {
    if (uploading.value) {
        return;
    }

    const url = normalizeUrl(panelUrl.value, panel.value === 'link');

    if (url === null) {
        panelError.value = 'Alamat harus diawali http://, https://, atau mailto:.';

        return;
    }

    if (panel.value === 'link') {
        if (url === '') {
            run((c) => c.extendMarkRange('link').unsetLink());
        } else if (editor.value.state.selection.empty && !editor.value.isActive('link')) {
            run((c) => c.insertContent({ type: 'text', text: url, marks: [{ type: 'link', attrs: { href: url } }] }));
        } else {
            run((c) => c.extendMarkRange('link').setLink({ href: url }));
        }
    } else {
        if (url === '') {
            panelError.value = 'Isi alamat gambar.';

            return;
        }

        if (panelAlt.value.trim() === '') {
            panelError.value = 'Isi deskripsi gambar untuk pembaca layar dan SEO.';

            return;
        }

        run((c) => c.setImage({ src: url, alt: panelAlt.value.trim() }));
    }

    panel.value = null;
}

function removeLink() {
    run((c) => c.extendMarkRange('link').unsetLink());
    panel.value = null;
}

function setLanguage(event) {
    run((c) => c.updateAttributes('codeBlock', { language: event.target.value || null }));
}

function toggleMarkdownMode() {
    if (markdownMode.value) {
        lastEmitted = model.value;
        editor.value?.commands.setContent(model.value, { contentType: 'markdown', emitUpdate: false });
    }

    panel.value = null;
    markdownMode.value = !markdownMode.value;
}

function handleKeydown(event) {
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k' && !markdownMode.value) {
        // Ctrl+K di dalam editor membuka tautan, bukan command palette admin.
        event.preventDefault();
        event.stopPropagation();
        openPanel('link');
    }
}
</script>

<template>
    <div
        class="flex flex-col rounded-lg border bg-white shadow-xs focus-within:border-brand-600 focus-within:outline-2 focus-within:outline-brand-600/30"
        :class="invalid ? 'border-red-500' : 'border-slate-300'"
        @keydown.capture="handleKeydown"
    >
        <textarea
            v-if="!editor || markdownMode"
            :id="id"
            v-model="model"
            rows="20"
            class="block w-full resize-y rounded-lg border-0 px-4 py-3 font-mono text-[13px] leading-relaxed text-slate-900 focus:outline-none"
            :class="markdownMode ? 'rounded-t-none border-t border-slate-200' : ''"
            :aria-invalid="invalid || undefined"
            :aria-describedby="describedby"
        />

        <template v-if="editor">
            <div
                role="toolbar"
                :aria-label="`Format ${label.toLowerCase()}`"
                :aria-controls="`${uid}-content`"
                class="sticky top-14 z-10 flex flex-wrap items-center gap-0.5 rounded-t-lg border-b border-slate-200 bg-slate-50/95 px-2 py-1.5 backdrop-blur lg:top-0"
                :class="markdownMode ? 'order-first' : ''"
            >
                <template v-if="!markdownMode">
                    <template v-for="(group, index) in groups" :key="index">
                        <span v-if="index > 0" class="mx-1 h-5 w-px shrink-0 bg-slate-200" aria-hidden="true" />
                        <button
                            v-for="button in group"
                            :key="button.label"
                            type="button"
                            :title="button.label"
                            :aria-label="button.label"
                            :aria-pressed="button.active() ? 'true' : 'false'"
                            :disabled="button.disabled?.()"
                            class="inline-flex size-8 shrink-0 items-center justify-center rounded-md text-sm text-slate-600 transition-colors hover:bg-white hover:text-slate-900 disabled:cursor-not-allowed disabled:opacity-40 aria-pressed:bg-brand-600 aria-pressed:text-white"
                            @mousedown.prevent
                            @click="press(button)"
                        >
                            <Icon v-if="button.icon" :name="button.icon" class="size-4.5" />
                            <span v-else :class="button.textClass ?? 'text-xs font-semibold'">{{ button.text }}</span>
                        </button>
                    </template>
                </template>
                <span v-else class="px-2 text-xs text-slate-500">Mode Markdown: ketik sintaks Markdown langsung.</span>

                <button
                    type="button"
                    class="ml-auto shrink-0 rounded-md px-2.5 py-1.5 text-xs font-medium text-slate-600 hover:bg-white hover:text-slate-900"
                    :aria-pressed="markdownMode ? 'true' : 'false'"
                    @click="toggleMarkdownMode"
                >
                    {{ markdownMode ? 'Kembali ke editor visual' : 'Mode Markdown' }}
                </button>
            </div>

            <template v-if="!markdownMode">
                <!-- Bukan <form>: editor berada di dalam form artikel/produk, dan form bersarang tidak valid. -->
                <div
                    v-if="panel"
                    role="group"
                    :aria-label="panel === 'link' ? 'Pasang tautan' : 'Sisipkan gambar'"
                    class="flex flex-col gap-2 border-b border-slate-200 bg-white px-3 py-2.5 sm:flex-row sm:items-start"
                    @keydown.enter="onPanelEnter"
                    @keydown.esc.prevent="closePanel"
                >
                    <div class="flex-1 space-y-2">
                        <label :for="`${uid}-url`" class="sr-only">{{ panel === 'link' ? 'Alamat tautan' : 'Alamat gambar' }}</label>
                        <input
                            :id="`${uid}-url`"
                            ref="panelInput"
                            v-model="panelUrl"
                            type="text"
                            inputmode="url"
                            class="form-input"
                            :placeholder="panel === 'link' ? 'https://contoh.com/halaman' : 'https://contoh.com/gambar.png'"
                            :aria-invalid="panelError ? 'true' : undefined"
                            :aria-describedby="panelError ? `${uid}-panel-error` : undefined"
                        />
                        <template v-if="panel === 'image'">
                            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                <button type="button" class="btn-secondary py-1.5" :disabled="uploading" @click="fileInput?.click()">
                                    {{ uploading ? 'Mengunggah…' : 'Unggah dari komputer' }}
                                </button>
                                <span>atau tempel URL di atas. JPG, PNG, WebP, maks 5 MB. Bisa juga paste/seret gambar ke editor.</span>
                                <input ref="fileInput" type="file" :accept="ACCEPTED_IMAGE_TYPES" class="sr-only" tabindex="-1" aria-hidden="true" @change="onFileChosen" />
                            </div>
                            <label :for="`${uid}-alt`" class="sr-only">Deskripsi gambar</label>
                            <input :id="`${uid}-alt`" ref="altInput" v-model="panelAlt" type="text" maxlength="200" class="form-input" placeholder="Deskripsi gambar (wajib, untuk pembaca layar dan SEO)" />
                        </template>
                        <p v-if="panelError" :id="`${uid}-panel-error`" class="text-xs text-red-600">{{ panelError }}</p>
                    </div>
                    <div class="flex gap-2">
                        <button type="button" class="btn-primary py-1.5" :disabled="uploading" @click="applyPanel">{{ panel === 'link' ? 'Pasang tautan' : 'Sisipkan gambar' }}</button>
                        <button v-if="panel === 'link' && editor.isActive('link')" type="button" class="btn-secondary py-1.5" @click="removeLink">Lepas</button>
                        <button type="button" class="btn-secondary py-1.5" @click="closePanel">Batal</button>
                    </div>
                </div>

                <div v-if="inTable" class="flex flex-wrap items-center gap-1 border-b border-slate-200 bg-white px-3 py-1.5 text-xs">
                    <span class="mr-1 font-medium text-slate-500">Tabel:</span>
                    <button
                        v-for="action in tableActions"
                        :key="action.label"
                        type="button"
                        class="rounded-md px-2 py-1 font-medium hover:bg-slate-100"
                        :class="action.danger ? 'text-red-700' : 'text-slate-700'"
                        @mousedown.prevent
                        @click="run(action.action)"
                    >
                        {{ action.label }}
                    </button>
                </div>

                <div v-if="inCodeBlock" class="flex items-center gap-2 border-b border-slate-200 bg-white px-3 py-1.5 text-xs">
                    <label :for="`${uid}-lang`" class="font-medium text-slate-500">Bahasa kode:</label>
                    <select :id="`${uid}-lang`" :value="codeLanguage" class="rounded-md border border-slate-300 bg-white py-1 pl-2 pr-7 text-xs" @change="setLanguage">
                        <option v-for="[value, name] in languages" :key="value" :value="value">{{ name }}</option>
                    </select>
                </div>

                <EditorContent :id="`${uid}-content`" :editor="editor" class="markdown-editor" />

                <div class="flex items-center justify-between gap-3 rounded-b-lg border-t border-slate-100 px-4 py-2 text-xs text-slate-500">
                    <span>{{ words.toLocaleString('id-ID') }} kata</span>
                    <span class="hidden sm:inline">Ketik <kbd class="font-sans">##</kbd> + spasi untuk subjudul, <kbd class="font-sans">-</kbd> + spasi untuk daftar.</span>
                </div>
            </template>
        </template>
    </div>
</template>
