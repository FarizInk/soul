<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Home, BookOpen, Wallet, Folder, Menu } from 'lucide-vue-next';
import { computed, inject } from 'vue';
import { dashboard } from '@/routes';
import finance from '@/routes/finance';
import notes from '@/routes/notes';
import tags from '@/routes/tags';

const page = usePage();
const currentUrl = computed(() => page.url);
const openMobileNav = inject<() => void>('openMobileNav', () => {});

const isActive = (href: string) =>
    currentUrl.value === href || currentUrl.value.startsWith(href + '/');

// Primary nav items — "More" opens the mobile drawer (full nav + tools)
const primaryItems = [
    { title: 'Home', href: dashboard().url, icon: Home },
    { title: 'Notes', href: notes.index().url, icon: BookOpen },
    { title: 'Finance', href: finance.index().url, icon: Wallet },
    { title: 'Tags', href: tags.index().url, icon: Folder },
];
</script>

<template>
    <nav
        class="bg-surface-1 border-border flex items-stretch justify-around border-t pb-[env(safe-area-inset-bottom)]"
        aria-label="Primary"
    >
        <Link
            v-for="item in primaryItems"
            :key="item.title"
            :href="item.href"
            class="group flex flex-1 flex-col items-center justify-center gap-1 py-2 transition-colors"
            :class="isActive(item.href) ? 'text-primary' : 'text-ink-muted hover:text-ink'"
        >
            <span
                class="flex h-8 w-14 items-center justify-center rounded-full transition-colors"
                :class="isActive(item.href) ? 'bg-primary/15' : 'group-hover:bg-surface-2 group-active:bg-surface-3'"
            >
                <component
                    :is="item.icon"
                    :size="20"
                    class="transition-transform group-active:scale-90"
                    :stroke-width="isActive(item.href) ? 2.4 : 2"
                />
            </span>
            <span class="text-[10px] font-medium">{{ item.title }}</span>
        </Link>

        <!-- More: opens the mobile drawer (full nav + tools + quick actions) -->
        <button
            type="button"
            @click="openMobileNav"
            class="group flex flex-1 flex-col items-center justify-center gap-1 py-2 text-ink-muted transition-colors hover:text-ink"
            aria-label="Open menu"
        >
            <span class="flex h-8 w-14 items-center justify-center rounded-full transition-colors group-hover:bg-surface-2 group-active:bg-surface-3">
                <Menu :size="20" class="transition-transform group-active:scale-90" />
            </span>
            <span class="text-[10px] font-medium">More</span>
        </button>
    </nav>
</template>
