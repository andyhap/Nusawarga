<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { MapPin, MessageCircle, Phone, PhoneCall } from '@lucide/vue';
import { computed, ref } from 'vue';
import { EmptyState } from '@/components/shared';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import type {
    EmergencyContactCategory,
    KontakDaruratIndexProps,
} from '@/types/pages/Informasi';

const props = defineProps<KontakDaruratIndexProps>();

const filtering = ref(false);

const categoryLabelMap = computed(() => {
    const map = new Map<EmergencyContactCategory, string>();

    for (const option of props.categories) {
        map.set(option.value, option.label);
    }

    return map;
});

const filterOptions = computed<
    Array<{ value: 'semua' | EmergencyContactCategory; label: string }>
>(() => [{ value: 'semua', label: 'Semua' }, ...props.categories]);

const isFiltered = computed(() => props.filters.category !== 'semua');

function categoryLabel(category: EmergencyContactCategory): string {
    return categoryLabelMap.value.get(category) ?? category;
}

function safePhoneHref(href: string | null): string | null {
    if (typeof href !== 'string') {
        return null;
    }

    const trimmed = href.trim();

    if (!trimmed.startsWith('tel:')) {
        return null;
    }

    return /^tel:[0-9+]+$/.test(trimmed) ? trimmed : null;
}

function safeWhatsappHref(href: string | null): string | null {
    if (typeof href !== 'string') {
        return null;
    }

    const trimmed = href.trim();

    if (!trimmed.startsWith('https://wa.me/')) {
        return null;
    }

    return /^https:\/\/wa\.me\/[0-9]+$/.test(trimmed) ? trimmed : null;
}

function applyCategoryFilter(
    category: 'semua' | EmergencyContactCategory,
): void {
    if (category === props.filters.category || filtering.value) {
        return;
    }

    router.get('/kontak-darurat', category === 'semua' ? {} : { category }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onStart: () => {
            filtering.value = true;
        },
        onFinish: () => {
            filtering.value = false;
        },
    });
}
</script>

<template>
    <Head title="Kontak Darurat" />

    <div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6">
        <header class="space-y-1">
            <h1
                class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl"
            >
                Kontak Darurat
            </h1>
            <p class="text-sm text-slate-600">
                Nomor layanan darurat dan fasilitas umum yang dapat dihubungi
                langsung dalam satu ketukan.
            </p>
        </header>

        <div class="flex flex-wrap items-center gap-2">
            <div
                role="group"
                aria-label="Filter kategori kontak darurat"
                class="flex flex-wrap items-center gap-2"
            >
                <Button
                    v-for="option in filterOptions"
                    :key="option.value"
                    type="button"
                    :variant="
                        props.filters.category === option.value
                            ? 'default'
                            : 'outline'
                    "
                    :aria-pressed="props.filters.category === option.value"
                    :disabled="filtering"
                    class="min-h-11 rounded-xl px-4 text-sm font-medium"
                    :class="
                        props.filters.category === option.value
                            ? 'border-[#047857] bg-[#047857] text-white hover:bg-[#065F46]'
                            : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50 hover:text-slate-900'
                    "
                    @click="applyCategoryFilter(option.value)"
                >
                    {{ option.label }}
                </Button>
            </div>

            <Spinner v-if="filtering" class="size-4 shrink-0 text-[#047857]" />
        </div>

        <EmptyState
            v-if="props.contacts.length === 0"
            :icon="PhoneCall"
            :title="
                isFiltered
                    ? 'Belum ada kontak pada kategori ini'
                    : 'Belum ada kontak darurat terdaftar'
            "
            :description="
                isFiltered
                    ? 'Coba pilih kategori lain atau tampilkan semua daftar kontak darurat.'
                    : 'Daftar kontak darurat akan ditampilkan di sini setelah ditambahkan oleh pengurus RT.'
            "
        >
            <template v-if="isFiltered" #action>
                <Button
                    type="button"
                    variant="outline"
                    class="min-h-11 rounded-xl border-slate-200 bg-white px-4 text-slate-800"
                    @click="applyCategoryFilter('semua')"
                >
                    Tampilkan Semua Kategori
                </Button>
            </template>
        </EmptyState>

        <div v-else class="grid gap-4 sm:grid-cols-2">
            <article
                v-for="contact in props.contacts"
                :key="contact.public_id"
                class="flex flex-col justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5"
            >
                <div class="space-y-2.5">
                    <span
                        class="inline-flex w-fit items-center rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700"
                    >
                        {{ categoryLabel(contact.category) }}
                    </span>

                    <div class="space-y-1">
                        <h2
                            class="text-base font-semibold break-words text-slate-900 sm:text-lg"
                        >
                            {{ contact.name }}
                        </h2>
                        <p
                            class="font-mono text-sm font-semibold tracking-tight text-slate-800 tabular-nums"
                        >
                            {{ contact.phone }}
                        </p>
                    </div>

                    <p
                        v-if="contact.address"
                        class="flex items-start gap-1.5 text-xs leading-relaxed text-slate-600 sm:text-sm"
                    >
                        <MapPin
                            class="mt-0.5 size-4 shrink-0 text-slate-500"
                            aria-hidden="true"
                        />
                        <span class="min-w-0 break-words">{{
                            contact.address
                        }}</span>
                    </p>
                </div>

                <div
                    v-if="
                        safePhoneHref(contact.phone_href) ||
                        safeWhatsappHref(contact.whatsapp_href)
                    "
                    class="flex flex-col gap-2 pt-1 sm:flex-row sm:flex-wrap"
                >
                    <a
                        v-if="safePhoneHref(contact.phone_href)"
                        :href="safePhoneHref(contact.phone_href)!"
                        class="inline-flex min-h-11 flex-1 items-center justify-center gap-2 rounded-xl bg-[#047857] px-4 text-sm font-semibold text-white transition-colors hover:bg-[#065F46] focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:ring-offset-2 focus-visible:outline-none"
                    >
                        <Phone class="size-4 shrink-0" aria-hidden="true" />
                        <span>Telepon</span>
                    </a>

                    <a
                        v-if="safeWhatsappHref(contact.whatsapp_href)"
                        :href="safeWhatsappHref(contact.whatsapp_href)!"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-11 flex-1 items-center justify-center gap-2 rounded-xl border border-emerald-300 bg-[#ECFDF5] px-4 text-sm font-semibold text-[#047857] transition-colors hover:bg-[#D1FAE5] focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:ring-offset-2 focus-visible:outline-none"
                    >
                        <MessageCircle
                            class="size-4 shrink-0"
                            aria-hidden="true"
                        />
                        <span>WhatsApp</span>
                    </a>
                </div>
            </article>
        </div>
    </div>
</template>
