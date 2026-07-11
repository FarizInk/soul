<script setup lang="ts">
import { Link, usePage, router } from '@inertiajs/vue3';
import {
    BookOpen,
    Folder,
    LayoutGrid,
    Music,
    Database,
    Sparkles,
    ChevronLeft,
    ChevronRight,
    LogOut,
    Ghost,
    Upload,
    Wallet,
    Key,
    ChevronDown,
    Plus,
} from 'lucide-vue-next';
import type { Ref } from 'vue';
import { ref, computed, inject } from 'vue';
import { dashboard, home, spotify } from '@/routes';
import apiKeys from '@/routes/api-keys';
import backups from '@/routes/backups';
import finance from '@/routes/finance';
import notes from '@/routes/notes';
import profile from '@/routes/profile';
import summarizer from '@/routes/summarizer';
import tags from '@/routes/tags';
import tempUpload from '@/routes/temp-upload';

// Inject state from FluidAppLayout
const isMobile = inject<Ref<boolean>>('isMobile', ref(false));
const isDesktop = inject<Ref<boolean>>('isDesktop', ref(false));
const sidebarCollapsed = inject<Ref<boolean>>('sidebarCollapsed', ref(false));

const page = usePage();
const currentUrl = computed(() => page.url);
const isActive = (href: string) =>
    currentUrl.value === href || currentUrl.value.startsWith(href + '/');

// User
const user = computed(
    () => page.props.auth.user as unknown as { name?: string; email?: string },
);

const logout = () => {
    router.post('/logout');
};

// Accordion state
const mainExpanded = ref(true);
const toolsExpanded = ref(true);
const quickActionsExpanded = ref(true);

const toggleMain = () => {
    mainExpanded.value = !mainExpanded.value;
};

const toggleTools = () => {
    toolsExpanded.value = !toolsExpanded.value;
};

const toggleQuickActions = () => {
    quickActionsExpanded.value = !quickActionsExpanded.value;
};

// Navigation sections
const mainNav = [
    { title: 'Dashboard', href: dashboard().url, icon: LayoutGrid },
    { title: 'Notes', href: notes.index().url, icon: BookOpen },
    { title: 'Tags', href: tags.index().url, icon: Folder },
    { title: 'Finance', href: finance.index().url, icon: Wallet },
    { title: 'API Keys', href: apiKeys.index().url, icon: Key },
];

const toolsNav = [
    { title: 'Backups', href: backups.index().url, icon: Database },
    { title: 'Spotify', href: spotify().url, icon: Music },
    { title: 'Summarize Link', href: summarizer.index().url, icon: Sparkles },
    { title: 'Temp Upload', href: tempUpload.index().url, icon: Upload },
];

const quickActions = [
    { title: 'New Note', href: notes.create().url, icon: Plus },
    { title: 'New Tag', href: tags.create().url, icon: Plus },
    { title: 'Add Transaction', href: finance.create().url, icon: Plus },
];
</script>

<template>
    <!-- Desktop/Tablet: Full Sidebar -->
    <template v-if="!isMobile">
        <!-- Header -->
        <div class="border-border flex h-16 shrink-0 items-center justify-between border-b px-4">
            <Link
                :href="home().url"
                class="group flex items-center gap-3 overflow-hidden"
                :class="{ 'w-full justify-center': collapsed }"
            >
                <div
                    class="bg-primary relative flex size-10 shrink-0 items-center justify-center rounded-lg transition-all duration-200 group-hover:opacity-90 group-hover:shadow-[0_0_20px_rgba(145,70,255,0.3)]"
                >
                    <span class="absolute inset-0 rounded-lg ring-2 ring-primary/0 transition-all duration-200 group-hover:ring-primary/30" />
                    <Ghost :size="22" class="text-on-primary" />
                </div>
                <div v-if="!collapsed" class="flex flex-col items-start gap-0.5">
                    <span class="text-ink text-sm font-bold tracking-tight">Soul</span>
                    <span class="text-ink-muted text-[10px] font-medium">Personal CMS</span>
                </div>
            </Link>

            <!-- Collapse toggle (desktop) -->
            <button
                v-if="isDesktop"
                @click="sidebarCollapsed = !sidebarCollapsed"
                class="border-border bg-surface-2 text-ink-muted hover:text-ink hover:bg-surface-3 absolute top-1/2 -right-3 z-50 hidden size-6 -translate-y-1/2 items-center justify-center rounded-full border transition-all hover:shadow-md lg:flex"
            >
                <ChevronLeft v-if="!collapsed" :size="12" />
                <ChevronRight v-else :size="12" />
            </button>
        </div>

        <!-- Navigation -->
        <nav class="flex-1 space-y-4 overflow-y-auto px-3 py-4">
            <!-- Main Section -->
            <div>
                <button
                    @click="toggleMain"
                    class="text-ink-subdued hover:text-ink flex w-full items-center gap-2 px-3 py-2 text-[11px] font-bold tracking-wider uppercase transition-colors"
                    :class="{ 'justify-center': collapsed }"
                >
                    <span class="bg-primary/40 h-1 w-1 rounded-full" />
                    <span v-if="!collapsed">Main</span>
                    <ChevronDown
                        v-if="!collapsed"
                        :size="12"
                        class="ml-auto transition-transform"
                        :class="{ 'rotate-180': !mainExpanded }"
                    />
                </button>

                <div v-if="mainExpanded || collapsed" class="space-y-1">
                    <Link
                        v-for="item in mainNav"
                        :key="item.title"
                        :href="item.href"
                        class="nav-item group relative flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm transition-all duration-200"
                        :class="[
                            isActive(item.href)
                                ? 'bg-primary/15 text-primary shadow-[0_0_0_1px_rgba(145,70,255,0.3)]'
                                : 'text-ink-muted hover:text-ink hover:bg-surface-2',
                            { 'justify-center px-2': collapsed },
                        ]"
                        :title="collapsed ? item.title : undefined"
                    >
                        <!-- Active indicator -->
                        <span
                            v-if="isActive(item.href) && !collapsed"
                            class="absolute left-0 top-1/2 h-8 w-0.5 -translate-y-1/2 rounded-full bg-primary shadow-[0_0_8px_rgba(145,70,255,0.8)]"
                        />
                        <component
                            :is="item.icon"
                            class="size-4 shrink-0"
                            :class="isActive(item.href) ? 'text-primary' : ''"
                        />
                        <span v-if="!collapsed" class="font-medium">{{ item.title }}</span>
                    </Link>
                </div>
            </div>

            <!-- Tools Section -->
            <div>
                <button
                    @click="toggleTools"
                    class="text-ink-subdued hover:text-ink flex w-full items-center gap-2 px-3 py-2 text-[11px] font-bold tracking-wider uppercase transition-colors"
                    :class="{ 'justify-center': collapsed }"
                >
                    <span class="bg-ink-subdued/60 h-1 w-1 rounded-full" />
                    <span v-if="!collapsed">Tools</span>
                    <ChevronDown
                        v-if="!collapsed"
                        :size="12"
                        class="ml-auto transition-transform"
                        :class="{ 'rotate-180': !toolsExpanded }"
                    />
                </button>

                <div v-if="toolsExpanded || collapsed" class="space-y-1">
                    <Link
                        v-for="item in toolsNav"
                        :key="item.title"
                        :href="item.href"
                        class="nav-item group relative flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm transition-all duration-200"
                        :class="[
                            isActive(item.href)
                                ? 'bg-primary/15 text-primary shadow-[0_0_0_1px_rgba(145,70,255,0.3)]'
                                : 'text-ink-muted hover:text-ink hover:bg-surface-2',
                            { 'justify-center px-2': collapsed },
                        ]"
                        :title="collapsed ? item.title : undefined"
                    >
                        <span
                            v-if="isActive(item.href) && !collapsed"
                            class="absolute left-0 top-1/2 h-8 w-0.5 -translate-y-1/2 rounded-full bg-primary shadow-[0_0_8px_rgba(145,70,255,0.8)]"
                        />
                        <component
                            :is="item.icon"
                            class="size-4 shrink-0"
                            :class="isActive(item.href) ? 'text-primary' : ''"
                        />
                        <span v-if="!collapsed" class="font-medium">{{ item.title }}</span>
                    </Link>
                </div>
            </div>

            <!-- Quick Actions (desktop only, expanded) -->
            <div v-if="!collapsed && isDesktop">
                <button
                    @click="toggleQuickActions"
                    class="text-channel-points hover:text-channel-points/80 flex w-full items-center gap-2 px-3 py-2 text-[11px] font-bold tracking-wider uppercase transition-colors"
                >
                    <Plus :size="12" />
                    <span>Quick Actions</span>
                    <ChevronDown
                        :size="12"
                        class="ml-auto transition-transform"
                        :class="{ 'rotate-180': !quickActionsExpanded }"
                    />
                </button>

                <div v-if="quickActionsExpanded" class="mt-1 space-y-1">
                    <Link
                        v-for="action in quickActions"
                        :key="action.title"
                        :href="action.href"
                        class="bg-surface-2 hover:bg-surface-3 text-ink-muted hover:text-ink flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium transition-colors"
                    >
                        <Plus :size="13" />
                        {{ action.title }}
                    </Link>
                </div>
            </div>
        </nav>

        <!-- Footer / User Menu -->
        <div class="border-border relative border-t">
            <Link
                v-if="collapsed && isDesktop"
                :href="profile.edit().url"
                class="bg-primary relative flex size-8 cursor-pointer items-center justify-center rounded-full text-sm font-semibold text-on-primary ring-2 ring-transparent transition-all duration-200 hover:ring-primary/40 mx-auto mt-3"
                :title="user?.name"
            >
                {{ user?.name?.charAt(0).toUpperCase() || 'U' }}
            </Link>

            <div v-else class="p-4">
                <Link
                    :href="profile.edit().url"
                    class="bg-surface-2 hover:bg-surface-3 group flex w-full items-center gap-3 rounded-lg border px-3 py-2.5 transition-all"
                >
                    <div
                        class="bg-primary relative flex size-8 shrink-0 items-center justify-center rounded-full text-sm font-semibold text-on-primary ring-2 ring-transparent transition-all duration-200 group-hover:ring-primary/40"
                    >
                        {{ user?.name?.charAt(0).toUpperCase() || 'U' }}
                    </div>
                    <div class="min-w-0 flex-1 text-left">
                        <p class="text-ink truncate text-sm font-medium">{{ user?.name }}</p>
                        <p class="text-ink-muted truncate text-xs">{{ user?.email }}</p>
                    </div>
                    <ChevronRight :size="14" class="text-ink-subdued" />
                </Link>

                <!-- Logout -->
                <button
                    @click="logout"
                    class="text-danger hover:text-danger/80 mt-2 flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm transition-colors"
                >
                    <LogOut :size="16" />
                    Logout
                </button>
            </div>
        </div>
    </template>

    <!-- Mobile: Drawer Content -->
    <template v-else>
        <!-- Header -->
        <div class="border-border flex h-16 shrink-0 items-center justify-between border-b px-4">
            <div class="flex items-center gap-3">
                <div
                    class="bg-primary relative flex size-10 shrink-0 items-center justify-center rounded-lg"
                >
                    <Ghost :size="22" class="text-on-primary" />
                </div>
                <div>
                    <span class="text-ink text-sm font-bold tracking-tight">Soul</span>
                    <p class="text-ink-muted text-[10px]">Personal CMS</p>
                </div>
            </div>
            <!-- Close button handled by parent overlay -->
        </div>

        <!-- Navigation (mobile style - expanded by default) -->
        <nav class="flex-1 space-y-4 overflow-y-auto px-3 py-4">
            <!-- Main -->
            <div>
                <p class="text-ink-subdued px-3 py-2 text-[11px] font-bold tracking-wider uppercase">
                    Main
                </p>
                <div class="space-y-1">
                    <Link
                        v-for="item in mainNav"
                        :key="item.title"
                        :href="item.href"
                        class="nav-item group relative flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm transition-all duration-200"
                        :class="[
                            isActive(item.href)
                                ? 'bg-primary/15 text-primary shadow-[0_0_0_1px_rgba(145,70,255,0.3)]'
                                : 'text-ink-muted hover:text-ink hover:bg-surface-2',
                        ]"
                    >
                        <span
                            v-if="isActive(item.href)"
                            class="absolute left-0 top-1/2 h-8 w-0.5 -translate-y-1/2 rounded-full bg-primary shadow-[0_0_8px_rgba(145,70,255,0.8)]"
                        />
                        <component :is="item.icon" class="size-4 shrink-0" :class="isActive(item.href) ? 'text-primary' : ''" />
                        <span class="font-medium">{{ item.title }}</span>
                    </Link>
                </div>
            </div>

            <!-- Tools -->
            <div>
                <p class="text-ink-subdued px-3 py-2 text-[11px] font-bold tracking-wider uppercase">
                    Tools
                </p>
                <div class="space-y-1">
                    <Link
                        v-for="item in toolsNav"
                        :key="item.title"
                        :href="item.href"
                        class="nav-item group relative flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm transition-all duration-200"
                        :class="[
                            isActive(item.href)
                                ? 'bg-primary/15 text-primary shadow-[0_0_0_1px_rgba(145,70,255,0.3)]'
                                : 'text-ink-muted hover:text-ink hover:bg-surface-2',
                        ]"
                    >
                        <span
                            v-if="isActive(item.href)"
                            class="absolute left-0 top-1/2 h-8 w-0.5 -translate-y-1/2 rounded-full bg-primary shadow-[0_0_8px_rgba(145,70,255,0.8)]"
                        />
                        <component :is="item.icon" class="size-4 shrink-0" :class="isActive(item.href) ? 'text-primary' : ''" />
                        <span class="font-medium">{{ item.title }}</span>
                    </Link>
                </div>
            </div>

            <!-- Quick Actions (mobile) -->
            <div>
                <p class="text-channel-points px-3 py-2 text-[11px] font-bold tracking-wider uppercase">
                    Quick Actions
                </p>
                <div class="space-y-1">
                    <Link
                        v-for="action in quickActions"
                        :key="action.title"
                        :href="action.href"
                        class="bg-surface-2 hover:bg-surface-3 text-ink-muted hover:text-ink flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium transition-colors"
                    >
                        <Plus :size="13" />
                        {{ action.title }}
                    </Link>
                </div>
            </div>
        </nav>

        <!-- Footer -->
        <div class="border-border border-t p-4">
            <Link
                :href="profile.edit().url"
                class="bg-surface-2 hover:bg-surface-3 group flex items-center gap-3 rounded-lg px-3 py-2.5 transition-all"
            >
                <div
                    class="bg-primary relative flex size-8 shrink-0 items-center justify-center rounded-full text-sm font-semibold text-on-primary ring-2 ring-transparent transition-all duration-200 group-hover:ring-primary/40"
                >
                    {{ user?.name?.charAt(0).toUpperCase() || 'U' }}
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-ink text-sm font-medium">{{ user?.name }}</p>
                    <p class="text-ink-muted text-xs">{{ user?.email }}</p>
                </div>
                <ChevronRight :size="14" class="text-ink-subdued" />
            </Link>

            <button
                @click="logout"
                class="text-danger hover:text-danger/80 mt-3 flex items-center gap-2 rounded-lg px-3 py-2 text-sm transition-colors"
            >
                <LogOut :size="16" />
                Logout
            </button>
        </div>
    </template>
</template>
