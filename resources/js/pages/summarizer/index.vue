<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { Sparkles, ExternalLink, Loader2, Copy, Check } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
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

// Get summary from page props using computed
const result = computed(() => {
    return (page.props.summary as SummaryResult | null) || null;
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

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="theme-bg-gradient bg-noise-overlay relative min-h-screen">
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

            <div class="relative z-10 mx-auto max-w-4xl p-4 sm:p-6 lg:p-8">
                <!-- Header -->
                <header
                    class="animate-fade-in mb-6 flex flex-col gap-4 py-6 sm:flex-row sm:items-center sm:py-8"
                >
                    <div class="flex items-center gap-4">
                        <div class="relative shrink-0">
                            <div
                                class="absolute inset-0 animate-pulse rounded-2xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] opacity-50"
                            />
                            <div
                                class="relative flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] shadow-lg shadow-[#A855F7]/30 sm:h-14 sm:w-14"
                            >
                                <Sparkles
                                    :size="20"
                                    class="text-white sm:hidden"
                                />
                                <Sparkles
                                    :size="24"
                                    class="hidden text-white sm:block"
                                />
                            </div>
                        </div>
                        <div>
                            <h1
                                class="text-themed-primary text-2xl font-black tracking-tight sm:text-3xl"
                            >
                                Summarize Link
                            </h1>
                            <p
                                class="text-themed-secondary text-sm sm:text-base"
                            >
                                Extract and summarize content from any URL
                            </p>
                        </div>
                    </div>
                </header>

                <!-- Main Card -->
                <div
                    class="card-themed animate-fade-in rounded-2xl p-4 backdrop-blur-xl sm:p-6"
                    style="--delay: 0.1s"
                >
                    <div class="space-y-6">
                        <!-- URL Input -->
                        <form
                            @submit.prevent="summarize"
                            class="space-y-2 sm:space-y-3"
                        >
                            <label
                                class="text-themed-primary text-sm font-medium"
                                >URL to Summarize *</label
                            >
                            <div
                                class="flex flex-col gap-2 sm:flex-row sm:gap-3"
                            >
                                <input
                                    v-model="form.url"
                                    type="url"
                                    placeholder="https://example.com/article"
                                    class="bg-themed-input border-themed text-themed-primary placeholder:text-themed-quaternary w-full flex-1 rounded-xl border px-4 py-3 text-sm transition-all focus:border-[#A855F7]/50 focus:ring-2 focus:ring-[#A855F7]/20 focus:outline-none sm:w-auto"
                                    :disabled="form.processing"
                                />
                                <button
                                    type="submit"
                                    :disabled="
                                        form.processing || !form.url.trim()
                                    "
                                    class="flex w-full shrink-0 items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] px-4 py-3 text-sm font-semibold text-white transition-all hover:shadow-xl hover:shadow-[#A855F7]/30 disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto sm:px-6"
                                >
                                    <Loader2
                                        v-if="form.processing"
                                        :size="16"
                                        class="animate-spin"
                                    />
                                    <Sparkles v-else :size="16" />
                                    <span>{{
                                        form.processing
                                            ? 'Processing...'
                                            : 'Summarize'
                                    }}</span>
                                </button>
                            </div>
                            <p
                                v-if="form.errors.url"
                                class="text-sm text-red-400"
                            >
                                {{ form.errors.url }}
                            </p>
                        </form>

                        <!-- Result -->
                        <div v-if="result && result.summary" class="space-y-4">
                            <!-- Result Header -->
                            <div
                                class="bg-themed-input border-themed flex flex-col justify-between gap-3 rounded-xl border p-3 sm:flex-row sm:items-center sm:p-4"
                            >
                                <div
                                    class="flex min-w-0 flex-1 items-center gap-3"
                                >
                                    <ExternalLink
                                        :size="16"
                                        class="shrink-0 text-[#A855F7]"
                                    />
                                    <div class="min-w-0 flex-1">
                                        <p
                                            class="text-themed-primary truncate text-xs font-medium sm:text-sm"
                                        >
                                            {{ result.url }}
                                        </p>
                                        <p class="text-themed-tertiary text-xs">
                                            {{
                                                result.content_length?.toLocaleString()
                                            }}
                                            characters
                                        </p>
                                    </div>
                                </div>
                                <button
                                    @click="copyToClipboard"
                                    class="hover:bg-themed-hover shrink-0 rounded-lg p-2 transition-colors"
                                    title="Copy to clipboard"
                                >
                                    <Check
                                        v-if="copied"
                                        :size="16"
                                        class="text-green-500"
                                    />
                                    <Copy
                                        v-else
                                        :size="16"
                                        class="text-themed-secondary"
                                    />
                                </button>
                            </div>

                            <!-- Summary Content -->
                            <div
                                class="bg-themed-input border-themed rounded-xl border p-4 sm:p-5"
                            >
                                <div
                                    class="prose prose-invert text-themed-primary max-w-none text-sm"
                                >
                                    <div class="whitespace-pre-wrap">
                                        {{ result.summary }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Empty State -->
                        <div
                            v-if="!result && !form.processing"
                            class="py-8 text-center sm:py-12"
                        >
                            <div
                                class="bg-themed-input border-themed mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl border sm:h-16 sm:w-16"
                            >
                                <Sparkles
                                    :size="24"
                                    class="text-themed-quaternary sm:hidden"
                                />
                                <Sparkles
                                    :size="32"
                                    class="text-themed-quaternary hidden sm:block"
                                />
                            </div>
                            <h3
                                class="text-themed-primary mb-2 text-base font-semibold sm:text-lg"
                            >
                                Ready to Summarize
                            </h3>
                            <p
                                class="text-themed-tertiary mx-auto max-w-md text-sm"
                            >
                                Enter a URL above and click "Summarize" to
                                extract and summarize the content using AI.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Info Card -->
                <div
                    class="card-themed border-themed mt-6 rounded-xl border p-4"
                >
                    <h3 class="text-themed-primary mb-3 text-sm font-semibold">
                        How it works
                    </h3>
                    <ol
                        class="text-themed-secondary list-inside list-decimal space-y-2 text-sm"
                    >
                        <li>Enter a URL to any webpage or article</li>
                        <li>Content is extracted using r.jina.ai</li>
                        <li>AI (Gemini 1.5 Flash) summarizes the content</li>
                        <li>Results are displayed instantly (not saved)</li>
                    </ol>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
