<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, Ghost } from 'lucide-vue-next';
</script>

<template>
    <Head title="Welcome - Soul" />

    <div class="relative h-screen theme-bg-gradient bg-noise-overlay overflow-hidden flex flex-col">
        <!-- Animated Background Blobs -->
        <div class="fixed inset-0 overflow-hidden pointer-events-none">
            <div class="gradient-blob blob-1 blob-yellow blob-yellow-light blob-yellow-dark light-blob" />
            <div class="gradient-blob blob-2 blob-blue blob-blue-light blob-blue-dark light-blob" />
            <div class="gradient-blob blob-3 blob-purple blob-purple-light blob-purple-dark light-blob" />
        </div>

        <div class="relative z-10 flex-1 flex flex-col">
            <!-- Hero Section -->
            <section class="flex-1 flex items-center justify-center px-6 py-12">
                <div class="max-w-4xl mx-auto text-center animate-fade-in">
                    <!-- Logo/Icon -->
                    <div class="relative inline-flex items-center justify-center mb-8">
                        <div class="absolute inset-0 rounded-3xl bg-gradient-to-br from-[#FFD700] to-[#EAB308] opacity-20 blur-2xl animate-pulse" />
                        <div class="relative w-24 h-24 flex items-center justify-center rounded-3xl bg-gradient-to-br from-[#FFD700] to-[#EAB308] shadow-2xl shadow-[#FFD700]/30">
                            <Ghost :size="48" class="text-white" />
                        </div>
                    </div>

                    <h1 class="text-5xl sm:text-7xl font-black tracking-tight text-themed-primary mb-6">
                        Welcome to <span class="text-yellow-gradient">Soul</span>
                    </h1>

                    <p class="text-xl sm:text-2xl text-themed-secondary mb-12 max-w-2xl mx-auto">
                        Your personal space for notes, tags, events, and music integration.
                        <br class="hidden sm:block" />
                        Organize your life, one piece at a time.
                    </p>

                    <!-- CTA Buttons -->
                    <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
                        <Link
                            href="/login"
                            class="group inline-flex items-center gap-2 px-8 py-4 rounded-xl font-semibold text-white bg-gradient-to-r from-[#FFD700] to-[#EAB308] hover:shadow-xl hover:shadow-[#FFD700]/30 hover:-translate-y-0.5 transition-all duration-300"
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
                    </div>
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
