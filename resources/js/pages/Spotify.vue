<script setup lang="ts">
import { ref, computed } from 'vue'
import { Head, useForm } from '@inertiajs/vue3'
import { Music, Shield, Lock, Info, ExternalLink } from 'lucide-vue-next'
import AppLayout from '@/layouts/AppLayout.vue'
import { type BreadcrumbItem } from '@/types'
import { generate } from '@/actions/App/Http/Controllers/SpotifyController'

interface Props {
    scopes?: string[]
    spotify?: {
        connected: boolean
        token_type?: string | null
        scope?: string | null
        updated_at?: string | null
    }
}

const props = withDefaults(defineProps<Props>(), {
    scopes: () => [],
    spotify: () => ({ connected: false }),
})

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Spotify', href: '/spotify' },
]

const form = useForm({
    scopes: [] as string[],
})

const error = ref('')

const toggleScope = (scope: string) => {
    const index = form.scopes.indexOf(scope)
    if (index > -1) {
        form.scopes.splice(index, 1)
    } else {
        form.scopes.push(scope)
    }
}

const handleSubmit = () => {
    error.value = ''
    form.post(generate.form().action, {
        onError: (errors) => {
            error.value = Object.values(errors)[0] || 'Failed to generate authorization URL'
        },
    })
}

const formatScope = (scope: string) => {
    return scope.split('-').map(word =>
        word.charAt(0).toUpperCase() + word.slice(1)
    ).join(' ')
}

const selectedCount = computed(() => form.scopes.length)
const allSelected = computed(() => form.scopes.length === props.scopes.length)
const someSelected = computed(() => form.scopes.length > 0 && !allSelected.value)

const toggleAll = () => {
    if (allSelected.value) {
        form.scopes = []
    } else {
        form.scopes = [...props.scopes]
    }
}
</script>

<template>
    <Head title="Spotify - Soul" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="relative min-h-screen theme-bg-gradient bg-noise-overlay">
            <!-- Animated Background Blobs -->
            <div class="fixed inset-0 overflow-hidden pointer-events-none">
                <div class="gradient-blob blob-1 blob-green blob-green-light blob-green-dark light-blob" />
                <div class="gradient-blob blob-2 blob-green blob-green-light blob-green-dark light-blob" />
                <div class="gradient-blob blob-3 blob-green blob-green-light blob-green-dark light-blob" />
            </div>

            <div class="relative z-10 max-w-3xl mx-auto p-6 sm:p-8">
                <!-- Hero Header -->
                <header class="flex items-center gap-4 py-10 mb-4 animate-fade-in">
                    <div class="relative">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-[#1DB954] to-[#169c46] opacity-50 animate-pulse" />
                        <div class="relative w-16 h-16 sm:w-18 sm:h-18 flex items-center justify-center rounded-2xl bg-gradient-to-br from-[#1DB954] to-[#169c46] shadow-lg shadow-[#1DB954]/30">
                            <Music :size="28" class="text-themed-primary" />
                        </div>
                    </div>
                    <div class="flex-1">
                        <h1 class="text-3xl sm:text-4xl font-black tracking-tight">
                            <span class="bg-gradient-to-r from-[#1DB954] via-[#1ed760] to-[#169c46] bg-clip-text text-transparent">Spotify</span>
                            <span class="text-themed-primary"> Integration</span>
                        </h1>
                        <p class="mt-1 text-themed-secondary">Connect your account to unlock the music API</p>
                    </div>
                    <div :class="[
                        'flex items-center gap-2 px-4 py-2 rounded-full backdrop-blur-sm text-sm font-medium transition-all',
                        props.spotify?.connected
                            ? 'bg-[#1DB954]/15 border border-[#1DB954]/30 text-[#1DB954]'
                            : 'bg-themed-hover border border-themed text-themed-tertiary'
                    ]">
                        <span :class="[
                            'w-2 h-2 rounded-full',
                            props.spotify?.connected ? 'bg-[#1DB954] animate-status-pulse' : 'bg-themed-quaternary'
                        ]" />
                        <span>{{ props.spotify?.connected ? 'Connected' : 'Not Connected' }}</span>
                    </div>
                </header>

                <!-- Error Alert -->
                <div v-if="error" class="flex items-center gap-3 p-4 mb-6 rounded-xl bg-red-500/10 border border-red-500/20 backdrop-blur-sm animate-fade-in" style="--delay: 0.1s">
                    <div class="flex items-center justify-center w-8 h-8 rounded-lg bg-red-500/20">
                        <Info :size="16" class="text-red-400" />
                    </div>
                    <span class="text-red-300 text-sm">{{ error }}</span>
                </div>

                <!-- Connection Card (when connected) -->
                <div v-if="props.spotify?.connected" class="p-5 mb-6 rounded-2xl card-themed backdrop-blur-xl animate-fade-in" style="--delay: 0.15s">
                    <div class="flex items-center gap-3 pb-4 border-b border-themed">
                        <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-gradient-to-br from-[#1DB954] to-[#169c46]">
                            <Music :size="22" class="text-themed-primary" />
                        </div>
                        <div>
                            <h3 class="font-semibold text-themed-primary">Account Linked</h3>
                            <p class="text-sm text-themed-tertiary">
                                {{ props.spotify.updated_at ? `Active since ${new Date(props.spotify.updated_at).toLocaleDateString()}` : 'Connected' }}
                            </p>
                        </div>
                        <div class="ml-auto flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-[#1DB954]/15 border border-[#1DB954]/30 text-[#1DB954] text-xs font-semibold">
                            <Shield :size="12" />
                            <span>Secure</span>
                        </div>
                    </div>
                    <div class="pt-4 space-y-4">
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-themed-tertiary">Token Type</span>
                            <span class="text-sm text-themed-primary font-mono font-medium">{{ props.spotify.token_type }}</span>
                        </div>
                        <div class="space-y-2">
                            <span class="text-sm text-themed-tertiary">Granted Permissions</span>
                            <div class="flex flex-wrap gap-2">
                                <span v-for="(s, idx) in props.spotify.scope?.split(' ')" :key="idx"
                                    class="px-2.5 py-1 rounded-md bg-[#1DB954]/15 border border-[#1DB954]/25 text-[#1DB954] text-xs font-medium">
                                    {{ formatScope(s) }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Main Form Card -->
                <div class="p-6 mb-6 rounded-2xl card-themed backdrop-blur-xl animate-fade-in" style="--delay: 0.2s">
                    <div class="flex items-start justify-between gap-4 mb-6">
                        <div>
                            <h2 class="text-xl font-bold text-themed-primary">Select Permissions</h2>
                            <p class="text-sm text-themed-tertiary mt-1">Choose which Spotify API scopes to authorize</p>
                        </div>
                        <button
                            @click="toggleAll"
                            :class="[
                                'px-4 py-2 rounded-lg text-sm font-medium border transition-all',
                                someSelected || allSelected
                                    ? 'bg-[#1DB954]/15 border-[#1DB954]/40 text-[#1DB954]'
                                    : 'bg-transparent border-themed text-themed-secondary hover:bg-themed-hover hover:border-themed'
                            ]"
                        >
                            {{ allSelected ? 'Deselect All' : 'Select All' }}
                        </button>
                    </div>

                    <!-- Scopes Grid -->
                    <div class="space-y-1 max-h-[400px] overflow-y-auto pr-2 mb-6 scrollbar-thin scrollbar-thumb-white/15 scrollbar-track-white/5 hover:scrollbar-thumb-white/25">
                        <label
                            v-for="scope in props.scopes"
                            :key="scope"
                            :class="[
                                'flex items-center gap-4 p-4 rounded-xl cursor-pointer transition-all duration-200 group',
                                form.scopes.includes(scope)
                                    ? 'bg-[#1DB954]/8 border border-[#1DB954]/30'
                                    : 'bg-themed-input border border-themed hover:bg-themed-hover hover:border-themed hover:translate-x-1'
                            ]"
                        >
                            <input type="checkbox" :value="scope" :checked="form.scopes.includes(scope)" @change="toggleScope(scope)" class="hidden" />
                            <div class="flex-1">
                                <div class="font-medium text-themed-primary">{{ formatScope(scope) }}</div>
                                <code class="text-xs text-themed-quaternary font-mono">{{ scope }}</code>
                            </div>
                            <div :class="[
                                'w-6 h-6 flex items-center justify-center rounded-md border-2 transition-all',
                                form.scopes.includes(scope)
                                    ? 'bg-[#1DB954] border-[#1DB954]'
                                    : 'bg-themed-hover border-themed'
                            ]">
                                <span v-if="form.scopes.includes(scope)" class="text-themed-primary text-sm font-bold scale-in">✓</span>
                            </div>
                        </label>
                    </div>

                    <!-- Selected Count -->
                    <div v-if="selectedCount > 0" class="flex items-center gap-3 p-4 mb-6 rounded-xl bg-[#1DB954]/8 border border-[#1DB954]/20">
                        <span class="w-2 h-2 rounded-full bg-[#1DB954] shadow-[0_0_12px_rgba(29,185,84,0.5)]" />
                        <span class="text-sm text-[#1DB954] font-medium">
                            {{ selectedCount }} permission{{ selectedCount !== 1 ? 's' : '' }} selected
                        </span>
                    </div>

                    <!-- Submit Button -->
                    <button
                        @click="handleSubmit"
                        :disabled="form.processing || form.scopes.length === 0"
                        :class="[
                            'w-full flex items-center justify-center gap-3 px-6 py-4 rounded-xl font-semibold text-themed-primary transition-all duration-300',
                            form.processing || form.scopes.length === 0
                                ? 'opacity-50 cursor-not-allowed'
                                : 'bg-gradient-to-br from-[#1DB954] to-[#169c46] hover:-translate-y-0.5 hover:shadow-xl hover:shadow-[#1DB954]/30 active:translate-y-0'
                        ]"
                    >
                        <span v-if="form.processing" class="w-5 h-5 border-2 border-themed-quaternary border-t-white rounded-full animate-spin" />
                        <Music v-else :size="18" />
                        <span>{{ form.processing ? 'Connecting...' : 'Connect to Spotify' }}</span>
                        <ExternalLink v-if="!form.processing" :size="16" class="ml-auto text-themed-secondary" />
                    </button>
                </div>

                <!-- Info Grid -->
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 animate-fade-in" style="--delay: 0.25s">
                    <div class="p-5 rounded-2xl bg-themed-input border border-themed hover:bg-themed-hover hover:border-themed transition-all duration-300 -translate-y-0 hover:-translate-y-0.5">
                        <div class="w-11 h-11 flex items-center justify-center rounded-xl bg-blue-500/15 text-blue-400 mb-4">
                            <Lock :size="20" />
                        </div>
                        <h3 class="font-semibold text-themed-primary mb-1">OAuth 2.0 Flow</h3>
                        <p class="text-sm text-themed-tertiary leading-relaxed">Secure authorization redirect. Your credentials never touch our servers.</p>
                    </div>
                    <div class="p-5 rounded-2xl bg-themed-input border border-themed hover:bg-themed-hover hover:border-themed transition-all duration-300 -translate-y-0 hover:-translate-y-0.5">
                        <div class="w-11 h-11 flex items-center justify-center rounded-xl bg-[#1DB954]/15 text-[#1DB954] mb-4">
                            <Shield :size="20" />
                        </div>
                        <h3 class="font-semibold text-themed-primary mb-1">Auto Refresh</h3>
                        <p class="text-sm text-themed-tertiary leading-relaxed">Tokens refresh automatically. Stay connected without re-authenticating.</p>
                    </div>
                    <div class="p-5 rounded-2xl bg-themed-input border border-themed hover:bg-themed-hover hover:border-themed transition-all duration-300 sm:col-span-2 lg:col-span-1 -translate-y-0 hover:-translate-y-0.5">
                        <div class="w-11 h-11 flex items-center justify-center rounded-xl bg-green-500/15 text-green-400 mb-4">
                            <Info :size="20" />
                        </div>
                        <h3 class="font-semibold text-themed-primary mb-1">Admin Access</h3>
                        <p class="text-sm text-themed-tertiary leading-relaxed">This page is admin-only. All actions are logged and monitored.</p>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
