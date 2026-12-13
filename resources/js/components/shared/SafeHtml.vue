<script setup lang="ts">
defineProps<{
    html: string;
}>();
</script>

<template>
    <div
        class="safe-html max-w-full overflow-x-auto text-sm leading-relaxed text-slate-800 sm:text-base"
        v-html="html"
    />
</template>

<style scoped>
.safe-html :deep(h3) {
    margin-top: 1.25rem;
    margin-bottom: 0.5rem;
    font-size: 1.125rem;
    font-weight: 600;
    line-height: 1.4;
    color: #0f172a;
}

.safe-html :deep(h3:first-child) {
    margin-top: 0;
}

.safe-html :deep(h4) {
    margin-top: 1rem;
    margin-bottom: 0.375rem;
    font-size: 1rem;
    font-weight: 600;
    line-height: 1.4;
    color: #0f172a;
}

.safe-html :deep(h4:first-child) {
    margin-top: 0;
}

.safe-html :deep(p) {
    margin-top: 0.5rem;
    margin-bottom: 0.5rem;
    line-height: 1.65;
    color: #1e293b;
}

.safe-html :deep(p:first-child) {
    margin-top: 0;
}

.safe-html :deep(p:last-child) {
    margin-bottom: 0;
}

.safe-html :deep(strong) {
    font-weight: 600;
    color: #0f172a;
}

.safe-html :deep(em) {
    font-style: italic;
}

.safe-html :deep(u) {
    text-decoration: underline;
    text-underline-offset: 2px;
}

.safe-html :deep(ul) {
    margin-top: 0.5rem;
    margin-bottom: 0.5rem;
    list-style-type: disc;
    padding-left: 1.25rem;
}

.safe-html :deep(ol) {
    margin-top: 0.5rem;
    margin-bottom: 0.5rem;
    list-style-type: decimal;
    padding-left: 1.25rem;
}

.safe-html :deep(li) {
    margin-top: 0.25rem;
    margin-bottom: 0.25rem;
    line-height: 1.6;
}

.safe-html :deep(table) {
    margin-top: 0.75rem;
    margin-bottom: 0.75rem;
    width: 100%;
    border-collapse: collapse;
    font-size: 0.875rem;
}

.safe-html :deep(th),
.safe-html :deep(td) {
    border: 1px solid #cbd5e1;
    padding: 0.5rem 0.75rem;
    text-align: left;
    vertical-align: top;
}

.safe-html :deep(th) {
    background-color: #f8fafc;
    font-weight: 600;
    color: #0f172a;
}
</style>
