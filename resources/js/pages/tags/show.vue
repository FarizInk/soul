<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Edit,
    Trash2,
    BookOpen,
    Star,
    Palette,
    Lock,
    Globe,
    Clock,
} from 'lucide-vue-next';
import notesRoute from '@/routes/notes';
import tagsRoute from '@/routes/tags';

const pageProps = defineProps<{
    tag: {
        tag: string;
        name: string;
        color: string;
        created_at: string;
    };
    notes: Array<{
        id: string;
        name: string;
        link: string | null;
        description: string | null;
        is_public: boolean;
        is_favorite: boolean;
    }>;
}>();

const deleteTag = async () => {
    if (confirm('Are you sure you want to delete this tag?')) {
        await router.delete(tagsRoute.destroy(pageProps.tag.tag).url);
    }
};
</script>

<template>
    <Head :title="`${pageProps.tag.name} - Tag`" />
    <div class="theme-bg-gradient bg-noise-overlay relative min-h-screen">
        <!-- Animated Background Blobs -->
        <div class="pointer-events-none fixed inset-0 overflow-hidden">
            <div
                class="gradient-blob blob-1 blob-blue blob-blue-light blob-blue-dark light-blob"
            />
            <div
                class="gradient-blob blob-2 blob-blue blob-blue-light blob-blue-dark light-blob"
            />
            <div
                class="gradient-blob blob-3 blob-blue blob-blue-light blob-blue-dark light-blob"
            />
        </div>

        <div class="relative z-10 mx-auto max-w-4xl p-6 sm:p-8">
            <!-- Header -->
            <header
                class="animate-fade-in mb-6 flex items-center justify-between py-8"
            >
                <div class="flex items-center gap-4">
                    <Link :href="tagsRoute.index().url">
                        <div
                            class="card-themed border-themed hover:bg-themed-hover flex h-12 w-12 items-center justify-center rounded-xl border transition-colors"
                        >
                            <ArrowLeft
                                :size="20"
                                class="text-themed-secondary"
                            />
                        </div>
                    </Link>
                    <div class="flex items-center gap-4">
                        <div class="relative">
                            <div
                                class="absolute inset-0 animate-pulse rounded-2xl opacity-50"
                                :style="{
                                    backgroundColor: pageProps.tag.color,
                                }"
                            />
                            <div
                                class="relative flex h-14 w-14 items-center justify-center rounded-2xl shadow-lg"
                                :style="{
                                    backgroundColor: pageProps.tag.color,
                                }"
                            >
                                <Palette
                                    :size="24"
                                    class="text-themed-primary"
                                />
                            </div>
                        </div>
                        <div>
                            <h1
                                class="text-themed-primary text-2xl font-black tracking-tight sm:text-3xl"
                            >
                                {{ pageProps.tag.name }}
                            </h1>
                            <p class="text-themed-secondary font-mono text-sm">
                                {{ pageProps.tag.tag }}
                            </p>
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <Link :href="tagsRoute.edit(pageProps.tag.tag).url">
                        <button
                            class="card-themed border-themed text-themed-secondary hover:bg-themed-hover hover:text-themed-primary flex items-center gap-2 rounded-xl border px-4 py-2.5 transition-all"
                        >
                            <Edit :size="16" />
                            Edit
                        </button>
                    </Link>
                    <button
                        @click="deleteTag"
                        class="flex items-center gap-2 rounded-xl border border-red-500/10 bg-red-500/5 px-4 py-2.5 text-red-400 transition-all hover:bg-red-500/10 hover:text-red-300"
                    >
                        <Trash2 :size="16" />
                        Delete
                    </button>
                </div>
            </header>

            <!-- Metadata Card -->
            <div
                class="card-themed animate-fade-in mb-6 rounded-2xl p-6 backdrop-blur-xl"
                style="--delay: 0.1s"
            >
                <div class="mb-4 flex items-center gap-2">
                    <Clock :size="18" class="text-themed-quaternary" />
                    <h2 class="text-themed-primary text-lg font-semibold">
                        Tag Information
                    </h2>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div
                        class="bg-themed-input border-themed flex items-center gap-3 rounded-xl border p-4"
                    >
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-lg border border-blue-500/20 bg-blue-500/10"
                        >
                            <Palette :size="18" class="text-blue-400" />
                        </div>
                        <div>
                            <p class="text-themed-quaternary text-xs">Color</p>
                            <div class="flex items-center gap-2">
                                <div
                                    class="h-5 w-5 rounded-md border border-white/10"
                                    :style="{
                                        backgroundColor: pageProps.tag.color,
                                    }"
                                ></div>
                                <span
                                    class="text-themed-primary font-mono text-sm"
                                    >{{ pageProps.tag.color }}</span
                                >
                            </div>
                        </div>
                    </div>
                    <div
                        class="bg-themed-input border-themed flex items-center gap-3 rounded-xl border p-4"
                    >
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-lg border border-orange-500/20 bg-orange-500/10"
                        >
                            <Clock :size="18" class="text-orange-400" />
                        </div>
                        <div>
                            <p class="text-themed-quaternary text-xs">
                                Created
                            </p>
                            <p class="text-themed-primary text-sm">
                                {{
                                    new Date(
                                        pageProps.tag.created_at,
                                    ).toLocaleDateString()
                                }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Notes with this tag -->
            <div
                class="card-themed animate-fade-in rounded-2xl p-6 backdrop-blur-xl"
                style="--delay: 0.15s"
            >
                <div class="mb-4 flex items-center gap-2">
                    <BookOpen :size="18" class="text-[#A855F7]" />
                    <h2 class="text-themed-primary text-lg font-semibold">
                        Notes with this tag ({{ pageProps.notes?.length || 0 }})
                    </h2>
                </div>

                <div
                    v-if="pageProps.notes && pageProps.notes.length > 0"
                    class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3"
                >
                    <Link
                        v-for="note in pageProps.notes"
                        :key="note.id"
                        :href="notesRoute.show(note.id).url"
                        class="group bg-themed-input border-themed hover:bg-themed-hover hover:border-themed rounded-xl border transition-all duration-300 hover:-translate-y-0.5"
                    >
                        <div class="p-4">
                            <div
                                class="mb-3 flex items-start justify-between gap-3"
                            >
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2">
                                        <span
                                            class="text-themed-primary truncate font-semibold transition-colors group-hover:text-[#A855F7]"
                                            >{{ note.name }}</span
                                        >
                                        <Star
                                            v-if="note.is_favorite"
                                            :size="14"
                                            class="shrink-0 fill-purple-500 text-purple-500"
                                        />
                                    </div>
                                </div>
                                <div
                                    class="flex items-center gap-1.5 rounded-full px-2 py-1 text-xs font-medium"
                                    :class="
                                        note.is_public
                                            ? 'bg-[#A855F7]/10 text-[#A855F7]'
                                            : 'bg-themed-hover text-themed-tertiary'
                                    "
                                >
                                    <Globe v-if="note.is_public" :size="10" />
                                    <Lock v-else :size="10" />
                                </div>
                            </div>
                            <p
                                class="text-themed-tertiary line-clamp-2 text-sm"
                            >
                                {{
                                    note.description?.substring(0, 100) ||
                                    'No description'
                                }}
                            </p>
                        </div>
                    </Link>
                </div>

                <!-- Empty State -->
                <div v-else class="py-12 text-center">
                    <div
                        class="bg-themed-input border-themed mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl border"
                    >
                        <BookOpen :size="32" class="text-themed-quaternary" />
                    </div>
                    <p class="text-themed-tertiary mb-6">
                        No notes with this tag yet
                    </p>
                    <Link :href="notesRoute.create().url">
                        <button
                            class="text-themed-primary inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] px-6 py-3 font-semibold transition-all hover:-translate-y-0.5 hover:shadow-xl hover:shadow-[#A855F7]/30"
                        >
                            <BookOpen :size="18" />
                            Create a note with this tag
                        </button>
                    </Link>
                </div>
            </div>

            <!-- Back Button -->
            <div class="animate-fade-in mt-6" style="--delay: 0.2s">
                <Link :href="tagsRoute.index().url">
                    <button
                        class="card-themed border-themed text-themed-secondary hover:bg-themed-hover hover:text-themed-primary inline-flex items-center gap-2 rounded-xl border px-5 py-2.5 transition-all"
                    >
                        <ArrowLeft :size="16" />
                        Back to Tags
                    </button>
                </Link>
            </div>
        </div>
    </div>
</template>
