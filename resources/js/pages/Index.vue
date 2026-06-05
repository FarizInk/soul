<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Ghost, BookOpen, Folder, ArrowRight } from 'lucide-vue-next';
import notes from '@/routes/notes';
import tags from '@/routes/tags';

defineProps<{
    canRegister?: boolean;
    stats?: {
        notesCount: number;
        tagsCount: number;
        recentNotes: Array<{
            id: string;
            name: string;
            description: string | null;
            tags: Array<{
                id: string;
                name: string;
                color: string;
            }>;
        }>;
    };
}>();
</script>

<template>
    <Head title="Soul" />

    <div class="bg-s-canvas-dark relative flex min-h-screen flex-col">
        <div class="relative z-10 flex flex-1 flex-col">
            <!-- Hero Section -->
            <section class="flex flex-1 flex-col items-center justify-center px-6 py-16">
                <div class="animate-fade-in mx-auto max-w-2xl text-center">
                    <!-- Logo -->
                    <Link
                        :href="'/login'"
                        class="group relative mb-8 inline-flex cursor-pointer items-center justify-center"
                    >
                        <div
                            class="flex h-20 w-20 items-center justify-center rounded-xl bg-s-lime transition-all duration-300 group-hover:scale-110"
                        >
                            <Ghost :size="40" class="text-s-ink" />
                        </div>
                    </Link>

                    <h1
                        class="text-s-on-primary text-4xl font-bold tracking-tight sm:text-5xl"
                    >
                        Domain of
                        <span class="text-primary-gradient">Silence</span>
                    </h1>

                    <p
                        class="text-s-muted mx-auto mt-4 max-w-md text-lg"
                    >
                        A personal platform for notes, finance, drawings, and more. Built with Laravel & Vue 3.
                    </p>

                    <!-- CTA -->
                    <div class="mt-8 flex items-center justify-center gap-3">
                        <Link
                            :href="'/login'"
                            class="inline-flex items-center gap-2 rounded-lg bg-s-lime px-6 py-3 font-semibold text-s-ink transition-all duration-300 hover:opacity-90"
                        >
                            Get Started
                            <ArrowRight :size="18" />
                        </Link>
                    </div>
                </div>
            </section>

            <!-- Stats Section -->
            <section
                v-if="stats"
                class="border-t border-s-hairline px-6 py-12"
            >
                <div class="mx-auto max-w-4xl">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <!-- Notes Count -->
                        <div class="card-themed p-6">
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-s-lime/10">
                                    <BookOpen :size="18" class="text-s-lime" />
                                </div>
                                <div>
                                    <p class="text-s-muted text-xs font-medium uppercase tracking-wider">Notes</p>
                                    <p class="text-s-on-primary text-2xl font-bold">{{ stats.notesCount || 0 }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Tags Count -->
                        <div class="card-themed p-6">
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-s-violet/10">
                                    <Folder :size="18" class="text-s-violet" />
                                </div>
                                <div>
                                    <p class="text-s-muted text-xs font-medium uppercase tracking-wider">Tags</p>
                                    <p class="text-s-on-primary text-2xl font-bold">{{ stats.tagsCount || 0 }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Notes -->
                    <div
                        v-if="stats.recentNotes && stats.recentNotes.length > 0"
                        class="mt-6"
                    >
                        <h2 class="text-s-on-primary mb-4 text-base font-bold">Recent Notes</h2>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div
                                v-for="note in stats.recentNotes.slice(0, 4)"
                                :key="note.id"
                                class="card-themed p-4"
                            >
                                <h3 class="text-s-on-primary mb-1 text-sm font-semibold">{{ note.name }}</h3>
                                <p class="text-s-muted mb-2 line-clamp-2 text-xs">
                                    {{ note.description || 'No description' }}
                                </p>
                                <div v-if="note.tags.length > 0" class="flex flex-wrap gap-1">
                                    <span
                                        v-for="tag in note.tags.slice(0, 3)"
                                        :key="tag.id"
                                        class="inline-flex items-center rounded px-2 py-0.5 text-[10px] font-medium"
                                        :style="{ backgroundColor: tag.color + '25', color: tag.color }"
                                    >
                                        {{ tag.name }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Footer -->
            <footer class="border-t border-s-hairline px-6 py-6">
                <div class="mx-auto max-w-4xl text-center">
                    <p class="text-s-muted text-sm">
                        Built with <span class="text-s-pink">♥</span> using
                        Laravel & Vue 3
                    </p>
                </div>
            </footer>
        </div>
    </div>
</template>
