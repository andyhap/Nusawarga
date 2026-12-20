<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { createReusableTemplate } from '@vueuse/core';
import { Bell, ChevronDown, KeyRound, LogOut, Menu, User } from '@lucide/vue';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import FlashToast from '@/components/FlashToast.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import {
    LAINNYA_NAV_ITEMS,
    UTAMA_NAV_ITEMS,
    getNavItemCount,
    getPengurusNavItems,
    getPengurusPendingTotal,
    isNavActive,
    type NavGroupDefinition,
    type NavItemDefinition,
} from '@/lib/navigation';
import { home, logout } from '@/routes';
import { index as notificationsIndex } from '@/routes/notifications';
import { edit as editPassword } from '@/routes/password';
import type { BreadcrumbItem } from '@/types';
import { useRtLabel } from '@/lib/rtLabel';

const rtLabel = useRtLabel();

const { breadcrumbs = [] } = defineProps<{
    breadcrumbs?: BreadcrumbItem[];
}>();

const page = usePage();
const menuOpen = ref(false);
const loggingOut = ref(false);

const [DefineNavGroups, ReuseNavGroups] = createReusableTemplate<{
    groups: readonly NavGroupDefinition[];
    onNavigate?: () => void;
}>();

const user = computed(() => page.props.auth?.user ?? null);
const isForcedPasswordChange = computed(
    () => user.value?.must_change_password === true,
);
const counts = computed(() => page.props.counts);
const unreadNotificationsCount = computed(() => {
    const value = counts.value?.notifikasi_belum_dibaca ?? 0;
    return value > 0 ? value : 0;
});

const pengurusItems = computed(() => getPengurusNavItems(page.props.nav));
const pengurusPendingTotal = computed(() =>
    getPengurusPendingTotal(pengurusItems.value, counts.value),
);

const sidebarGroups = computed<NavGroupDefinition[]>(() => {
    const groups: NavGroupDefinition[] = [
        { id: 'utama', label: 'Utama', items: UTAMA_NAV_ITEMS },
        { id: 'lainnya', label: 'Lainnya', items: LAINNYA_NAV_ITEMS },
    ];

    if (pengurusItems.value.length > 0) {
        groups.push({
            id: 'pengurus',
            label: 'Pengurus',
            items: pengurusItems.value,
        });
    }

    return groups;
});

const drawerGroups = computed<NavGroupDefinition[]>(() => {
    const groups: NavGroupDefinition[] = [
        { id: 'lainnya', label: 'Lainnya', items: LAINNYA_NAV_ITEMS },
    ];

    if (pengurusItems.value.length > 0) {
        groups.push({
            id: 'pengurus',
            label: 'Pengurus',
            items: pengurusItems.value,
        });
    }

    return groups;
});

const hasActiveSecondaryRoute = computed(() => {
    const url = page.url;
    return (
        LAINNYA_NAV_ITEMS.some((item) => isNavActive(url, item)) ||
        pengurusItems.value.some((item) => isNavActive(url, item))
    );
});

const isNotificationsActive = computed(() =>
    isNavActive(page.url, { href: notificationsIndex.url() }),
);

function formatBadgeCount(count: number): string {
    return count > 99 ? '99+' : String(count);
}

function itemBadgeCount(item: NavItemDefinition): number {
    return getNavItemCount(item, counts.value);
}

function closeMenu(): void {
    menuOpen.value = false;
}

function handleLogout(): void {
    if (loggingOut.value) {
        return;
    }
    loggingOut.value = true;
    router.flushAll();
    router.post(
        logout().url,
        {},
        {
            onFinish: () => {
                loggingOut.value = false;
            },
        },
    );
}

watch(
    () => page.url,
    () => {
        menuOpen.value = false;
    },
);

let desktopMediaQuery: MediaQueryList | null = null;

function handleBreakpointChange(event: MediaQueryListEvent): void {
    if (event.matches) {
        menuOpen.value = false;
    }
}

onMounted(() => {
    if (typeof window === 'undefined') {
        return;
    }
    desktopMediaQuery = window.matchMedia('(min-width: 1024px)');
    desktopMediaQuery.addEventListener('change', handleBreakpointChange);
});

onUnmounted(() => {
    desktopMediaQuery?.removeEventListener('change', handleBreakpointChange);
});
</script>

<template>
    <DefineNavGroups v-slot="{ groups, onNavigate }">
        <div class="space-y-6">
            <div
                v-for="(group, groupIndex) in groups"
                :key="group.id"
                :class="
                    groupIndex > 0 && group.id === 'pengurus'
                        ? 'border-t border-slate-200 pt-5'
                        : ''
                "
            >
                <p
                    class="mb-2 px-3 text-xs font-semibold tracking-wide text-slate-600"
                >
                    {{ group.label }}
                </p>
                <ul class="space-y-1">
                    <li v-for="item in group.items" :key="item.href">
                        <Link
                            :href="item.href"
                            :aria-current="
                                isNavActive(page.url, item) ? 'page' : undefined
                            "
                            class="group flex min-h-11 items-center gap-3 rounded-xl border-l-4 px-3 py-2 text-sm transition-colors duration-200 ease-out focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:outline-none"
                            :class="
                                isNavActive(page.url, item)
                                    ? 'border-emerald-700 bg-emerald-50 font-semibold text-emerald-700'
                                    : 'border-transparent font-medium text-slate-700 hover:bg-slate-100 hover:text-slate-900 active:bg-slate-200/70'
                            "
                            @click="onNavigate?.()"
                        >
                            <component
                                :is="item.icon"
                                class="size-5 shrink-0 transition duration-200 ease-out motion-safe:group-hover:translate-x-0.5 motion-safe:group-focus-visible:translate-x-0.5 motion-safe:group-active:scale-95"
                                :class="
                                    isNavActive(page.url, item)
                                        ? 'text-emerald-700'
                                        : 'text-slate-500 group-hover:text-slate-700'
                                "
                                aria-hidden="true"
                            />
                            <span class="min-w-0 flex-1 truncate">{{
                                item.title
                            }}</span>
                            <span
                                v-if="itemBadgeCount(item) > 0"
                                class="ml-auto inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-emerald-700 px-1.5 text-xs font-semibold text-white tabular-nums"
                            >
                                {{ formatBadgeCount(itemBadgeCount(item)) }}
                            </span>
                        </Link>
                    </li>
                </ul>
            </div>
        </div>
    </DefineNavGroups>

    <div class="flex min-h-dvh flex-col bg-slate-100 text-slate-900">
        <template v-if="isForcedPasswordChange">
            <header
                class="sticky top-0 z-30 h-16 shrink-0 border-b border-slate-200 bg-white"
            >
                <div
                    class="mx-auto flex h-full max-w-5xl items-center justify-between gap-4 px-4 sm:px-6"
                >
                    <AppLogo />

                    <Button
                        type="button"
                        variant="outline"
                        class="min-h-11 gap-2 rounded-xl border-slate-200 bg-white px-4 text-slate-700 hover:bg-slate-100 hover:text-slate-900"
                        :disabled="loggingOut"
                        data-test="logout-button"
                        @click="handleLogout"
                    >
                        <LogOut class="size-4" aria-hidden="true" />
                        <span>Keluar</span>
                    </Button>
                </div>
            </header>

            <main class="min-w-0 flex-1 overflow-x-clip pb-8">
                <slot />
            </main>
        </template>

        <template v-else>
            <aside
                aria-label="Navigasi samping"
                class="hidden lg:fixed lg:inset-y-0 lg:left-0 lg:z-40 lg:flex lg:w-64 lg:flex-col lg:border-r lg:border-slate-200 lg:bg-white"
            >
                <div
                    class="flex h-16 shrink-0 items-center border-b border-slate-200 px-4"
                >
                    <Link
                        :href="home()"
                        class="flex min-h-11 w-full items-center rounded-xl px-2 focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:outline-none"
                    >
                        <AppLogo />
                    </Link>
                </div>

                <nav
                    aria-label="Navigasi utama"
                    class="flex-1 overflow-y-auto px-3 py-4"
                >
                    <ReuseNavGroups :groups="sidebarGroups" />
                </nav>
            </aside>

            <header
                class="sticky top-0 z-30 h-16 shrink-0 border-b border-slate-200 bg-white lg:pl-64"
            >
                <div
                    class="flex h-full items-center justify-between gap-3 px-4 sm:px-6"
                >
                    <div class="flex min-w-0 items-center">
                        <Link
                            :href="home()"
                            class="flex min-h-11 items-center rounded-xl pr-2 focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:outline-none lg:hidden"
                        >
                            <AppLogo />
                        </Link>

                        <div class="hidden min-w-0 lg:flex lg:items-center">
                            <Breadcrumbs
                                v-if="breadcrumbs && breadcrumbs.length > 0"
                                :breadcrumbs="breadcrumbs"
                            />
                            <span
                                v-else
                                class="truncate text-sm font-medium text-slate-700"
                            >
                                {{ rtLabel }}
                            </span>
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
                        <Link
                            :href="notificationsIndex()"
                            aria-label="Notifikasi"
                            :aria-current="
                                isNotificationsActive ? 'page' : undefined
                            "
                            class="relative inline-flex min-h-11 min-w-11 items-center justify-center rounded-xl transition-colors focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:outline-none"
                            :class="
                                isNotificationsActive
                                    ? 'bg-emerald-50 text-emerald-700'
                                    : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900 active:bg-slate-200/70'
                            "
                        >
                            <Bell class="size-5" aria-hidden="true" />
                            <span
                                v-if="unreadNotificationsCount > 0"
                                class="absolute top-1.5 right-1.5 inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-emerald-700 px-1 text-[11px] leading-none font-semibold text-white tabular-nums"
                            >
                                {{ formatBadgeCount(unreadNotificationsCount) }}
                            </span>
                            <span
                                v-if="unreadNotificationsCount > 0"
                                class="sr-only"
                            >
                                ({{ unreadNotificationsCount }} belum dibaca)
                            </span>
                        </Link>

                        <DropdownMenu v-if="user">
                            <DropdownMenuTrigger as-child>
                                <button
                                    type="button"
                                    aria-label="Menu akun"
                                    class="inline-flex min-h-11 min-w-11 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-2.5 text-sm font-medium text-slate-800 transition-colors hover:bg-slate-100 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:outline-none active:bg-slate-200/70 sm:px-3"
                                    data-test="account-menu-button"
                                >
                                    <span
                                        class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700"
                                    >
                                        <User
                                            class="size-4"
                                            aria-hidden="true"
                                        />
                                    </span>
                                    <span
                                        class="hidden max-w-36 truncate sm:inline"
                                    >
                                        {{ user.display_name }}
                                    </span>
                                    <ChevronDown
                                        class="hidden size-4 text-slate-500 sm:inline"
                                        aria-hidden="true"
                                    />
                                </button>
                            </DropdownMenuTrigger>

                            <DropdownMenuContent
                                align="end"
                                :side-offset="6"
                                class="w-64 rounded-2xl border border-slate-200 bg-white p-1.5 shadow-md"
                            >
                                <DropdownMenuLabel
                                    class="px-3 py-2 font-normal"
                                >
                                    <p
                                        class="truncate text-sm font-semibold text-slate-900"
                                    >
                                        {{ user.display_name }}
                                    </p>
                                    <p class="truncate text-xs text-slate-600">
                                        @{{ user.username }}
                                    </p>
                                </DropdownMenuLabel>

                                <DropdownMenuSeparator
                                    class="my-1 bg-slate-200"
                                />

                                <DropdownMenuGroup>
                                    <DropdownMenuItem :as-child="true">
                                        <Link
                                            :href="editPassword()"
                                            class="flex min-h-11 w-full cursor-pointer items-center gap-2.5 rounded-xl px-3 py-2 text-sm text-slate-700 hover:bg-slate-100 hover:text-slate-900 focus:bg-slate-100 focus:text-slate-900"
                                        >
                                            <KeyRound
                                                class="size-4 text-slate-500"
                                                aria-hidden="true"
                                            />
                                            <span>Ganti Kata Sandi</span>
                                        </Link>
                                    </DropdownMenuItem>
                                </DropdownMenuGroup>

                                <DropdownMenuSeparator
                                    class="my-1 bg-slate-200"
                                />

                                <DropdownMenuItem :as-child="true">
                                    <button
                                        type="button"
                                        :disabled="loggingOut"
                                        class="flex min-h-11 w-full cursor-pointer items-center gap-2.5 rounded-xl px-3 py-2 text-left text-sm font-medium text-red-700 hover:bg-red-50 focus:bg-red-50 focus:text-red-700"
                                        data-test="logout-button"
                                        @click="handleLogout"
                                    >
                                        <LogOut
                                            class="size-4 text-red-700"
                                            aria-hidden="true"
                                        />
                                        <span>Keluar</span>
                                    </button>
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </div>
                </div>
            </header>

            <main
                class="min-w-0 flex-1 overflow-x-clip pb-[calc(5.5rem+env(safe-area-inset-bottom))] lg:pb-8 lg:pl-64"
            >
                <slot />
            </main>

            <Sheet v-model:open="menuOpen">
                <nav
                    aria-label="Navigasi bawah"
                    class="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200 bg-white pb-[env(safe-area-inset-bottom)] lg:hidden"
                >
                    <div class="mx-auto grid max-w-xl grid-cols-5">
                        <Link
                            v-for="item in UTAMA_NAV_ITEMS"
                            :key="item.href"
                            :href="item.href"
                            :aria-current="
                                isNavActive(page.url, item) ? 'page' : undefined
                            "
                            class="group relative flex min-h-14 flex-col items-center justify-center gap-1 px-1 py-1.5 text-[11px] leading-tight transition-colors duration-200 ease-out focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:outline-none focus-visible:ring-inset"
                            :class="
                                isNavActive(page.url, item)
                                    ? 'bg-emerald-50/70 font-semibold text-emerald-700'
                                    : 'font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 active:bg-slate-100'
                            "
                        >
                            <span
                                v-if="isNavActive(page.url, item)"
                                aria-hidden="true"
                                class="absolute inset-x-3 top-0 h-0.5 rounded-b-full bg-emerald-700 duration-200 ease-out motion-safe:animate-in motion-safe:fade-in-0"
                            />
                            <component
                                :is="item.icon"
                                class="size-5 shrink-0 transition duration-200 ease-out motion-safe:group-hover:-translate-y-0.5 motion-safe:group-focus-visible:-translate-y-0.5 motion-safe:group-active:scale-95"
                                aria-hidden="true"
                            />
                            <span class="max-w-full truncate">{{
                                item.mobileShort ?? item.title
                            }}</span>
                        </Link>

                        <SheetTrigger as-child>
                            <button
                                type="button"
                                class="group relative flex min-h-14 flex-col items-center justify-center gap-1 px-1 py-1.5 text-[11px] leading-tight transition-colors duration-200 ease-out focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:outline-none focus-visible:ring-inset"
                                :class="
                                    hasActiveSecondaryRoute || menuOpen
                                        ? 'bg-emerald-50/70 font-semibold text-emerald-700'
                                        : 'font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 active:bg-slate-100'
                                "
                                data-test="mobile-menu-button"
                            >
                                <span
                                    v-if="hasActiveSecondaryRoute"
                                    aria-hidden="true"
                                    class="absolute inset-x-3 top-0 h-0.5 rounded-b-full bg-emerald-700 duration-200 ease-out motion-safe:animate-in motion-safe:fade-in-0"
                                />
                                <span
                                    class="relative inline-flex transition duration-200 ease-out motion-safe:group-hover:-translate-y-0.5 motion-safe:group-focus-visible:-translate-y-0.5 motion-safe:group-active:scale-95"
                                >
                                    <Menu
                                        class="size-5 shrink-0"
                                        aria-hidden="true"
                                    />
                                    <span
                                        v-if="pengurusPendingTotal > 0"
                                        class="absolute -top-1.5 -right-2.5 inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-emerald-700 px-1 text-[10px] leading-none font-semibold text-white tabular-nums"
                                    >
                                        {{
                                            formatBadgeCount(
                                                pengurusPendingTotal,
                                            )
                                        }}
                                    </span>
                                </span>
                                <span>Menu</span>
                                <span
                                    v-if="pengurusPendingTotal > 0"
                                    class="sr-only"
                                >
                                    ({{ pengurusPendingTotal }} antrian
                                    pengurus)
                                </span>
                            </button>
                        </SheetTrigger>
                    </div>
                </nav>

                <SheetContent
                    id="mobile-nav-drawer"
                    side="bottom"
                    class="max-h-[85dvh] overflow-y-auto rounded-t-2xl border-slate-200 bg-white p-5 pb-[calc(1.25rem+env(safe-area-inset-bottom))]"
                >
                    <div class="mx-auto w-full max-w-lg space-y-5">
                        <SheetHeader class="p-0 pr-10 text-left">
                            <SheetTitle
                                class="text-base font-semibold text-slate-900"
                            >
                                {{
                                    pengurusItems.length > 0
                                        ? 'Menu'
                                        : 'Menu Lainnya'
                                }}
                            </SheetTitle>
                            <SheetDescription class="sr-only">
                                Daftar menu navigasi tambahan dan pengurus
                            </SheetDescription>
                        </SheetHeader>

                        <ReuseNavGroups
                            :groups="drawerGroups"
                            :on-navigate="closeMenu"
                        />
                    </div>
                </SheetContent>
            </Sheet>
        </template>

        <FlashToast />
    </div>
</template>
