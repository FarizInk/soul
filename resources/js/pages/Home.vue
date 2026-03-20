<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Ghost } from 'lucide-vue-next';
import { ref, onMounted, onUnmounted } from 'vue';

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

    <div
        class="theme-bg-gradient bg-noise-overlay relative flex h-screen flex-col overflow-hidden"
    >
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

        <div class="relative z-10 flex flex-1 flex-col">
            <!-- Hero Section -->
            <section class="flex flex-1 items-center justify-center px-6 py-12">
                <div class="animate-fade-in mx-auto max-w-4xl text-center">
                    <!-- Logo/Icon -->
                    <Link
                        href="/login"
                        class="group relative mb-8 inline-flex cursor-pointer items-center justify-center"
                    >
                        <div
                            class="absolute inset-0 animate-pulse rounded-3xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] opacity-20 blur-2xl"
                        />
                        <div
                            class="relative flex h-24 w-24 items-center justify-center rounded-3xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] shadow-2xl shadow-[#A855F7]/30 transition-all duration-300 group-hover:scale-110 group-hover:shadow-[#A855F7]/50"
                        >
                            <Ghost :size="48" class="text-white" />
                        </div>
                    </Link>

                    <h1
                        class="text-themed-primary text-5xl font-black tracking-tight sm:text-7xl"
                    >
                        Domain of
                        <span class="text-primary-gradient">Silence</span>
                    </h1>

                    <p
                        class="text-themed-secondary mx-auto mb-12 flex min-h-[4.5rem] max-w-2xl items-center justify-center text-xl sm:text-2xl"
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

                    <!-- CTA Buttons -->
                    <!-- <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
                        <Link
                            href="/login"
                            class="group inline-flex items-center gap-2 px-8 py-4 rounded-xl font-semibold text-white bg-gradient-to-r from-[#A855F7] to-[#9333EA] hover:shadow-xl hover:shadow-[#A855F7]/30 hover:-translate-y-0.5 transition-all duration-300"
                        >
                            Get Started
                            <ArrowRight :size="20" class="group-hover:translate-x-1 transition-transform" />
                        </Link>
                        <Link
                            href="/register"
                            class="inline-flex items-center gap-2 px-8 py-4 rounded-xl font-semibold card-themed border border-themed text-themed-secondary hover:bg-themed-hover hover:text-themed-primary transition-all duration-300"
                        >
                            Create Account
                        </Link>
                    </div> -->
                </div>
            </section>

            <!-- Footer -->
            <footer class="border-themed border-t px-6 py-6">
                <div class="mx-auto max-w-4xl text-center">
                    <p class="text-themed-tertiary text-sm">
                        Built with <span class="text-red-500">♥</span> using
                        Laravel & Vue 3
                    </p>
                </div>
            </footer>
        </div>
    </div>
</template>
