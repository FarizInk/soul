<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3'
import { Sparkles, ExternalLink, Loader2, Copy, Check } from 'lucide-vue-next'
import { computed, ref } from 'vue'
import AppLayout from '@/layouts/AppLayout.vue'
import summarizer from '@/routes/summarizer'
import { type BreadcrumbItem } from '@/types'

interface SummaryResult {
    success: boolean
    summary?: string
    content_length?: number
    url?: string
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Summarizer',
        href: summarizer.index().url,
    },
]

const page = usePage()
const copied = ref(false)

const form = useForm({
    url: '',
})

// Get summary from page props using computed
const result = computed(() => {
    return (page.props.summary as SummaryResult | null) || null
})

const summarize = () => {
    if (!form.url.trim()) return

    form.post(summarizer.summarize().url, {
        onSuccess: () => {
            form.reset()
        },
    })
}

const copyToClipboard = () => {
    if (result.value?.summary) {
        navigator.clipboard.writeText(result.value.summary)
        copied.value = true
        setTimeout(() => {
            copied.value = false
        }, 2000)
    }
}
</script>

<template>
    <Head title="Summarize Link" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="relative min-h-screen theme-bg-gradient bg-noise-overlay">
            <!-- Animated Background Blobs -->
            <div class="fixed inset-0 overflow-hidden pointer-events-none">
                <div class="gradient-blob blob-1 blob-primary blob-primary-light blob-primary-dark light-blob" />
                <div class="gradient-blob blob-2 blob-blue blob-blue-light blob-blue-dark light-blob" />
                <div class="gradient-blob blob-3 blob-primary blob-primary-light blob-primary-dark light-blob" />
            </div>

            <div class="relative z-10 max-w-4xl mx-auto p-4 sm:p-6 lg:p-8">
                <!-- Header -->
                <header class="flex flex-col sm:flex-row sm:items-center gap-4 py-6 sm:py-8 mb-6 animate-fade-in">
                    <div class="flex items-center gap-4">
                        <div class="relative shrink-0">
                            <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] opacity-50 animate-pulse" />
                            <div class="relative w-12 h-12 sm:w-14 sm:h-14 flex items-center justify-center rounded-2xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] shadow-lg shadow-[#A855F7]/30">
                                <Sparkles :size="20" class="sm:hidden text-white" />
                                <Sparkles :size="24" class="hidden sm:block text-white" />
                            </div>
                        </div>
                        <div>
                            <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-themed-primary">Summarize Link</h1>
                            <p class="text-sm sm:text-base text-themed-secondary">Extract and summarize content from any URL</p>
                        </div>
                    </div>
                </header>

                <!-- Main Card -->
                <div class="p-4 sm:p-6 rounded-2xl card-themed backdrop-blur-xl animate-fade-in" style="--delay: 0.1s">
                    <div class="space-y-6">
                        <!-- URL Input -->
                        <form @submit.prevent="summarize" class="space-y-2 sm:space-y-3">
                            <label class="text-sm font-medium text-themed-primary">URL to Summarize *</label>
                            <div class="flex flex-col sm:flex-row gap-2 sm:gap-3">
                                <input
                                    v-model="form.url"
                                    type="url"
                                    placeholder="https://example.com/article"
                                    class="flex-1 w-full sm:w-auto px-4 py-3 rounded-xl bg-themed-input border border-themed text-themed-primary placeholder:text-themed-quaternary focus:outline-none focus:border-[#A855F7]/50 focus:ring-2 focus:ring-[#A855F7]/20 transition-all text-sm"
                                    :disabled="form.processing"
                                />
                                <button
                                    type="submit"
                                    :disabled="form.processing || !form.url.trim()"
                                    class="w-full sm:w-auto px-4 sm:px-6 py-3 rounded-xl font-semibold text-sm text-white bg-gradient-to-br from-[#A855F7] to-[#9333EA] hover:shadow-xl hover:shadow-[#A855F7]/30 disabled:opacity-50 disabled:cursor-not-allowed transition-all flex items-center justify-center gap-2 shrink-0"
                                >
                                    <Loader2 v-if="form.processing" :size="16" class="animate-spin" />
                                    <Sparkles v-else :size="16" />
                                    <span>{{ form.processing ? 'Processing...' : 'Summarize' }}</span>
                                </button>
                            </div>
                            <p v-if="form.errors.url" class="text-sm text-red-400">{{ form.errors.url }}</p>
                        </form>

                        <!-- Result -->
                        <div v-if="result && result.summary" class="space-y-4">
                            <!-- Result Header -->
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3 sm:p-4 rounded-xl bg-themed-input border border-themed">
                                <div class="flex items-center gap-3 min-w-0 flex-1">
                                    <ExternalLink :size="16" class="text-[#A855F7] shrink-0" />
                                    <div class="flex-1 min-w-0">
                                        <p class="text-xs sm:text-sm font-medium text-themed-primary truncate">{{ result.url }}</p>
                                        <p class="text-xs text-themed-tertiary">{{ result.content_length?.toLocaleString() }} characters</p>
                                    </div>
                                </div>
                                <button
                                    @click="copyToClipboard"
                                    class="p-2 rounded-lg hover:bg-themed-hover transition-colors shrink-0"
                                    title="Copy to clipboard"
                                >
                                    <Check v-if="copied" :size="16" class="text-green-500" />
                                    <Copy v-else :size="16" class="text-themed-secondary" />
                                </button>
                            </div>

                            <!-- Summary Content -->
                            <div class="p-4 sm:p-5 rounded-xl bg-themed-input border border-themed">
                                <div class="prose prose-invert max-w-none text-themed-primary text-sm">
                                    <div class="whitespace-pre-wrap">{{ result.summary }}</div>
                                </div>
                            </div>
                        </div>

                        <!-- Empty State -->
                        <div v-if="!result && !form.processing" class="py-8 sm:py-12 text-center">
                            <div class="w-14 h-14 sm:w-16 sm:h-16 mx-auto flex items-center justify-center rounded-2xl bg-themed-input border border-themed mb-4">
                                <Sparkles :size="24" class="sm:hidden text-themed-quaternary" />
                                <Sparkles :size="32" class="hidden sm:block text-themed-quaternary" />
                            </div>
                            <h3 class="text-base sm:text-lg font-semibold text-themed-primary mb-2">Ready to Summarize</h3>
                            <p class="text-sm text-themed-tertiary max-w-md mx-auto">
                                Enter a URL above and click "Summarize" to extract and summarize the content using AI.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Info Card -->
                <div class="mt-6 p-4 rounded-xl card-themed border border-themed">
                    <h3 class="text-sm font-semibold text-themed-primary mb-3">How it works</h3>
                    <ol class="text-sm text-themed-secondary space-y-2 list-decimal list-inside">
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
