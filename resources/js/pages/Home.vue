<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Ghost } from 'lucide-vue-next';
import { ref, onMounted, onUnmounted } from 'vue';

const sentences = [
    'What brings you here?',
    'This place is awful',
    'Cold, dark, freeze, Symbol of death',
    'But, this is me.'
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

    <div class="relative h-screen theme-bg-gradient bg-noise-overlay overflow-hidden flex flex-col">
        <!-- Animated Background Blobs -->
        <div class="fixed inset-0 overflow-hidden pointer-events-none">
            <div class="gradient-blob blob-1 blob-primary blob-primary-light blob-primary-dark light-blob" />
            <div class="gradient-blob blob-2 blob-blue blob-blue-light blob-blue-dark light-blob" />
            <div class="gradient-blob blob-3 blob-primary blob-primary-light blob-primary-dark light-blob" />
        </div>

        <div class="relative z-10 flex-1 flex flex-col">
            <!-- Hero Section -->
            <section class="flex-1 flex items-center justify-center px-6 py-12">
                <div class="max-w-4xl mx-auto text-center animate-fade-in">
                    <!-- Logo/Icon -->
                    <Link href="/login" class="relative inline-flex items-center justify-center mb-8 group cursor-pointer">
                        <div class="absolute inset-0 rounded-3xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] opacity-20 blur-2xl animate-pulse" />
                        <div class="relative w-24 h-24 flex items-center justify-center rounded-3xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] shadow-2xl shadow-[#A855F7]/30 group-hover:scale-110 group-hover:shadow-[#A855F7]/50 transition-all duration-300">
                            <Ghost :size="48" class="text-white" />
                        </div>
                    </Link>

                    <h1 class="text-5xl sm:text-7xl font-black tracking-tight text-themed-primary">
                        Domain of <span class="text-primary-gradient">Silence</span>
                    </h1>

                    <p class="text-xl sm:text-2xl text-themed-secondary mb-12 max-w-2xl mx-auto min-h-[4.5rem] flex items-center justify-center">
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
            <footer class="py-6 px-6 border-t border-themed">
                <div class="max-w-4xl mx-auto text-center">
                    <p class="text-themed-tertiary text-sm">
                        Built with <span class="text-red-500">♥</span> using Laravel & Vue 3
                    </p>
                </div>
            </footer>
        </div>
    </div>
</template>
