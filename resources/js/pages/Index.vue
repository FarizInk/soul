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
        <!-- Ambient frost glow — quiet, low, off-center. Replaces the Stripe gradient mesh. -->
        <div
            class="pointer-events-none absolute inset-0 overflow-hidden"
            aria-hidden="true"
        >
            <div
                class="absolute left-1/2 top-1/3 h-[60vh] w-[60vh] -translate-x-1/2 -translate-y-1/2 rounded-full"
                style="background: radial-gradient(circle, rgba(62, 107, 140, 0.10) 0%, transparent 70%); filter: blur(60px);"
            />
        </div>

        <div class="relative z-10 flex flex-1 flex-col">
            <!-- Hero — the thesis: silence is the point, not empty space. -->
            <section class="flex flex-1 flex-col items-center justify-center px-6 py-16">
                <div class="mx-auto flex max-w-4xl flex-col items-center text-center">
                    <Link
                        :href="isLoggedIn ? '/dashboard' : '/login'"
                        class="group relative mb-10 inline-flex cursor-pointer items-center justify-center"
                    >
                        <!-- Ghost sits low-opacity in the fog. It is the room's single presence. -->
                        <div
                            class="text-ink/30 group-hover:text-primary/50 flex h-28 w-28 items-center justify-center transition-colors duration-500"
                        >
                            <Ghost :size="72" :stroke-width="1.25" />
                        </div>
                    </Link>

                    <h1 class="font-display text-ink text-4xl sm:text-6xl">
                        Domain of
                        <span class="font-display italic text-primary">Silence</span>
                    </h1>

                    <p
                        class="text-muted-foreground mx-auto mt-8 flex min-h-[4.5rem] max-w-2xl items-center justify-center text-lg sm:text-xl"
                    >
                        <transition
                            enter-active-class="transition-all duration-500 ease-out"
                            enter-from-class="opacity-0 translate-y-6"
                            enter-to-class="opacity-100 translate-y-0"
                            leave-active-class="transition-all duration-500 ease-in"
                            leave-from-class="opacity-100 translate-y-0"
                            leave-to-class="opacity-0 -translate-y-6"
                        >
                            <span v-if="isVisible" key="sentence" class="block font-display italic">
                                {{ sentences[currentIndex] }}
                            </span>
                        </transition>
                    </p>

                    <!-- CTA -->
                    <div class="mt-12 flex items-center justify-center gap-3">
                        <Link
                            :href="isLoggedIn ? '/dashboard' : '/login'"
                            class="group bg-primary text-primary-foreground inline-flex items-center gap-2 rounded-pill px-6 py-3 text-sm font-medium transition-all hover:bg-primary-hover active:translate-y-px"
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
                        <div class="bg-card border-border rounded-lg p-6 border">
                            <div class="flex items-center gap-3">
                                <div class="text-primary flex h-10 w-10 items-center justify-center rounded-lg">
                                    <BookOpen :size="18" />
                                </div>
                                <div>
                                    <p class="text-muted-foreground text-xs font-medium tracking-wider uppercase">Notes</p>
                                    <p class="text-foreground font-mono text-2xl tabular-nums">{{ stats.notesCount || 0 }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="bg-card border-border rounded-lg p-6 border">
                            <div class="flex items-center gap-3">
                                <div class="text-primary flex h-10 w-10 items-center justify-center rounded-lg">
                                    <Folder :size="18" />
                                </div>
                                <div>
                                    <p class="text-muted-foreground text-xs font-medium tracking-wider uppercase">Tags</p>
                                    <p class="text-foreground font-mono text-2xl tabular-nums">{{ stats.tagsCount || 0 }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-if="stats.recentNotes && stats.recentNotes.length > 0" class="mt-6">
                        <h2 class="text-foreground mb-4 font-display text-base">Recent Notes</h2>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div v-for="note in stats.recentNotes.slice(0, 4)" :key="note.id" class="bg-card border-border rounded-lg p-4 border">
                                <h3 class="text-foreground mb-1 text-sm font-medium">{{ note.name }}</h3>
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