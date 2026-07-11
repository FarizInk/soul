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
        class="bg-canvas-soft flex min-h-svh flex-col items-center justify-center gap-6 p-6 md:p-10"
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
                            class="flex h-12 w-12 items-center justify-center rounded-lg bg-primary transition-transform duration-300 group-hover:scale-110"
                        >
                            <Ghost :size="24" class="text-primary-foreground" />
                        </div>
                    </Link>
                    <div class="space-y-1.5 text-center">
                        <h1 class="text-ink text-xl font-semibold tracking-tight">{{ title }}</h1>
                        <p class="text-muted-foreground text-sm">
                            {{ description }}
                        </p>
                    </div>
                </div>

                <!-- Form Content -->
                <div class="bg-card rounded-lg border border-border p-6 shadow-sm">
                    <slot />
                </div>
            </div>
        </div>
    </div>
</template>
