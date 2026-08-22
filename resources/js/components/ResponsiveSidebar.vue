<script setup lang="ts">
import { Link, usePage, router } from '@inertiajs/vue3';
import { Ghost, LogOut, ChevronRight } from 'lucide-vue-next';
import type { Ref } from 'vue';
import { ref, computed, inject } from 'vue';
import { navGroups, settingsItem } from '@/config/nav';
import { home } from '@/routes';

// Inject state from FluidAppLayout. `isMobile` decides rail (desktop) vs
// drawer (mobile) rendering. `rail` (Task #7) toggles the thin icon-rail mode.
const isMobile = inject<Ref<boolean>>('isMobile', ref(false));

const page = usePage();
const currentUrl = computed(() => page.url);
const isActive = (href: string) =>
    currentUrl.value === href || currentUrl.value.startsWith(href + '/');

const user = computed(
    () => page.props.auth.user as unknown as { name?: string; email?: string },
);

const logout = () => {
    router.post('/logout');
};

// In the desktop icon rail we only show the Chapters + Tools groups (the
// "New" quick-actions are not icon-rail entries — they live in the drawer /
// palette / dashboard). The drawer shows all groups with labels.
const railGroups = navGroups.filter((g) => g.id !== 'new');
</script>

<template>
    <!-- Desktop/Tablet: icon rail (fixed by FluidAppLayout) -->
    <template v-if="!isMobile">
        <!-- Masthead -->
        <Link :href="home().url" class="group flex h-14 shrink-0 items-center justify-center" title="Soul">
            <div
                class="text-primary flex size-9 shrink-0 items-center justify-center rounded-md border border-border bg-card transition-colors group-hover:border-primary/40"
            >
                <Ghost :size="20" />
            </div>
        </Link>

        <!-- Chapters + Tools (icon-only rail) -->
        <nav class="flex-1 overflow-y-auto px-2 py-3">
            <template v-for="group in railGroups" :key="group.id">
                <div
                    v-if="group.id === 'tools' && railGroups[0]"
                    class="bg-border mx-2 my-3 h-px"
                />
                <div class="space-y-0.5">
                    <Link
                        v-for="item in group.items"
                        :key="item.id"
                        :href="item.href"
                        class="group relative flex h-10 items-center justify-center rounded-md transition-colors"
                        :class="
                            isActive(item.href)
                                ? 'text-primary bg-surface-2'
                                : 'text-ink-muted hover:text-ink hover:bg-surface-2'
                        "
                        :title="item.title"
                    >
                        <span
                            v-if="isActive(item.href)"
                            class="bg-primary absolute left-0 top-1/2 h-5 w-px -translate-y-1/2"
                        />
                        <component :is="item.icon" class="size-4 shrink-0" />
                    </Link>
                </div>
            </template>
        </nav>

        <!-- Reader -->
        <div class="shrink-0 p-2">
            <Link
                :href="settingsItem.href"
                class="hover:bg-surface-2 group flex h-10 items-center justify-center rounded-md transition-colors"
                :title="user?.name"
            >
                <div
                    class="text-primary-foreground bg-primary flex size-8 items-center justify-center rounded-full text-xs font-medium"
                >
                    {{ user?.name?.charAt(0).toUpperCase() || 'U' }}
                </div>
            </Link>
            <button
                @click="logout"
                class="text-ink-muted hover:text-danger mt-1 flex h-9 w-full items-center justify-center rounded-md transition-colors"
                title="Sign out"
            >
                <LogOut :size="16" />
            </button>
        </div>
    </template>

    <!-- Mobile: drawer (full labels, all groups) -->
    <template v-else>
        <div class="border-border flex h-16 shrink-0 items-center border-b px-5">
            <div class="flex items-center gap-3">
                <div
                    class="text-primary flex size-9 shrink-0 items-center justify-center rounded-md border border-border bg-card"
                >
                    <Ghost :size="20" />
                </div>
                <div class="flex flex-col leading-none">
                    <span class="text-ink font-display text-base">Soul</span>
                    <span class="text-ink-subdued mt-0.5 font-mono text-[10px]">personal cms</span>
                </div>
            </div>
        </div>

        <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-5">
            <div v-for="group in navGroups" :key="group.id">
                <p class="text-ink-subdued mb-1 px-3 font-display text-xs italic">{{ group.label }}</p>
                <div class="space-y-0.5">
                    <Link
                        v-for="item in group.items"
                        :key="item.id"
                        :href="item.href"
                        class="group relative flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-colors"
                        :class="
                            isActive(item.href)
                                ? 'text-ink bg-surface-2'
                                : 'text-ink-muted hover:text-ink hover:bg-surface-2'
                        "
                    >
                        <span v-if="isActive(item.href)" class="bg-primary absolute left-0 top-1/2 h-5 w-px -translate-y-1/2" />
                        <component :is="item.icon" class="size-4 shrink-0" :class="isActive(item.href) ? 'text-primary' : ''" />
                        <span :class="isActive(item.href) ? 'font-medium' : ''">{{ item.title }}</span>
                    </Link>
                </div>
            </div>
        </nav>

        <div class="border-border border-t p-3">
            <Link :href="settingsItem.href" class="hover:bg-surface-2 group flex items-center gap-3 rounded-md px-2 py-2 transition-colors">
                <div class="text-primary-foreground bg-primary flex size-8 shrink-0 items-center justify-center rounded-full text-xs font-medium">
                    {{ user?.name?.charAt(0).toUpperCase() || 'U' }}
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-ink truncate text-sm">{{ user?.name }}</p>
                    <p class="text-ink-muted truncate text-xs">{{ user?.email }}</p>
                </div>
                <ChevronRight :size="14" class="text-ink-subdued" />
            </Link>
            <button @click="logout" class="text-ink-muted hover:text-danger mt-1 flex w-full items-center gap-2 px-2 py-2 text-sm transition-colors">
                <LogOut :size="15" />
                Sign out
            </button>
        </div>
    </template>
</template>