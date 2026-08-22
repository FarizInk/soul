<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { Menu, X } from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, provide, ref, watch } from 'vue';
import CommandPalette from '@/components/CommandPalette.vue';
import MobileBottomNav from '@/components/MobileBottomNav.vue';
import ResponsiveSidebar from '@/components/ResponsiveSidebar.vue';
import ThemeToggle from '@/components/ThemeToggle.vue';
import { useCommandPalette } from '@/composables/useCommandPalette';
import type { BreadcrumbItem } from '@/types';

const props = withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
        showMetaPanel?: boolean;
        metaPanelTitle?: string;
    }>(),
    {
        breadcrumbs: () => [],
        showMetaPanel: false,
        metaPanelTitle: 'Details',
    },
);

const { open: openPalette } = useCommandPalette();

// --- Responsive state (shared with ResponsiveSidebar via provide) ---
const isMobile = ref(false);
const isDesktop = computed(() => !isMobile.value);
const mobileNavOpen = ref(false);

const updateBreakpoint = () => {
    isMobile.value = typeof window !== 'undefined' && window.innerWidth < 1024;
};

const openMobileNav = () => {
    mobileNavOpen.value = true;
};
const closeMobileNav = () => {
    mobileNavOpen.value = false;
};

provide('isMobile', isMobile);
provide('isDesktop', isDesktop);
provide('openMobileNav', openMobileNav);
provide('closeMobileNav', closeMobileNav);

let mql: MediaQueryList | null = null;
const onMqlChange = () => updateBreakpoint();

onMounted(() => {
    updateBreakpoint();
    if (typeof window !== 'undefined' && window.matchMedia) {
        mql = window.matchMedia('(max-width: 1023px)');
        mql.addEventListener('change', onMqlChange);
    }
    window.addEventListener('keydown', onKeydown);
});
onUnmounted(() => {
    mql?.removeEventListener('change', onMqlChange);
    window.removeEventListener('keydown', onKeydown);
});

// Close drawer on navigation
const page = usePage();
watch(
    () => page.url,
    () => closeMobileNav(),
);

// Esc closes the mobile drawer (palette handles its own Esc)
function onKeydown(e: KeyboardEvent) {
    if (e.key === 'Escape' && mobileNavOpen.value) closeMobileNav();
}

// Current page title for the mobile top bar + folio
const mobileTitle = computed(() => {
    const crumbs = props.breadcrumbs;
    return crumbs.length > 0 ? crumbs[crumbs.length - 1].title : 'Soul';
});
</script>

<template>
    <!-- Body scrolls naturally (document scroll). The sidebar is a fixed
         thin icon-rail; content flows beside it with a left offset. -->
    <div>
        <!-- Desktop/Tablet: fixed thin icon rail (the "book spine") -->
        <aside
            class="bg-surface-1/80 border-border fixed left-0 top-0 z-40 hidden h-svh w-14 flex-col border-r backdrop-blur-sm lg:flex"
        >
            <ResponsiveSidebar />
        </aside>

        <!-- Content offset for the fixed rail -->
        <div class="lg:pl-14">
            <main
                class="mx-auto flex min-h-svh w-full max-w-6xl flex-col px-6 pb-20 pt-4 lg:px-12 lg:pb-12 lg:pt-6 xl:pr-72"
                :class="{ 'xl:pr-72': showMetaPanel }"
            >
                <!-- Mobile top bar (sticky) -->
                <header
                    class="bg-surface-1/80 border-border sticky top-0 z-30 mb-2 flex h-14 shrink-0 items-center justify-between rounded-lg px-3 backdrop-blur-sm lg:hidden"
                >
                    <button
                        @click="openMobileNav"
                        class="text-ink-muted hover:text-ink hover:bg-surface-2 rounded-lg p-2 transition-colors"
                        aria-label="Open menu"
                    >
                        <Menu :size="22" />
                    </button>
                    <span class="text-ink text-sm font-medium truncate">{{ mobileTitle }}</span>
                    <div class="flex items-center gap-1">
                        <button
                            @click="openPalette"
                            class="text-ink-muted hover:text-ink hover:bg-surface-2 rounded-lg p-2 transition-colors"
                            aria-label="Search"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="11" cy="11" r="8"></circle>
                                <path d="m21 21-4.3-4.3"></path>
                            </svg>
                        </button>
                        <ThemeToggle />
                    </div>
                </header>

                <!-- Desktop top bar with breadcrumbs (sticky) -->
                <header
                    class="bg-surface-1/80 border-border sticky top-0 z-30 mb-4 hidden h-14 shrink-0 items-center justify-between rounded-lg px-4 backdrop-blur-sm lg:mb-6 lg:flex"
                >
                    <div class="flex items-center gap-2">
                        <template v-if="breadcrumbs.length > 0">
                            <template v-for="(crumb, index) in breadcrumbs" :key="index">
                                <span
                                    v-if="index > 0"
                                    class="text-ink-subdued"
                                >/</span>
                                <component
                                    :is="crumb.href ? 'a' : 'span'"
                                    :href="crumb.href"
                                    class="text-ink-muted hover:text-ink truncate text-sm transition-colors"
                                    :class="{ 'text-ink font-medium': index === breadcrumbs.length - 1 }"
                                >
                                    {{ crumb.title }}
                                </component>
                            </template>
                        </template>
                        <h1 v-else class="text-ink font-display text-lg">Soul</h1>
                    </div>

                    <!-- Right side: folio signature + search + theme -->
                    <div class="flex items-center gap-3">
                        <span class="text-ink-subdued hidden font-mono text-[10px] tracking-wide lg:block">
                            soul · {{ mobileTitle }}
                        </span>
                        <button
                            @click="openPalette"
                            class="text-ink-muted hover:text-ink hover:bg-surface-2 border-border hidden items-center gap-2 rounded-md border px-3 py-1.5 text-xs transition-colors sm:flex"
                        >
                            <span>Search</span>
                            <kbd class="text-ink-subdued bg-surface-3 rounded px-1 py-0.5 text-[10px]">⌘K</kbd>
                        </button>
                        <ThemeToggle />
                    </div>
                </header>

                <!-- Page content. NO overflow-auto — body scrolls the document.
                     .tv-page keeps view-transition-name for the Inertia transition. -->
                <div class="tv-page min-h-0 flex-1">
                    <slot />
                </div>

                <!-- Mobile bottom nav (fixed) -->
                <MobileBottomNav class="fixed bottom-0 inset-x-0 z-30 lg:hidden" />
            </main>
        </div>

        <!-- Meta panel: fixed right rail (xl+). Floats over the right margin;
             content reserves space via xl:pr-72 on <main> when shown. -->
        <aside
            v-if="showMetaPanel"
            class="bg-surface-1/80 border-border fixed right-0 top-0 z-30 hidden h-svh w-72 flex-col border-l backdrop-blur-sm xl:flex"
        >
            <div class="flex h-full flex-col">
                <div class="border-border flex h-14 shrink-0 items-center border-b px-4">
                    <span class="text-ink text-sm font-medium">{{ metaPanelTitle }}</span>
                </div>
                <div class="flex-1 overflow-auto p-4">
                    <slot name="metaPanel" />
                </div>
            </div>
        </aside>

        <!-- Mobile drawer (overlay + sliding panel) -->
        <Teleport to="body">
            <Transition name="drawer">
                <div
                    v-if="mobileNavOpen"
                    class="fixed inset-0 z-[90] lg:hidden"
                >
                    <div
                        class="bg-black/60 absolute inset-0 backdrop-blur-sm"
                        @click="closeMobileNav"
                    />
                    <aside
                        class="bg-surface-1 border-border absolute inset-y-0 left-0 flex w-72 flex-col border-r"
                    >
                        <div class="flex items-center justify-end p-2">
                            <button
                                @click="closeMobileNav"
                                class="text-ink-muted hover:text-ink hover:bg-surface-2 rounded-lg p-2 transition-colors"
                                aria-label="Close menu"
                            >
                                <X :size="20" />
                            </button>
                        </div>
                        <div class="flex-1 overflow-y-auto">
                            <ResponsiveSidebar />
                        </div>
                    </aside>
                </div>
            </Transition>
        </Teleport>

        <!-- Command Palette (global) -->
        <CommandPalette />
    </div>
</template>

<style scoped>
.drawer-enter-active,
.drawer-leave-active {
    transition: opacity 0.2s ease;
}
.drawer-enter-active aside,
.drawer-leave-active aside {
    transition: transform 0.25s cubic-bezier(0.22, 1, 0.36, 1);
}
.drawer-enter-from,
.drawer-leave-to {
    opacity: 0;
}
.drawer-enter-from aside,
.drawer-leave-to aside {
    transform: translateX(-100%);
}
@media (prefers-reduced-motion: reduce) {
    .drawer-enter-active,
    .drawer-leave-active,
    .drawer-enter-active aside,
    .drawer-leave-active aside {
        transition: none;
    }
}
</style>