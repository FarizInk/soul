<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Ghost, BookOpen, Folder, ArrowRight } from 'lucide-vue-next';
import { ref, computed, onMounted, onUnmounted } from 'vue';

defineProps<{
    canRegister?: boolean;
    stats?: {
        notesCount: number;
        tagsCount: number;
        recentNotes: Array<{
            id: string;
            name: string;
            description: string | null;
            tags: Array<{ id: string; name: string; color: string }>;
        }>;
    };
}>();

const page = usePage();
const isLoggedIn = computed(() => !!page.props.auth?.user);

const sentences = [
    'What brings you here?',
    'This place is awful',
    'Cold, dark, freeze, Symbol of death',
    'But, this is me.',
];

const currentIndex = ref(0);
const isVisible = ref(true);
let intervalId: number | null = null;

const nextSentence = () => {
    isVisible.value = false;
    setTimeout(() => {
        currentIndex.value = (currentIndex.value + 1) % sentences.length;
        isVisible.value = true;
    }, 500);
};

onMounted(() => {
    intervalId = window.setInterval(nextSentence, 3000);
});

onUnmounted(() => {
    if (intervalId) clearInterval(intervalId);
});
</script>

<template>
    <Head title="Soul" />

    <div class="bg-background relative flex min-h-[100dvh] flex-col">
        <!-- Gradient-mesh backdrop (upper third) — DESIGN.md signature.
             Layered radial blobs: cream → sherbet → lavender → indigo → ruby. -->
        <div
            class="pointer-events-none absolute inset-x-0 top-0 h-[65vh] overflow-hidden"
            aria-hidden="true"
        >
            <div
                class="absolute inset-0"
                style="background:
                    radial-gradient(38% 60% at 12% 22%, #f5e9d4 0%, transparent 60%),
                    radial-gradient(34% 55% at 31% 32%, #f5a623 0%, transparent 55%),
                    radial-gradient(40% 60% at 54% 26%, #b9b9f9 0%, transparent 60%),
                    radial-gradient(46% 65% at 76% 30%, #533afd 0%, transparent 60%),
                    radial-gradient(34% 55% at 93% 36%, #ea2261 0%, transparent 55%);
                    filter: blur(48px); opacity: 0.5;"
            />
        </div>

        <div class="relative z-10 flex flex-1 flex-col">
            <!-- Hero -->
            <section class="flex flex-1 flex-col items-center justify-center px-6 py-16">
                <div class="animate-fade-in mx-auto max-w-4xl text-center">
                    <Link
                        :href="isLoggedIn ? '/dashboard' : '/login'"
                        class="group relative mb-8 inline-flex cursor-pointer items-center justify-center"
                    >
                        <div
                            class="bg-primary absolute inset-0 rounded-3xl opacity-20 blur-xl transition-opacity duration-300 group-hover:opacity-40"
                        />
                        <div
                            class="bg-primary relative flex h-24 w-24 items-center justify-center rounded-3xl transition-all duration-300 group-hover:scale-110"
                        >
                            <Ghost :size="48" class="text-primary-foreground" />
                        </div>
                    </Link>

                    <h1 class="text-ink text-5xl font-light tracking-tight sm:text-7xl">
                        Domain of
                        <span class="text-primary-gradient">Silence</span>
                    </h1>

                    <p
                        class="text-muted-foreground mx-auto mb-10 flex min-h-[4.5rem] max-w-2xl items-center justify-center text-xl sm:text-2xl"
                    >
                        <transition
                            enter-active-class="transition-all duration-500 ease-out"
                            enter-from-class="opacity-0 translate-y-8"
                            enter-to-class="opacity-100 translate-y-0"
                            leave-active-class="transition-all duration-500 ease-in"
                            leave-from-class="opacity-100 translate-y-0"
                            leave-to-class="opacity-0 -translate-y-8"
                        >
                            <span v-if="isVisible" key="sentence" class="block">
                                {{ sentences[currentIndex] }}
                            </span>
                        </transition>
                    </p>

                    <!-- CTA -->
                    <div class="flex items-center justify-center gap-3">
                        <Link
                            :href="isLoggedIn ? '/dashboard' : '/login'"
                            class="group bg-primary text-primary-foreground inline-flex items-center gap-2 rounded-pill px-6 py-3 text-sm font-medium shadow-sm transition-all hover:bg-primary-hover active:translate-y-px"
                        >
                            {{ isLoggedIn ? 'Dashboard' : 'Get Started' }}
                            <ArrowRight :size="18" class="transition-transform group-hover:translate-x-1" />
                        </Link>
                    </div>
                </div>
            </section>

            <!-- Stats (public) -->
            <section v-if="stats" class="border-border border-t px-6 py-12">
                <div class="mx-auto max-w-4xl">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="bg-card rounded-lg p-6 border border-border">
                            <div class="flex items-center gap-3">
                                <div class="bg-primary/10 flex h-10 w-10 items-center justify-center rounded-lg">
                                    <BookOpen :size="18" class="text-primary" />
                                </div>
                                <div>
                                    <p class="text-muted-foreground text-xs font-medium tracking-wider uppercase">Notes</p>
                                    <p class="text-foreground font-mono text-2xl font-bold tabular-nums">{{ stats.notesCount || 0 }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="bg-card rounded-lg p-6 border border-border">
                            <div class="flex items-center gap-3">
                                <div class="bg-primary/10 flex h-10 w-10 items-center justify-center rounded-lg">
                                    <Folder :size="18" class="text-primary" />
                                </div>
                                <div>
                                    <p class="text-muted-foreground text-xs font-medium tracking-wider uppercase">Tags</p>
                                    <p class="text-foreground font-mono text-2xl font-bold tabular-nums">{{ stats.tagsCount || 0 }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-if="stats.recentNotes && stats.recentNotes.length > 0" class="mt-6">
                        <h2 class="text-foreground mb-4 text-base font-bold">Recent Notes</h2>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div v-for="note in stats.recentNotes.slice(0, 4)" :key="note.id" class="bg-card rounded-lg p-4 border border-border">
                                <h3 class="text-foreground mb-1 text-sm font-semibold">{{ note.name }}</h3>
                                <p class="text-muted-foreground mb-2 line-clamp-2 text-xs">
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
            <footer class="border-border border-t px-6 py-6">
                <div class="mx-auto max-w-4xl text-center">
                    <p class="text-muted-foreground text-sm">
                        Built with <span class="text-gold">&hearts;</span> using Laravel & Vue 3
                    </p>
                </div>
            </footer>
        </div>
    </div>
</template>
