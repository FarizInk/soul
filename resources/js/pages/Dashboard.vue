<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { BookOpen, Folder, ArrowRight, Star, Ghost, Settings, FileText, Code2 } from 'lucide-vue-next';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import notes from '@/routes/notes';
import tags from '@/routes/tags';
import { type BreadcrumbItem } from '@/types';

// Use runtime app name from shared props (config('app.name'))
const page = usePage();
const isAdmin = computed(() => (page.props.auth?.user as any)?.is_admin === true);

const appName =
    (usePage().props.name as string) ||
    import.meta.env.VITE_APP_NAME ||
    'Laravel';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: dashboard().url,
    },
];

defineProps<{
    stats?: {
        notes_count: number;
        tags_count: number;
        recent_notes: Array<{
            id: string;
            name: string;
            updated_at: string;
            is_favorite?: boolean;
        }>;
    };
}>();
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="theme-bg-gradient bg-noise-overlay relative min-h-screen">
            <!-- Animated Background Blobs -->
            <div class="pointer-events-none fixed inset-0 overflow-hidden">
                <div
                    class="gradient-blob blob-1 blob-primary blob-primary-light blob-primary-dark light-blob"
                />
                <div
                    class="gradient-blob blob-2 blob-blue blob-blue-light blob-blue-dark light-blob"
                />
                <div
                    class="gradient-blob blob-3 blob-primary blob-primary-light blob-primary-dark light-blob"
                />
            </div>

            <div class="relative z-10 mx-auto max-w-6xl p-6 sm:p-8">
                <!-- Hero Header -->
                <header
                    class="animate-fade-in mb-8 flex items-center gap-4 py-8"
                >
                    <div class="relative">
                        <div
                            class="absolute inset-0 animate-pulse rounded-2xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] opacity-50"
                        />
                        <div
                            class="relative flex h-16 w-16 items-center justify-center rounded-2xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] shadow-lg shadow-[#A855F7]/30"
                        >
                            <Ghost :size="28" class="text-themed-primary" />
                        </div>
                    </div>
                    <div class="flex-1">
                        <h1
                            class="text-themed-primary text-3xl font-black tracking-tight sm:text-4xl"
                        >
                            Welcome to {{ appName }}
                        </h1>
                        <p class="text-themed-secondary mt-1">
                            Manage your notes, tags, and events in one place
                        </p>
                    </div>
                </header>

                <!-- Quick Links -->
                <div v-if="isAdmin" class="mb-8 flex flex-wrap gap-3 animate-fade-in">
                    <a
                        href="/filament"
                        target="_blank"
                        class="card-themed hover:bg-themed-hover hover:border-themed group inline-flex items-center gap-3 rounded-2xl px-5 py-3 backdrop-blur-xl transition-all duration-300 hover:-translate-y-0.5"
                    >
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-xl border border-amber-500/30 bg-gradient-to-br from-amber-500/20 to-orange-500/20"
                        >
                            <Settings :size="18" class="text-amber-500" />
                        </div>
                        <div>
                            <p class="text-themed-primary text-sm font-semibold">Admin Panel</p>
                            <p class="text-themed-tertiary text-xs">Open Filament Dashboard</p>
                        </div>
                        <ArrowRight
                            :size="16"
                            class="text-themed-quaternary transition-colors group-hover:text-amber-500"
                        />
                    </a>
                    <a
                        href="/docs"
                        target="_blank"
                        class="card-themed hover:bg-themed-hover hover:border-themed group inline-flex items-center gap-3 rounded-2xl px-5 py-3 backdrop-blur-xl transition-all duration-300 hover:-translate-y-0.5"
                    >
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-xl border border-emerald-500/30 bg-gradient-to-br from-emerald-500/20 to-green-500/20"
                        >
                            <FileText :size="18" class="text-emerald-500" />
                        </div>
                        <div>
                            <p class="text-themed-primary text-sm font-semibold">Scribe Docs</p>
                            <p class="text-themed-tertiary text-xs">API Documentation</p>
                        </div>
                        <ArrowRight
                            :size="16"
                            class="text-themed-quaternary transition-colors group-hover:text-emerald-500"
                        />
                    </a>
                    <a
                        href="/scalar"
                        target="_blank"
                        class="card-themed hover:bg-themed-hover hover:border-themed group inline-flex items-center gap-3 rounded-2xl px-5 py-3 backdrop-blur-xl transition-all duration-300 hover:-translate-y-0.5"
                    >
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-xl border border-violet-500/30 bg-gradient-to-br from-violet-500/20 to-purple-500/20"
                        >
                            <Code2 :size="18" class="text-violet-500" />
                        </div>
                        <div>
                            <p class="text-themed-primary text-sm font-semibold">Scalar Docs</p>
                            <p class="text-themed-tertiary text-xs">Interactive API Reference</p>
                        </div>
                        <ArrowRight
                            :size="16"
                            class="text-themed-quaternary transition-colors group-hover:text-violet-500"
                        />
                    </a>
                </div>

                <!-- Stats Cards -->
                <div
                    class="animate-fade-in mb-8 grid gap-4 sm:grid-cols-2"
                    style="--delay: 0.1s"
                >
                    <Link :href="notes.index().url">
                        <div
                            class="card-themed hover:bg-themed-hover hover:border-themed group -translate-y-0 cursor-pointer rounded-2xl p-6 backdrop-blur-xl transition-all duration-300 hover:-translate-y-0.5"
                        >
                            <div class="flex items-center gap-4">
                                <div
                                    class="flex h-14 w-14 items-center justify-center rounded-xl border border-[#A855F7]/30 bg-gradient-to-br from-[#A855F7]/20 to-[#9333EA]/20"
                                >
                                    <BookOpen
                                        :size="24"
                                        class="text-[#A855F7]"
                                    />
                                </div>
                                <div class="flex-1">
                                    <p
                                        class="text-themed-secondary text-sm font-medium"
                                    >
                                        Total Notes
                                    </p>
                                    <p
                                        class="text-themed-primary text-3xl font-bold"
                                    >
                                        {{ stats?.notes_count ?? 0 }}
                                    </p>
                                </div>
                                <ArrowRight
                                    :size="20"
                                    class="text-themed-quaternary transition-colors group-hover:text-[#A855F7]"
                                />
                            </div>
                        </div>
                    </Link>

                    <Link :href="tags.index().url">
                        <div
                            class="card-themed hover:bg-themed-hover hover:border-themed group -translate-y-0 cursor-pointer rounded-2xl p-6 backdrop-blur-xl transition-all duration-300 hover:-translate-y-0.5"
                        >
                            <div class="flex items-center gap-4">
                                <div
                                    class="flex h-14 w-14 items-center justify-center rounded-xl border border-blue-500/30 bg-gradient-to-br from-blue-500/20 to-blue-600/20"
                                >
                                    <Folder :size="24" class="text-blue-400" />
                                </div>
                                <div class="flex-1">
                                    <p
                                        class="text-themed-secondary text-sm font-medium"
                                    >
                                        Total Tags
                                    </p>
                                    <p
                                        class="text-themed-primary text-3xl font-bold"
                                    >
                                        {{ stats?.tags_count ?? 0 }}
                                    </p>
                                </div>
                                <ArrowRight
                                    :size="20"
                                    class="text-themed-quaternary transition-colors group-hover:text-blue-400"
                                />
                            </div>
                        </div>
                    </Link>
                </div>

                <!-- Recent Notes -->
                <div
                    v-if="stats?.recent_notes && stats.recent_notes.length > 0"
                    class="card-themed animate-fade-in rounded-2xl p-6 backdrop-blur-xl"
                    style="--delay: 0.2s"
                >
                    <div class="mb-4 flex items-center gap-2">
                        <BookOpen class="h-5 w-5 text-[#A855F7]" />
                        <h2 class="text-themed-primary text-xl font-bold">
                            Recent Notes
                        </h2>
                    </div>
                    <div class="space-y-2">
                        <Link
                            v-for="note in stats.recent_notes"
                            :key="note.id"
                            :href="notes.show(note.id).url"
                            class="bg-themed-input border-themed hover:bg-themed-hover hover:border-themed group block rounded-xl border p-4 transition-all duration-200 hover:-translate-y-0.5"
                        >
                            <div class="flex items-center justify-between">
                                <div class="flex min-w-0 items-center gap-3">
                                    <div
                                        class="flex h-10 w-10 items-center justify-center rounded-lg border border-[#A855F7]/20 bg-[#A855F7]/10"
                                    >
                                        <BookOpen
                                            :size="16"
                                            class="text-[#A855F7]"
                                        />
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-2">
                                            <span
                                                class="text-themed-primary truncate font-medium"
                                                >{{ note.name }}</span
                                            >
                                            <Star
                                                v-if="note.is_favorite"
                                                :size="14"
                                                class="shrink-0 fill-purple-500 text-purple-500"
                                            />
                                        </div>
                                    </div>
                                </div>
                                <span
                                    class="text-themed-tertiary text-sm whitespace-nowrap"
                                >
                                    {{
                                        new Date(
                                            note.updated_at,
                                        ).toLocaleDateString()
                                    }}
                                </span>
                            </div>
                        </Link>
                    </div>
                </div>

                <!-- Empty State -->
                <div
                    v-else
                    class="card-themed animate-fade-in flex flex-col items-center justify-center rounded-2xl p-12 backdrop-blur-xl"
                    style="--delay: 0.2s"
                >
                    <div
                        class="bg-themed-input border-themed mb-4 flex h-16 w-16 items-center justify-center rounded-2xl border"
                    >
                        <BookOpen :size="32" class="text-themed-quaternary" />
                    </div>
                    <h3 class="text-themed-primary mb-2 text-xl font-bold">
                        No notes yet
                    </h3>
                    <p class="text-themed-tertiary mb-6">
                        Get started by creating your first note
                    </p>
                    <Link
                        :href="notes.create().url"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] px-6 py-3 font-semibold text-white transition-all duration-300 hover:-translate-y-0.5 hover:shadow-xl hover:shadow-[#A855F7]/30"
                    >
                        <BookOpen :size="18" />
                        Create Note
                    </Link>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
