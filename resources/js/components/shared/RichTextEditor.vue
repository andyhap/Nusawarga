<script setup lang="ts">
import {
    AlignCenter,
    AlignLeft,
    AlignRight,
    Bold,
    Heading3,
    Heading4,
    Italic,
    List,
    ListOrdered,
    Table,
    Underline,
} from '@lucide/vue';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import type { RichTextPlaceholder } from '@/types/shared';

const props = withDefaults(
    defineProps<{
        modelValue: string;
        id?: string;
        placeholders?: RichTextPlaceholder[];
        disabled?: boolean;
        minHeightClass?: string;
    }>(),
    {
        id: undefined,
        placeholders: () => [],
        disabled: false,
        minHeightClass: 'min-h-56',
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: string): void;
}>();

const ALLOWED_TAGS = new Set([
    'p',
    'br',
    'strong',
    'em',
    'u',
    'ol',
    'ul',
    'li',
    'table',
    'thead',
    'tbody',
    'tr',
    'td',
    'th',
    'h3',
    'h4',
    'span',
]);

const DROPPED_CONTAINERS = new Set([
    'script',
    'style',
    'iframe',
    'object',
    'embed',
    'svg',
    'math',
    'template',
    'noscript',
    'head',
]);

const ALLOWED_ALIGNMENTS = new Set(['left', 'center', 'right']);
const BLOCK_TAGS = new Set(['p', 'h3', 'h4', 'li', 'td', 'th']);

const editorRef = ref<HTMLDivElement | null>(null);
const lastEmittedHtml = ref('');
const activeFormats = ref({
    strong: false,
    em: false,
    u: false,
    h3: false,
    h4: false,
    ul: false,
    ol: false,
    align: 'left' as 'left' | 'center' | 'right',
});

let savedRange: Range | null = null;

function extractTextAlign(el: HTMLElement): 'left' | 'center' | 'right' | null {
    const styleAlign = el.style?.textAlign?.trim().toLowerCase() ?? '';

    if (ALLOWED_ALIGNMENTS.has(styleAlign)) {
        return styleAlign as 'left' | 'center' | 'right';
    }

    const legacyAlign = el.getAttribute('align')?.trim().toLowerCase() ?? '';

    if (ALLOWED_ALIGNMENTS.has(legacyAlign)) {
        return legacyAlign as 'left' | 'center' | 'right';
    }

    return null;
}

function mapTagName(tagName: string): string {
    switch (tagName) {
        case 'b':
            return 'strong';
        case 'i':
            return 'em';
        case 'h1':
        case 'h2':
            return 'h3';
        case 'div':
            return 'p';
        default:
            return tagName;
    }
}

function appendSanitizedChildren(
    source: Node,
    targetParent: Node,
    doc: Document,
): void {
    for (const child of Array.from(source.childNodes)) {
        const sanitized = sanitizeDomNode(child, doc);

        if (sanitized) {
            targetParent.appendChild(sanitized);
        }
    }
}

function sanitizeDomNode(node: Node, doc: Document): Node | null {
    if (node.nodeType === Node.TEXT_NODE) {
        return doc.createTextNode(node.textContent ?? '');
    }

    if (node.nodeType !== Node.ELEMENT_NODE) {
        return null;
    }

    const el = node as HTMLElement;
    const rawTag = el.tagName.toLowerCase();

    if (DROPPED_CONTAINERS.has(rawTag)) {
        return null;
    }

    const mappedTag = mapTagName(rawTag);

    if (!ALLOWED_TAGS.has(mappedTag)) {
        const fragment = doc.createDocumentFragment();
        appendSanitizedChildren(el, fragment, doc);

        return fragment;
    }

    if (mappedTag === 'br') {
        return doc.createElement('br');
    }

    const align = extractTextAlign(el);

    if (mappedTag === 'span' && !align) {
        const fragment = doc.createDocumentFragment();
        appendSanitizedChildren(el, fragment, doc);

        return fragment;
    }

    const cleanEl = doc.createElement(mappedTag);

    if ((mappedTag === 'p' || mappedTag === 'span') && align) {
        cleanEl.setAttribute('style', `text-align: ${align};`);
    }

    appendSanitizedChildren(el, cleanEl, doc);

    return cleanEl;
}

function buildSanitizedFragment(
    rawHtml: string,
    doc: Document,
): DocumentFragment {
    const fragment = doc.createDocumentFragment();

    if (!rawHtml || rawHtml.trim() === '') {
        return fragment;
    }

    const parser = new DOMParser();
    const parsed = parser.parseFromString(rawHtml, 'text/html');
    appendSanitizedChildren(parsed.body, fragment, doc);

    return fragment;
}

function escapeHtmlText(value: string): string {
    return value
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
}

function escapeHtmlAttr(value: string): string {
    return value
        .replace(/&/g, '&amp;')
        .replace(/"/g, '&quot;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
}

function serializeSanitizedNode(node: Node): string {
    if (node.nodeType === Node.TEXT_NODE) {
        return escapeHtmlText(node.textContent ?? '');
    }

    if (node.nodeType !== Node.ELEMENT_NODE) {
        return '';
    }

    const el = node as HTMLElement;
    const rawTag = el.tagName.toLowerCase();

    if (DROPPED_CONTAINERS.has(rawTag)) {
        return '';
    }

    const mappedTag = mapTagName(rawTag);
    const childrenHtml = Array.from(el.childNodes)
        .map((child) => serializeSanitizedNode(child))
        .join('');

    if (!ALLOWED_TAGS.has(mappedTag)) {
        return childrenHtml;
    }

    if (mappedTag === 'br') {
        return '<br>';
    }

    const align = extractTextAlign(el);

    if (mappedTag === 'span' && !align) {
        return childrenHtml;
    }

    const styleAttr =
        (mappedTag === 'p' || mappedTag === 'span') && align
            ? ` style="${escapeHtmlAttr(`text-align: ${align};`)}"`
            : '';

    return `<${mappedTag}${styleAttr}>${childrenHtml}</${mappedTag}>`;
}

function serializeEditorOutput(): string {
    if (!editorRef.value) {
        return '';
    }

    const rawSerialized = Array.from(editorRef.value.childNodes)
        .map((child) => serializeSanitizedNode(child))
        .join('')
        .trim();

    if (rawSerialized === '<br>' || rawSerialized === '<p><br></p>') {
        return '';
    }

    return rawSerialized;
}

function syncFromProp(rawHtml: string): void {
    const editor = editorRef.value;

    if (!editor || typeof document === 'undefined') {
        return;
    }

    const fragment = buildSanitizedFragment(rawHtml, document);
    editor.replaceChildren(fragment);
    lastEmittedHtml.value = serializeEditorOutput();
}

function emitSanitizedHtml(): void {
    const clean = serializeEditorOutput();
    lastEmittedHtml.value = clean;
    emit('update:modelValue', clean);
}

function saveSelection(): void {
    const editor = editorRef.value;

    if (!editor || typeof window === 'undefined') {
        return;
    }

    const selection = window.getSelection();

    if (!selection || selection.rangeCount === 0) {
        return;
    }

    const range = selection.getRangeAt(0);

    if (editor.contains(range.commonAncestorContainer)) {
        savedRange = range.cloneRange();
        updateActiveFormats(range.startContainer);
    }
}

function restoreSelection(): Range | null {
    const editor = editorRef.value;

    if (!editor || typeof window === 'undefined') {
        return null;
    }

    editor.focus({ preventScroll: true });
    const selection = window.getSelection();

    if (!selection) {
        return null;
    }

    if (savedRange && editor.contains(savedRange.commonAncestorContainer)) {
        selection.removeAllRanges();
        selection.addRange(savedRange);

        return savedRange;
    }

    const range = document.createRange();
    range.selectNodeContents(editor);
    range.collapse(false);
    selection.removeAllRanges();
    selection.addRange(range);
    savedRange = range.cloneRange();

    return range;
}

function updateActiveFormats(anchorNode: Node | null): void {
    const editor = editorRef.value;

    if (!editor || !anchorNode || !editor.contains(anchorNode)) {
        return;
    }

    let current: Node | null = anchorNode;
    let strong = false;
    let em = false;
    let u = false;
    let h3 = false;
    let h4 = false;
    let ul = false;
    let ol = false;
    let align: 'left' | 'center' | 'right' = 'left';
    let alignCaptured = false;

    while (current && current !== editor) {
        if (current.nodeType === Node.ELEMENT_NODE) {
            const el = current as HTMLElement;
            const tag = mapTagName(el.tagName.toLowerCase());

            if (tag === 'strong') strong = true;
            if (tag === 'em') em = true;
            if (tag === 'u') u = true;
            if (tag === 'h3') h3 = true;
            if (tag === 'h4') h4 = true;
            if (tag === 'ul') ul = true;
            if (tag === 'ol') ol = true;

            if (!alignCaptured) {
                const detected = extractTextAlign(el);

                if (detected) {
                    align = detected;
                    alignCaptured = true;
                }
            }
        }

        current = current.parentNode;
    }

    activeFormats.value = { strong, em, u, h3, h4, ul, ol, align };
}

function findEnclosingBlock(node: Node | null): HTMLElement | null {
    const editor = editorRef.value;

    if (!editor || !node) {
        return null;
    }

    let current: Node | null = node;

    while (current && current !== editor) {
        if (current.nodeType === Node.ELEMENT_NODE) {
            const el = current as HTMLElement;
            const tag = mapTagName(el.tagName.toLowerCase());

            if (BLOCK_TAGS.has(tag)) {
                return el;
            }
        }

        current = current.parentNode;
    }

    return null;
}

function toggleInlineTag(tagName: 'strong' | 'em' | 'u'): void {
    if (props.disabled) {
        return;
    }

    const range = restoreSelection();

    if (!range || !editorRef.value) {
        return;
    }

    let current: Node | null = range.commonAncestorContainer;

    while (current && current !== editorRef.value) {
        if (
            current.nodeType === Node.ELEMENT_NODE &&
            mapTagName((current as HTMLElement).tagName.toLowerCase()) ===
                tagName
        ) {
            const targetEl = current as HTMLElement;
            const parent = targetEl.parentNode;

            if (parent) {
                const fragment = document.createDocumentFragment();
                const lastChild = targetEl.lastChild;

                while (targetEl.firstChild) {
                    fragment.appendChild(targetEl.firstChild);
                }

                parent.replaceChild(fragment, targetEl);

                if (lastChild) {
                    const nextRange = document.createRange();
                    nextRange.setStartAfter(lastChild);
                    nextRange.collapse(true);
                    const selection = window.getSelection();
                    selection?.removeAllRanges();
                    selection?.addRange(nextRange);
                }
            }

            saveSelection();
            emitSanitizedHtml();

            return;
        }

        current = current.parentNode;
    }

    const wrapper = document.createElement(tagName);

    if (range.collapsed) {
        const placeholder = document.createTextNode('\u200B');
        wrapper.appendChild(placeholder);
        range.insertNode(wrapper);
        const nextRange = document.createRange();
        nextRange.setStart(placeholder, 1);
        nextRange.collapse(true);
        const selection = window.getSelection();
        selection?.removeAllRanges();
        selection?.addRange(nextRange);
    } else {
        const extracted = range.extractContents();
        wrapper.appendChild(extracted);
        range.insertNode(wrapper);
        const nextRange = document.createRange();
        nextRange.selectNodeContents(wrapper);
        const selection = window.getSelection();
        selection?.removeAllRanges();
        selection?.addRange(nextRange);
    }

    saveSelection();
    emitSanitizedHtml();
}

function toggleHeading(tag: 'h3' | 'h4'): void {
    if (props.disabled) {
        return;
    }

    const range = restoreSelection();
    const editor = editorRef.value;

    if (!range || !editor) {
        return;
    }

    const block = findEnclosingBlock(range.startContainer);

    if (
        block &&
        (block.tagName.toLowerCase() === 'p' ||
            block.tagName.toLowerCase() === 'h3' ||
            block.tagName.toLowerCase() === 'h4')
    ) {
        const nextTag = block.tagName.toLowerCase() === tag ? 'p' : tag;
        const replacement = document.createElement(nextTag);

        while (block.firstChild) {
            replacement.appendChild(block.firstChild);
        }

        block.parentNode?.replaceChild(replacement, block);

        const nextRange = document.createRange();
        nextRange.selectNodeContents(replacement);
        nextRange.collapse(false);
        const selection = window.getSelection();
        selection?.removeAllRanges();
        selection?.addRange(nextRange);
    } else {
        const heading = document.createElement(tag);

        if (range.collapsed) {
            heading.appendChild(document.createElement('br'));
        } else {
            heading.appendChild(range.extractContents());
        }

        range.insertNode(heading);

        const nextRange = document.createRange();
        nextRange.selectNodeContents(heading);
        nextRange.collapse(false);
        const selection = window.getSelection();
        selection?.removeAllRanges();
        selection?.addRange(nextRange);
    }

    saveSelection();
    emitSanitizedHtml();
}

function toggleList(listTag: 'ul' | 'ol'): void {
    if (props.disabled) {
        return;
    }

    const range = restoreSelection();
    const editor = editorRef.value;

    if (!range || !editor) {
        return;
    }

    let current: Node | null = range.startContainer;
    let existingList: HTMLElement | null = null;

    while (current && current !== editor) {
        if (current.nodeType === Node.ELEMENT_NODE) {
            const tag = (current as HTMLElement).tagName.toLowerCase();

            if (tag === 'ul' || tag === 'ol') {
                existingList = current as HTMLElement;
                break;
            }
        }

        current = current.parentNode;
    }

    if (existingList) {
        if (existingList.tagName.toLowerCase() === listTag) {
            const fragment = document.createDocumentFragment();
            let lastInserted: HTMLElement | null = null;

            for (const item of Array.from(existingList.children)) {
                const p = document.createElement('p');

                while (item.firstChild) {
                    p.appendChild(item.firstChild);
                }

                if (!p.firstChild) {
                    p.appendChild(document.createElement('br'));
                }

                fragment.appendChild(p);
                lastInserted = p;
            }

            existingList.parentNode?.replaceChild(fragment, existingList);

            if (lastInserted) {
                const nextRange = document.createRange();
                nextRange.selectNodeContents(lastInserted);
                nextRange.collapse(false);
                const selection = window.getSelection();
                selection?.removeAllRanges();
                selection?.addRange(nextRange);
            }
        } else {
            const replacement = document.createElement(listTag);

            while (existingList.firstChild) {
                replacement.appendChild(existingList.firstChild);
            }

            existingList.parentNode?.replaceChild(replacement, existingList);
        }

        saveSelection();
        emitSanitizedHtml();

        return;
    }

    const listEl = document.createElement(listTag);
    const li = document.createElement('li');
    const block = findEnclosingBlock(range.startContainer);

    if (
        block &&
        (block.tagName.toLowerCase() === 'p' ||
            block.tagName.toLowerCase() === 'h3' ||
            block.tagName.toLowerCase() === 'h4')
    ) {
        while (block.firstChild) {
            li.appendChild(block.firstChild);
        }

        if (!li.firstChild) {
            li.appendChild(document.createElement('br'));
        }

        listEl.appendChild(li);
        block.parentNode?.replaceChild(listEl, block);
    } else {
        if (!range.collapsed) {
            li.appendChild(range.extractContents());
        } else {
            li.appendChild(document.createElement('br'));
        }

        listEl.appendChild(li);
        range.insertNode(listEl);
    }

    const nextRange = document.createRange();
    nextRange.selectNodeContents(li);
    nextRange.collapse(false);
    const selection = window.getSelection();
    selection?.removeAllRanges();
    selection?.addRange(nextRange);

    saveSelection();
    emitSanitizedHtml();
}

function setAlignment(align: 'left' | 'center' | 'right'): void {
    if (props.disabled) {
        return;
    }

    const range = restoreSelection();
    const editor = editorRef.value;

    if (!range || !editor) {
        return;
    }

    const block = findEnclosingBlock(range.startContainer);

    if (block && block.tagName.toLowerCase() === 'p') {
        if (align === 'left') {
            block.removeAttribute('style');
        } else {
            block.setAttribute('style', `text-align: ${align};`);
        }

        saveSelection();
        emitSanitizedHtml();

        return;
    }

    if (block) {
        const firstChild = block.firstElementChild;

        if (
            block.childNodes.length === 1 &&
            firstChild?.tagName.toLowerCase() === 'span'
        ) {
            if (align === 'left') {
                const fragment = document.createDocumentFragment();

                while (firstChild.firstChild) {
                    fragment.appendChild(firstChild.firstChild);
                }

                block.replaceChild(fragment, firstChild);
            } else {
                firstChild.setAttribute('style', `text-align: ${align};`);
            }
        } else if (align !== 'left') {
            const span = document.createElement('span');
            span.setAttribute('style', `text-align: ${align};`);

            while (block.firstChild) {
                span.appendChild(block.firstChild);
            }

            block.appendChild(span);
        }

        const nextRange = document.createRange();
        nextRange.selectNodeContents(block);
        nextRange.collapse(false);
        const selection = window.getSelection();
        selection?.removeAllRanges();
        selection?.addRange(nextRange);

        saveSelection();
        emitSanitizedHtml();

        return;
    }

    const p = document.createElement('p');

    if (align !== 'left') {
        p.setAttribute('style', `text-align: ${align};`);
    }

    if (!range.collapsed) {
        p.appendChild(range.extractContents());
        range.insertNode(p);
    } else if (editor.childNodes.length > 0) {
        const inlineTags = new Set(['strong', 'em', 'u', 'span']);
        const isInlineNode = (n: Node | null): boolean =>
            Boolean(
                n &&
                (n.nodeType === Node.TEXT_NODE ||
                    (n.nodeType === Node.ELEMENT_NODE &&
                        inlineTags.has(
                            mapTagName(
                                (n as HTMLElement).tagName.toLowerCase(),
                            ),
                        ))),
            );

        let anchor: Node = range.startContainer;

        while (anchor.parentNode && anchor.parentNode !== editor) {
            anchor = anchor.parentNode;
        }

        if (anchor.parentNode === editor && isInlineNode(anchor)) {
            let startNode: Node = anchor;

            while (
                startNode.previousSibling &&
                isInlineNode(startNode.previousSibling)
            ) {
                startNode = startNode.previousSibling;
            }

            const toWrap: Node[] = [];
            let cursor: Node | null = startNode;

            while (cursor && isInlineNode(cursor)) {
                toWrap.push(cursor);
                cursor = cursor.nextSibling;
            }

            editor.insertBefore(p, toWrap[0]);

            for (const nodeToMove of toWrap) {
                p.appendChild(nodeToMove);
            }
        } else {
            p.appendChild(document.createElement('br'));
            range.insertNode(p);
        }
    } else {
        p.appendChild(document.createElement('br'));
        editor.appendChild(p);
    }

    const nextRange = document.createRange();
    nextRange.selectNodeContents(p);
    nextRange.collapse(false);
    const selection = window.getSelection();
    selection?.removeAllRanges();
    selection?.addRange(nextRange);

    saveSelection();
    emitSanitizedHtml();
}

function insertSimpleTable(): void {
    if (props.disabled) {
        return;
    }

    const range = restoreSelection();

    if (!range) {
        return;
    }

    const table = document.createElement('table');
    const thead = document.createElement('thead');
    const headRow = document.createElement('tr');

    for (const label of ['Kolom 1', 'Kolom 2']) {
        const th = document.createElement('th');
        th.textContent = label;
        headRow.appendChild(th);
    }

    thead.appendChild(headRow);

    const tbody = document.createElement('tbody');
    const bodyRow = document.createElement('tr');

    for (const label of ['Isi 1', 'Isi 2']) {
        const td = document.createElement('td');
        td.textContent = label;
        bodyRow.appendChild(td);
    }

    tbody.appendChild(bodyRow);
    table.appendChild(thead);
    table.appendChild(tbody);

    const trailingParagraph = document.createElement('p');
    trailingParagraph.appendChild(document.createElement('br'));

    const fragment = document.createDocumentFragment();
    fragment.appendChild(table);
    fragment.appendChild(trailingParagraph);

    range.deleteContents();
    range.insertNode(fragment);

    const nextRange = document.createRange();
    nextRange.selectNodeContents(trailingParagraph);
    nextRange.collapse(true);
    const selection = window.getSelection();
    selection?.removeAllRanges();
    selection?.addRange(nextRange);

    saveSelection();
    emitSanitizedHtml();
}

function formatPlaceholderToken(key: string): string {
    return `{{${key}}}`;
}

function insertPlaceholder(key: string): void {
    if (props.disabled) {
        return;
    }

    const range = restoreSelection();

    if (!range) {
        return;
    }

    const tokenNode = document.createTextNode(`{{${key}}}`);
    range.deleteContents();
    range.insertNode(tokenNode);

    const nextRange = document.createRange();
    nextRange.setStartAfter(tokenNode);
    nextRange.collapse(true);

    const selection = window.getSelection();
    selection?.removeAllRanges();
    selection?.addRange(nextRange);

    saveSelection();
    emitSanitizedHtml();
}

function handlePaste(event: ClipboardEvent): void {
    if (props.disabled) {
        return;
    }

    event.preventDefault();
    const range = restoreSelection();

    if (!range || !event.clipboardData) {
        return;
    }

    const html = event.clipboardData.getData('text/html');
    const text = event.clipboardData.getData('text/plain');

    range.deleteContents();

    if (html && html.trim() !== '') {
        const fragment = buildSanitizedFragment(html, document);
        const lastInserted = fragment.lastChild;
        range.insertNode(fragment);

        if (lastInserted) {
            const nextRange = document.createRange();
            nextRange.setStartAfter(lastInserted);
            nextRange.collapse(true);
            const selection = window.getSelection();
            selection?.removeAllRanges();
            selection?.addRange(nextRange);
        }
    } else if (text) {
        const textNode = document.createTextNode(text);
        range.insertNode(textNode);

        const nextRange = document.createRange();
        nextRange.setStartAfter(textNode);
        nextRange.collapse(true);
        const selection = window.getSelection();
        selection?.removeAllRanges();
        selection?.addRange(nextRange);
    }

    saveSelection();
    emitSanitizedHtml();
}

function handleInput(): void {
    const editor = editorRef.value;

    if (!editor) {
        return;
    }

    for (const child of Array.from(editor.childNodes)) {
        if (child.nodeType === Node.TEXT_NODE) {
            const text = child.textContent?.replace(/\u200B/g, '') ?? '';

            if (text !== child.textContent) {
                child.textContent = text;
            }
        }
    }

    saveSelection();
    emitSanitizedHtml();
}

function toolbarButtonClass(active: boolean): string {
    return active
        ? 'border-[#047857]/30 bg-emerald-50 text-[#047857]'
        : 'border-transparent bg-white text-slate-700 hover:bg-slate-100 hover:text-slate-900';
}

watch(
    () => props.modelValue,
    (next) => {
        if (next === lastEmittedHtml.value) {
            return;
        }

        syncFromProp(next);
    },
);

onMounted(() => {
    syncFromProp(props.modelValue);
    document.addEventListener('selectionchange', saveSelection);
});

onBeforeUnmount(() => {
    document.removeEventListener('selectionchange', saveSelection);
});
</script>

<template>
    <div
        class="overflow-hidden rounded-2xl border border-slate-200 bg-white focus-within:border-[#047857] focus-within:ring-[3px] focus-within:ring-[#047857]/30"
        :class="disabled ? 'opacity-60' : ''"
    >
        <div
            role="toolbar"
            aria-label="Alat pemformatan teks"
            class="flex flex-wrap items-center gap-1 border-b border-slate-200 bg-slate-50/80 p-2"
        >
            <button
                type="button"
                class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border text-sm font-medium transition-colors outline-none focus-visible:ring-2 focus-visible:ring-[#047857] sm:min-h-10 sm:min-w-10"
                :class="toolbarButtonClass(activeFormats.strong)"
                title="Tebal"
                aria-label="Tebal"
                :aria-pressed="activeFormats.strong"
                :disabled="disabled"
                @mousedown.prevent
                @click="toggleInlineTag('strong')"
            >
                <Bold class="size-4" aria-hidden="true" />
            </button>

            <button
                type="button"
                class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border text-sm font-medium transition-colors outline-none focus-visible:ring-2 focus-visible:ring-[#047857] sm:min-h-10 sm:min-w-10"
                :class="toolbarButtonClass(activeFormats.em)"
                title="Miring"
                aria-label="Miring"
                :aria-pressed="activeFormats.em"
                :disabled="disabled"
                @mousedown.prevent
                @click="toggleInlineTag('em')"
            >
                <Italic class="size-4" aria-hidden="true" />
            </button>

            <button
                type="button"
                class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border text-sm font-medium transition-colors outline-none focus-visible:ring-2 focus-visible:ring-[#047857] sm:min-h-10 sm:min-w-10"
                :class="toolbarButtonClass(activeFormats.u)"
                title="Garis bawah"
                aria-label="Garis bawah"
                :aria-pressed="activeFormats.u"
                :disabled="disabled"
                @mousedown.prevent
                @click="toggleInlineTag('u')"
            >
                <Underline class="size-4" aria-hidden="true" />
            </button>

            <span class="mx-1 h-5 w-px bg-slate-200" aria-hidden="true" />

            <button
                type="button"
                class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border text-sm font-medium transition-colors outline-none focus-visible:ring-2 focus-visible:ring-[#047857] sm:min-h-10 sm:min-w-10"
                :class="toolbarButtonClass(activeFormats.h3)"
                title="Subjudul H3"
                aria-label="Subjudul H3"
                :aria-pressed="activeFormats.h3"
                :disabled="disabled"
                @mousedown.prevent
                @click="toggleHeading('h3')"
            >
                <Heading3 class="size-4" aria-hidden="true" />
            </button>

            <button
                type="button"
                class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border text-sm font-medium transition-colors outline-none focus-visible:ring-2 focus-visible:ring-[#047857] sm:min-h-10 sm:min-w-10"
                :class="toolbarButtonClass(activeFormats.h4)"
                title="Subjudul H4"
                aria-label="Subjudul H4"
                :aria-pressed="activeFormats.h4"
                :disabled="disabled"
                @mousedown.prevent
                @click="toggleHeading('h4')"
            >
                <Heading4 class="size-4" aria-hidden="true" />
            </button>

            <span class="mx-1 h-5 w-px bg-slate-200" aria-hidden="true" />

            <button
                type="button"
                class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border text-sm font-medium transition-colors outline-none focus-visible:ring-2 focus-visible:ring-[#047857] sm:min-h-10 sm:min-w-10"
                :class="toolbarButtonClass(activeFormats.ul)"
                title="Daftar titik"
                aria-label="Daftar titik"
                :aria-pressed="activeFormats.ul"
                :disabled="disabled"
                @mousedown.prevent
                @click="toggleList('ul')"
            >
                <List class="size-4" aria-hidden="true" />
            </button>

            <button
                type="button"
                class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border text-sm font-medium transition-colors outline-none focus-visible:ring-2 focus-visible:ring-[#047857] sm:min-h-10 sm:min-w-10"
                :class="toolbarButtonClass(activeFormats.ol)"
                title="Daftar angka"
                aria-label="Daftar angka"
                :aria-pressed="activeFormats.ol"
                :disabled="disabled"
                @mousedown.prevent
                @click="toggleList('ol')"
            >
                <ListOrdered class="size-4" aria-hidden="true" />
            </button>

            <span class="mx-1 h-5 w-px bg-slate-200" aria-hidden="true" />

            <button
                type="button"
                class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border text-sm font-medium transition-colors outline-none focus-visible:ring-2 focus-visible:ring-[#047857] sm:min-h-10 sm:min-w-10"
                :class="toolbarButtonClass(activeFormats.align === 'left')"
                title="Rata kiri"
                aria-label="Rata kiri"
                :aria-pressed="activeFormats.align === 'left'"
                :disabled="disabled"
                @mousedown.prevent
                @click="setAlignment('left')"
            >
                <AlignLeft class="size-4" aria-hidden="true" />
            </button>

            <button
                type="button"
                class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border text-sm font-medium transition-colors outline-none focus-visible:ring-2 focus-visible:ring-[#047857] sm:min-h-10 sm:min-w-10"
                :class="toolbarButtonClass(activeFormats.align === 'center')"
                title="Rata tengah"
                aria-label="Rata tengah"
                :aria-pressed="activeFormats.align === 'center'"
                :disabled="disabled"
                @mousedown.prevent
                @click="setAlignment('center')"
            >
                <AlignCenter class="size-4" aria-hidden="true" />
            </button>

            <button
                type="button"
                class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border text-sm font-medium transition-colors outline-none focus-visible:ring-2 focus-visible:ring-[#047857] sm:min-h-10 sm:min-w-10"
                :class="toolbarButtonClass(activeFormats.align === 'right')"
                title="Rata kanan"
                aria-label="Rata kanan"
                :aria-pressed="activeFormats.align === 'right'"
                :disabled="disabled"
                @mousedown.prevent
                @click="setAlignment('right')"
            >
                <AlignRight class="size-4" aria-hidden="true" />
            </button>

            <span class="mx-1 h-5 w-px bg-slate-200" aria-hidden="true" />

            <button
                type="button"
                class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border border-transparent bg-white text-slate-700 transition-colors outline-none hover:bg-slate-100 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-[#047857] sm:min-h-10 sm:min-w-10"
                title="Sisipkan tabel sederhana"
                aria-label="Sisipkan tabel sederhana"
                :disabled="disabled"
                @mousedown.prevent
                @click="insertSimpleTable"
            >
                <Table class="size-4" aria-hidden="true" />
            </button>
        </div>

        <div
            v-if="placeholders.length > 0"
            class="flex flex-wrap items-center gap-1.5 border-b border-slate-200 bg-slate-50/50 px-3 py-2"
        >
            <span class="mr-1 text-xs font-medium text-slate-500">
                Sisipkan data:
            </span>
            <button
                v-for="item in placeholders"
                :key="item.key"
                type="button"
                class="inline-flex min-h-11 items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-medium text-[#047857] transition-colors outline-none hover:bg-emerald-100 focus-visible:ring-2 focus-visible:ring-[#047857] disabled:cursor-not-allowed disabled:opacity-50 sm:min-h-8"
                :disabled="disabled"
                :title="`Sisipkan ${formatPlaceholderToken(item.key)}`"
                @mousedown.prevent
                @click="insertPlaceholder(item.key)"
            >
                <span>{{ item.label }}</span>
                <span class="font-mono text-[11px] opacity-80">
                    {{ formatPlaceholderToken(item.key) }}
                </span>
            </button>
        </div>

        <div
            :id="id"
            ref="editorRef"
            role="textbox"
            aria-multiline="true"
            :contenteditable="!disabled"
            :aria-disabled="disabled ? 'true' : undefined"
            class="rich-editor-content max-w-full overflow-x-auto bg-white p-4 text-sm leading-relaxed text-slate-900 outline-none sm:text-base"
            :class="[
                minHeightClass,
                disabled ? 'cursor-not-allowed bg-slate-50' : '',
            ]"
            @input="handleInput"
            @keyup="saveSelection"
            @mouseup="saveSelection"
            @blur="saveSelection"
            @paste="handlePaste"
        />
    </div>
</template>

<style scoped>
.rich-editor-content :deep(h3) {
    margin-top: 1rem;
    margin-bottom: 0.5rem;
    font-size: 1.125rem;
    font-weight: 600;
    line-height: 1.4;
    color: #0f172a;
}

.rich-editor-content :deep(h4) {
    margin-top: 0.875rem;
    margin-bottom: 0.375rem;
    font-size: 1rem;
    font-weight: 600;
    line-height: 1.4;
    color: #0f172a;
}

.rich-editor-content :deep(p) {
    margin-top: 0.375rem;
    margin-bottom: 0.375rem;
    line-height: 1.65;
}

.rich-editor-content :deep(strong) {
    font-weight: 600;
}

.rich-editor-content :deep(em) {
    font-style: italic;
}

.rich-editor-content :deep(u) {
    text-decoration: underline;
    text-underline-offset: 2px;
}

.rich-editor-content :deep(ul) {
    margin-top: 0.5rem;
    margin-bottom: 0.5rem;
    list-style-type: disc;
    padding-left: 1.25rem;
}

.rich-editor-content :deep(ol) {
    margin-top: 0.5rem;
    margin-bottom: 0.5rem;
    list-style-type: decimal;
    padding-left: 1.25rem;
}

.rich-editor-content :deep(li) {
    margin-top: 0.25rem;
    margin-bottom: 0.25rem;
}

.rich-editor-content :deep(table) {
    margin-top: 0.75rem;
    margin-bottom: 0.75rem;
    width: 100%;
    border-collapse: collapse;
    font-size: 0.875rem;
}

.rich-editor-content :deep(th),
.rich-editor-content :deep(td) {
    border: 1px solid #cbd5e1;
    padding: 0.5rem 0.75rem;
    text-align: left;
    vertical-align: top;
}

.rich-editor-content :deep(th) {
    background-color: #f8fafc;
    font-weight: 600;
    color: #0f172a;
}
</style>
