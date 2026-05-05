<script setup lang="ts">
import { Menu, MenuButton, MenuItems, MenuItem } from '@headlessui/vue';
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
    X,
    Settings,
    LogOut,
    User,
    ChevronUp,
    Ghost,
    Upload,
    Wallet,
    Key,
} from 'lucide-vue-next';
import { ref, computed, watch, provide } from 'vue';
import { dashboard, home, spotify } from '@/routes';
import backups from '@/routes/backups';
import notes from '@/routes/notes';
import profile from '@/routes/profile';
import summarizer from '@/routes/summarizer';
import tags from '@/routes/tags';
import tempUpload from '@/routes/temp-upload';
import userPassword from '@/routes/user-password';
import finance from '@/routes/finance';
import apiKeys from '@/routes/api-keys';

// Provide isOpen state for child components
provide(
    'sidebarOpen',
    computed(() => isOpen.value),
);

// Expose openSidebar to window for mobile hamburger button
if (typeof window !== 'undefined') {
    (window as any).openSidebar = () => {
        isOpen.value = true;
    };
}

const page = usePage();
// Desktop: always open, can be compact (true) or expanded (false)
// Mobile: can be open or closed
const isOpen = ref(window.innerWidth >= 1024);
// Persist compact mode across navigations using sessionStorage
const isCompact = ref(
    typeof window !== 'undefined' && window.innerWidth >= 1024
        ? sessionStorage.getItem('sidebarCompact') === 'true'
        : false,
);

// Save compact mode to sessionStorage when it changes
watch(isCompact, (newValue) => {
    if (typeof window !== 'undefined') {
        sessionStorage.setItem('sidebarCompact', String(newValue));
    }
});
const isUserMenuOpen = ref(false);

// Methods to control sidebar
const closeSidebar = () => {
    isOpen.value = false;
};
const toggleSidebar = () => {
    if (window.innerWidth >= 1024) {
        // Desktop: toggle compact mode
        isCompact.value = !isCompact.value;
    } else {
        // Mobile: toggle open/close
        isOpen.value = !isOpen.value;
    }
};
const closeSidebarMobile = () => {
    // Only close sidebar on mobile (< 1024px)
    if (window.innerWidth < 1024) {
        isOpen.value = false;
    }
};

// Ensure sidebar stays open when navigating (desktop)
watch(
    () => page.url,
    () => {
        if (window.innerWidth >= 1024) {
            isOpen.value = true;
        }
    },
    { immediate: false },
);

const navSections = {
    main: {
        label: 'Main',
        items: [
            { title: 'Dashboard', href: dashboard().url, icon: LayoutGrid },
            { title: 'Notes', href: notes.index().url, icon: BookOpen },
            { title: 'Tags', href: tags.index().url, icon: Folder },
            { title: 'Finance', href: finance.index().url, icon: Wallet },
            { title: 'API Keys', href: apiKeys.index().url, icon: Key },
        ],
    },
    tools: {
        label: 'Tools',
        items: [
            { title: 'Backups', href: backups.index().url, icon: Database },
            { title: 'Spotify', href: spotify().url, icon: Music },
            {
                title: 'Summarize Link',
                href: summarizer.index().url,
                icon: Sparkles,
            },
            {
                title: 'Temp Upload',
                href: tempUpload.index().url,
                icon: Upload,
            },
        ],
    },
};

const currentUrl = computed(() => page.url);
const isActive = (href: string) =>
    currentUrl.value === href || currentUrl.value.startsWith(href + '/');

const user = computed(
    () => page.props.auth.user as unknown as { name?: string; email?: string },
);

const logout = () => {
    router.post('/logout');
};
</script>

<template>
    <div class="flex h-screen">
        <!-- Mobile overlay -->
        <div
            v-if="isOpen"
            class="fixed inset-0 z-40 bg-black/50 lg:hidden"
            @click="closeSidebar"
        />

        <!-- Sidebar -->
        <aside
            :class="[
                'border-themed/30 from-themed-sidebar to-themed-sidebar/95 fixed inset-y-0 left-0 z-50 flex flex-col border-r bg-gradient-to-b backdrop-blur-xl transition-all duration-300 ease-in-out lg:static',
                // Mobile: closed = translate-x-full, open = translate-x-0
                // Desktop: always visible, width depends on compact mode
                isOpen
                    ? 'w-64 translate-x-0'
                    : '-translate-x-full lg:w-16 lg:translate-x-0',
                // Desktop compact mode override
                isCompact ? 'lg:!w-16' : '',
            ]"
        >
            <!-- Header -->
            <div
                class="border-themed/20 flex h-16 shrink-0 items-center justify-between border-b bg-gradient-to-r from-purple-500/10 via-transparent to-transparent px-4"
            >
                <Link
                    :href="home().url"
                    class="group flex items-center gap-3 overflow-hidden"
                    :class="{ 'w-full justify-center': isCompact || !isOpen }"
                >
                    <div
                        class="relative flex size-10 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-purple-500 to-purple-600 shadow-2xl shadow-purple-500/30 transition-all duration-300 group-hover:scale-105 group-hover:shadow-purple-500/50"
                    >
                        <div
                            class="absolute inset-0 rounded-2xl bg-gradient-to-br from-purple-400/20 to-transparent blur-sm"
                        />
                        <Ghost :size="22" class="text-white" />
                    </div>
                    <transition
                        enter="transition ease-out duration-200"
                        enter-from="opacity-0 translate-x-4"
                        enter-to="opacity-100 translate-x-0"
                        leave="transition ease-in duration-150"
                        leave-from="opacity-100 translate-x-0"
                        leave-to="opacity-0 -translate-x-4"
                    >
                        <div
                            v-if="!isCompact && isOpen"
                            class="flex flex-col items-start gap-0.5"
                        >
                            <span
                                class="text-themed-primary dark:text-themed-primary text-sm font-bold tracking-tight transition-colors group-hover:text-purple-500 dark:group-hover:text-purple-400"
                                >Soul</span
                            >
                            <span
                                class="text-themed-quaternary dark:text-themed-tertiary text-[10px] font-medium"
                                >Personal CMS</span
                            >
                        </div>
                    </transition>
                </Link>

                <!-- Collapse button (desktop) -->
                <button
                    @click="toggleSidebar"
                    class="border-themed bg-themed-sidebar text-themed-tertiary hover:text-themed-primary hover:bg-themed-hover absolute top-1/2 -right-3 z-50 hidden size-6 -translate-y-1/2 items-center justify-center rounded-full border transition-all lg:flex"
                    :title="isCompact ? 'Expand' : 'Collapse'"
                >
                    <ChevronLeft v-if="!isCompact" :size="12" />
                    <ChevronRight v-else :size="12" />
                </button>

                <!-- Close button (mobile) -->
                <button
                    @click="closeSidebar"
                    class="text-themed-tertiary hover:text-themed-primary hover:bg-themed-hover rounded-lg p-1.5 transition-colors lg:hidden"
                >
                    <X :size="20" />
                </button>
            </div>

            <!-- Navigation -->
            <nav
                class="scrollbar-thin scrollbar-track-white/5 hover:scrollbar-thumb-white/10 scrollbar-thumb-white/20 flex-1 space-y-4 overflow-y-auto px-2.5 py-4"
            >
                <!-- Main Section -->
                <div v-if="!isCompact && isOpen" class="animate-fade-in">
                    <div
                        class="text-themed-tertiary dark:text-themed-secondary flex items-center gap-2 px-2.5 py-2 text-[11px] font-bold tracking-wider uppercase"
                    >
                        <span
                            class="h-1 w-1 rounded-full bg-purple-500 dark:bg-purple-400"
                        />
                        {{ navSections.main.label }}
                    </div>
                    <div class="mt-2 space-y-1">
                        <Link
                            v-for="item in navSections.main.items"
                            :key="item.title"
                            :href="item.href"
                            @click="closeSidebarMobile"
                            class="group relative flex items-center gap-3 rounded-xl px-3 py-2.5 transition-all duration-200"
                            :class="[
                                isActive(item.href)
                                    ? 'bg-gradient-to-r from-purple-500 to-purple-600 text-white shadow-lg shadow-purple-500/25'
                                    : 'text-themed-secondary hover:text-themed-primary dark:text-themed-secondary dark:hover:text-themed-primary hover:bg-purple-500/10',
                            ]"
                        >
                            <component
                                :is="item.icon"
                                class="size-4 shrink-0 transition-transform duration-200 group-hover:scale-110 group-hover:rotate-3"
                            />
                            <span class="font-medium">{{ item.title }}</span>
                            <ChevronRight
                                v-if="isActive(item.href)"
                                class="ml-auto size-4"
                            />
                        </Link>
                    </div>
                </div>

                <!-- Tools Section -->
                <div
                    v-if="!isCompact && isOpen"
                    class="animate-fade-in"
                    style="--delay: 0.05s"
                >
                    <div
                        class="text-themed-tertiary dark:text-themed-secondary flex items-center gap-2 px-2.5 py-2 text-[11px] font-bold tracking-wider uppercase"
                    >
                        <span
                            class="h-1 w-1 rounded-full bg-blue-500 dark:bg-blue-400"
                        />
                        {{ navSections.tools.label }}
                    </div>
                    <div class="mt-2 space-y-1">
                        <Link
                            v-for="item in navSections.tools.items"
                            :key="item.title"
                            :href="item.href"
                            @click="closeSidebarMobile"
                            class="group relative flex items-center gap-3 rounded-xl px-3 py-2.5 transition-all duration-200"
                            :class="[
                                isActive(item.href)
                                    ? 'bg-gradient-to-r from-purple-500 to-purple-600 text-white shadow-lg shadow-purple-500/25'
                                    : 'text-themed-secondary hover:text-themed-primary dark:text-themed-secondary dark:hover:text-themed-primary hover:bg-purple-500/10',
                            ]"
                        >
                            <component
                                :is="item.icon"
                                class="size-4 shrink-0 transition-transform duration-200 group-hover:scale-110 group-hover:rotate-3"
                            />
                            <span class="font-medium">{{ item.title }}</span>
                            <ChevronRight
                                v-if="isActive(item.href)"
                                class="ml-auto size-4"
                            />
                        </Link>
                    </div>
                </div>

                <!-- Collapsed/Compact: Icon-only navigation -->
                <div v-if="isCompact || !isOpen" class="space-y-2">
                    <Link
                        v-for="item in [
                            ...navSections.main.items,
                            ...navSections.tools.items,
                        ]"
                        :key="item.title"
                        :href="item.href"
                        class="group relative flex items-center justify-center rounded-xl p-2.5 transition-all duration-200"
                        :class="[
                            isActive(item.href)
                                ? 'bg-gradient-to-r from-purple-500 to-purple-600 text-white shadow-lg shadow-purple-500/25'
                                : 'text-themed-secondary hover:text-themed-primary dark:text-themed-secondary dark:hover:text-themed-primary hover:bg-purple-500/10',
                        ]"
                        :title="item.title"
                    >
                        <component
                            :is="item.icon"
                            class="size-5 transition-transform duration-200 group-hover:scale-110"
                        />
                    </Link>
                </div>
            </nav>

            <!-- Footer -->
            <div
                class="border-themed/20 relative border-t bg-gradient-to-t from-purple-500/5 via-transparent to-transparent"
            >
                <!-- Expanded state -->
                <div v-if="!isCompact && isOpen" class="p-4">
                    <Menu as="div" class="relative">
                        <MenuButton
                            @click="isUserMenuOpen = !isUserMenuOpen"
                            class="bg-themed-input/50 border-themed hover:bg-themed-input group flex w-full cursor-pointer items-center gap-3 rounded-xl border px-3 py-2.5 transition-all"
                        >
                            <div
                                class="flex size-8 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-purple-500 to-purple-600 text-sm font-semibold text-white"
                            >
                                {{ user?.name?.charAt(0).toUpperCase() || 'U' }}
                            </div>
                            <div class="min-w-0 flex-1 text-left">
                                <p
                                    class="text-themed-primary truncate text-sm font-medium"
                                >
                                    {{ user?.name }}
                                </p>
                                <p
                                    class="text-themed-quaternary truncate text-xs"
                                >
                                    {{ user?.email }}
                                </p>
                            </div>
                            <ChevronUp
                                :size="14"
                                class="text-themed-quaternary shrink-0 transition-transform duration-200"
                                :class="{ 'rotate-180': isUserMenuOpen }"
                            />
                        </MenuButton>

                        <Transition
                            enter="transition ease-out duration-200"
                            enter-from="transform opacity-0 scale-95 translate-y-2"
                            enter-to="transform opacity-100 scale-100 translate-y-0"
                            leave="transition ease-in duration-150"
                            leave-from="transform opacity-100 scale-100 translate-y-0"
                            leave-to="transform opacity-0 scale-95 translate-y-2"
                        >
                            <MenuItems
                                v-show="isUserMenuOpen"
                                static
                                class="bg-themed-popover border-themed shadow-themed/10 absolute right-0 bottom-full left-0 mb-2 overflow-hidden rounded-xl border shadow-lg"
                            >
                                <div class="p-1">
                                    <MenuItem v-slot="{ active: isItemActive }">
                                        <Link
                                            :href="profile.edit().url"
                                            @click="
                                                isUserMenuOpen = false;
                                                closeSidebar();
                                            "
                                            class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm transition-colors"
                                            :class="
                                                isItemActive
                                                    ? 'bg-themed-hover text-themed-primary'
                                                    : 'text-themed-secondary'
                                            "
                                        >
                                            <User :size="16" />
                                            <span>Profile</span>
                                        </Link>
                                    </MenuItem>
                                    <MenuItem v-slot="{ active: isItemActive }">
                                        <Link
                                            :href="userPassword.edit().url"
                                            @click="
                                                isUserMenuOpen = false;
                                                closeSidebar();
                                            "
                                            class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm transition-colors"
                                            :class="
                                                isItemActive
                                                    ? 'bg-themed-hover text-themed-primary'
                                                    : 'text-themed-secondary'
                                            "
                                        >
                                            <Settings :size="16" />
                                            <span>Password</span>
                                        </Link>
                                    </MenuItem>
                                    <div class="border-themed my-1 border-t" />
                                    <MenuItem v-slot="{ active: isItemActive }">
                                        <button
                                            @click="logout"
                                            class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm transition-colors"
                                            :class="
                                                isItemActive
                                                    ? 'bg-red-500/10 text-red-400'
                                                    : 'text-red-500'
                                            "
                                        >
                                            <LogOut :size="16" />
                                            <span>Logout</span>
                                        </button>
                                    </MenuItem>
                                </div>
                            </MenuItems>
                        </Transition>
                    </Menu>
                </div>

                <!-- Collapsed state -->
                <div v-else class="flex justify-center p-3">
                    <Menu as="div" class="relative">
                        <MenuButton
                            @click="isUserMenuOpen = !isUserMenuOpen"
                            class="flex size-8 cursor-pointer items-center justify-center rounded-full bg-gradient-to-br from-purple-500 to-purple-600 text-sm font-semibold text-white transition-transform hover:scale-105"
                            :title="user?.name"
                        >
                            {{ user?.name?.charAt(0).toUpperCase() || 'U' }}
                        </MenuButton>

                        <Transition
                            enter="transition ease-out duration-200"
                            enter-from="transform opacity-0 scale-95 translate-y-2"
                            enter-to="transform opacity-100 scale-100 translate-y-0"
                            leave="transition ease-in duration-150"
                            leave-from="transform opacity-100 scale-100 translate-y-0"
                            leave-to="transform opacity-0 scale-95 translate-y-2"
                        >
                            <MenuItems
                                v-show="isUserMenuOpen"
                                static
                                class="bg-themed-popover border-themed shadow-themed/10 absolute bottom-full left-0 z-50 mb-2 w-48 overflow-hidden rounded-xl border shadow-lg"
                            >
                                <div class="p-2">
                                    <div
                                        class="border-themed mb-1 border-b px-3 py-2"
                                    >
                                        <p
                                            class="text-themed-primary truncate text-sm font-medium"
                                        >
                                            {{ user?.name }}
                                        </p>
                                        <p
                                            class="text-themed-quaternary truncate text-xs"
                                        >
                                            {{ user?.email }}
                                        </p>
                                    </div>
                                    <MenuItem v-slot="{ active: isItemActive }">
                                        <Link
                                            :href="profile.edit().url"
                                            @click="isUserMenuOpen = false"
                                            class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm transition-colors"
                                            :class="
                                                isItemActive
                                                    ? 'bg-themed-hover text-themed-primary'
                                                    : 'text-themed-secondary'
                                            "
                                        >
                                            <User :size="16" />
                                            <span>Profile</span>
                                        </Link>
                                    </MenuItem>
                                    <MenuItem v-slot="{ active: isItemActive }">
                                        <Link
                                            :href="userPassword.edit().url"
                                            @click="isUserMenuOpen = false"
                                            class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm transition-colors"
                                            :class="
                                                isItemActive
                                                    ? 'bg-themed-hover text-themed-primary'
                                                    : 'text-themed-secondary'
                                            "
                                        >
                                            <Settings :size="16" />
                                            <span>Password</span>
                                        </Link>
                                    </MenuItem>
                                    <div class="border-themed my-1 border-t" />
                                    <MenuItem v-slot="{ active: isItemActive }">
                                        <button
                                            @click="logout"
                                            class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm transition-colors"
                                            :class="
                                                isItemActive
                                                    ? 'bg-red-500/10 text-red-400'
                                                    : 'text-red-500'
                                            "
                                        >
                                            <LogOut :size="16" />
                                            <span>Logout</span>
                                        </button>
                                    </MenuItem>
                                </div>
                            </MenuItems>
                        </Transition>
                    </Menu>
                </div>
            </div>
        </aside>

        <!-- Main content -->
        <main class="relative flex flex-1 flex-col overflow-hidden">
            <!-- Page Content -->
            <div class="flex-1 overflow-auto">
                <slot />
            </div>
        </main>
    </div>
</template>
