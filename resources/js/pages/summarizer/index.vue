<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { Sparkles, ExternalLink, Loader2, Copy, Check } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import FluidAppLayout from '@/layouts/FluidAppLayout.vue';
import summarizer from '@/routes/summarizer';
import { type BreadcrumbItem } from '@/types';

interface SummaryResult {
    success: boolean;
    summary?: string;
    content_length?: number;
    url?: string;
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Summarizer',
        href: summarizer.index().url,
    },
];

const page = usePage();
const copied = ref(false);

const form = useForm({
    url: '',
});

// Get summary from flash props (redirected back after POST)
const result = computed(() => {
    return (page.props.flash?.summary as SummaryResult | null) || null;
});

const summarize = () => {
    if (!form.url.trim()) return;

    form.post(summarizer.summarize().url, {
        onSuccess: () => {
            form.reset();
        },
    });
};

const copyToClipboard = () => {
    if (result.value?.summary) {
        navigator.clipboard.writeText(result.value.summary);
        copied.value = true;
        setTimeout(() => {
            copied.value = false;
        }, 2000);
    }
};
</script>

<template>
    <Head title="Summarize Link" />

    <FluidAppLayout :breadcrumbs="breadcrumbs">
        <!-- Toolbar -->
        <div class="bg-card mb-4 flex items-center justify-between rounded-lg p-3 border border-border">
            <div>
                <h1 class="text-ink text-lg font-bold">Summarize Link</h1>
                <p class="text-ink-muted text-xs">Extract and summarize content from any URL</p>
            </div>
        </div>

        <!-- Main Card -->
        <div class="bg-card rounded-lg p-4 sm:p-6 border border-border">
            <div class="space-y-5">
                <!-- URL Input -->
                <form @submit.prevent="summarize" class="space-y-2 sm:space-y-3">
                    <label class="text-foreground text-sm font-medium">
                        URL to Summarize <span class="text-destructive">*</span>
                    </label>
                    <div class="flex flex-col gap-2 sm:flex-row sm:gap-3">
                        <input
                            v-model="form.url"
                            type="url"
                            placeholder="https://example.com/article"
                            class="bg-popover border-border text-foreground placeholder:text-muted-foreground/70 w-full flex-1 rounded-lg border px-4 py-2.5 text-sm transition-all focus:border-primary/30 focus:ring-2 focus:ring-primary/10 focus:outline-none sm:w-auto"
                            :disabled="form.processing"
                        />
                        <button
                            type="submit"
                            :disabled="form.processing || !form.url.trim()"
                            class="bg-primary hover:bg-primary-hover text-on-primary flex w-full shrink-0 items-center justify-center gap-2 rounded-lg px-4 py-2.5 text-sm font-semibold transition-all disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto sm:px-6"
                        >
                            <Loader2 v-if="form.processing" :size="15" class="animate-spin" />
                            <Sparkles v-else :size="15" />
                            <span>{{ form.processing ? 'Processing...' : 'Summarize' }}</span>
                        </button>
                    </div>
                    <p v-if="form.errors.url" class="text-destructive text-sm">
                        {{ form.errors.url }}
                    </p>
                </form>

                <!-- Result -->
                <div v-if="result && result.summary" class="space-y-3">
                    <!-- Result Header -->
                    <div class="border-border bg-popover flex flex-col justify-between gap-3 rounded-lg border p-3 sm:flex-row sm:items-center">
                        <div class="flex min-w-0 flex-1 items-center gap-3">
                            <ExternalLink :size="15" class="text-primary shrink-0" />
                            <div class="min-w-0 flex-1">
                                <p class="text-foreground truncate text-xs font-medium sm:text-sm">
                                    {{ result.url }}
                                </p>
                                <p class="text-muted-foreground/70 text-xs">
                                    {{ result.content_length?.toLocaleString() }} characters
                                </p>
                            </div>
                        </div>
                        <button
                            @click="copyToClipboard"
                            class="hover:bg-muted shrink-0 rounded-md p-2 transition-colors"
                            title="Copy to clipboard"
                        >
                            <Check v-if="copied" :size="15" class="text-success" />
                            <Copy v-else :size="15" class="text-muted-foreground" />
                        </button>
                    </div>

                    <!-- Summary Content -->
                    <div class="border-l-2 border-primary bg-muted/30 rounded-r-lg p-4">
                        <div class="prose prose-invert text-foreground max-w-none text-sm">
                            <div class="whitespace-pre-wrap">{{ result.summary }}</div>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-if="!result && !form.processing" class="py-8 text-center sm:py-10">
                    <div class="border-border bg-popover mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-lg border">
                        <Sparkles :size="22" class="text-muted-foreground/70" />
                    </div>
                    <h3 class="text-foreground mb-1 text-base font-semibold">
                        Ready to Summarize
                    </h3>
                    <p class="text-muted-foreground/70 mx-auto max-w-md text-sm">
                        Enter a URL above and click "Summarize" to extract and summarize the content using AI.
                    </p>
                </div>
            </div>
        </div>

        <!-- Info Card -->
        <div class="bg-card mt-4 rounded-lg p-4 border border-border">
            <h3 class="text-foreground mb-3 text-sm font-semibold">
                How it works
            </h3>
            <ol class="text-muted-foreground list-inside list-decimal space-y-1.5 text-sm">
                <li>Enter a URL to any webpage or article</li>
                <li>Content is extracted via web fetch</li>
                <li>AI summarizes the content</li>
                <li>Results are displayed instantly (not saved)</li>
            </ol>
        </div>
    </FluidAppLayout>
</template>
