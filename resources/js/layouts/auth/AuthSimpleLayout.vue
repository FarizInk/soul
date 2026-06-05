<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Ghost } from 'lucide-vue-next';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div
        class="flex min-h-svh flex-col items-center justify-center gap-6 bg-s-canvas-dark p-6 md:p-10"
    >
        <div class="w-full max-w-sm">
            <div class="flex flex-col gap-8">
                <!-- Logo & Header -->
                <div class="flex flex-col items-center gap-5">
                    <Link
                        :href="home()"
                        class="group flex flex-col items-center gap-3"
                    >
                        <div
                            class="flex h-12 w-12 items-center justify-center rounded-lg bg-s-lime transition-transform duration-300 group-hover:scale-110"
                        >
                            <Ghost :size="24" class="text-s-ink" />
                        </div>
                    </Link>
                    <div class="space-y-1.5 text-center">
                        <h1 class="text-s-on-primary text-xl font-bold tracking-tight">{{ title }}</h1>
                        <p class="text-s-muted text-sm">
                            {{ description }}
                        </p>
                    </div>
                </div>

                <!-- Form Content -->
                <div class="card-themed p-6">
                    <slot />
                </div>
            </div>
        </div>
    </div>
</template>
