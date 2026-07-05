<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { CheckCircle, AlertCircle, X, Info } from 'lucide-vue-next';
import { computed, watch, ref } from 'vue';
import { cn } from '@/lib/utils';

interface FlashMessage {
    success?: string;
    error?: string;
    result?: string;
}

const page = usePage();
const show = ref(false);
const message = ref('');
const type = ref<'success' | 'error' | 'info'>('info');

const flash = computed(() => page.props.flash as FlashMessage | undefined);

watch(
    flash,
    (newFlash) => {
        if (newFlash?.success) {
            message.value = newFlash.success;
            type.value = 'success';
            showNotification();
        } else if (newFlash?.error) {
            message.value = newFlash.error;
            type.value = 'error';
            showNotification();
        } else if (newFlash?.result) {
            message.value = newFlash.result;
            type.value = 'success';
            showNotification();
        }
    },
    { immediate: true },
);

function showNotification() {
    show.value = true;
    setTimeout(() => {
        show.value = false;
    }, 5000);
}

const iconMap = {
    success: CheckCircle,
    error: AlertCircle,
    info: Info,
};

const colorClasses = {
    success: 'bg-success/10 border-success/50 text-success',
    error: 'bg-destructive/10 border-destructive/50 text-destructive',
    info: 'bg-primary/10 border-primary/50 text-primary',
};
</script>

<template>
    <Transition
        enter-active-class="transition-all duration-300 ease-out"
        enter-from-class="translate-x-full opacity-0"
        enter-to-class="translate-x-0 opacity-100"
        leave-active-class="transition-all duration-200 ease-in"
        leave-from-class="translate-x-0 opacity-100"
        leave-to-class="translate-x-full opacity-0"
    >
        <div
            v-if="show && message"
            :class="
                cn(
                    'fixed top-4 right-4 z-50 flex max-w-md items-start gap-3 rounded-lg border px-4 py-3 shadow-lg backdrop-blur-sm',
                    colorClasses[type],
                )
            "
        >
            <component :is="iconMap[type]" :size="20" class="mt-0.5 shrink-0" />
            <p class="flex-1 text-sm font-medium">{{ message }}</p>
            <button
                @click="show = false"
                class="shrink-0 rounded p-0.5 transition-colors hover:bg-white/10"
            >
                <X :size="16" />
            </button>
        </div>
    </Transition>
</template>
