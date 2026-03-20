<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Music, Shield, Lock, Info, ExternalLink } from 'lucide-vue-next';
import { ref, computed } from 'vue';
import { generate } from '@/actions/App/Http/Controllers/SpotifyController';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';

interface Props {
    scopes?: string[];
    spotify?: {
        connected: boolean;
        token_type?: string | null;
        scope?: string | null;
        updated_at?: string | null;
    };
}

const props = withDefaults(defineProps<Props>(), {
    scopes: () => [],
    spotify: () => ({ connected: false }),
});

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Spotify', href: '/spotify' },
];

const form = useForm({
    scopes: [] as string[],
});

const error = ref('');

const toggleScope = (scope: string) => {
    const index = form.scopes.indexOf(scope);
    if (index > -1) {
        form.scopes.splice(index, 1);
    } else {
        form.scopes.push(scope);
    }
};

const handleSubmit = () => {
    error.value = '';
    form.post(generate.form().action, {
        onError: (errors) => {
            error.value =
                Object.values(errors)[0] ||
                'Failed to generate authorization URL';
        },
    });
};

const formatScope = (scope: string) => {
    return scope
        .split('-')
        .map((word) => word.charAt(0).toUpperCase() + word.slice(1))
        .join(' ');
};

const selectedCount = computed(() => form.scopes.length);
const allSelected = computed(() => form.scopes.length === props.scopes.length);
const someSelected = computed(
    () => form.scopes.length > 0 && !allSelected.value,
);

const toggleAll = () => {
    if (allSelected.value) {
        form.scopes = [];
    } else {
        form.scopes = [...props.scopes];
    }
};
</script>

<template>
    <Head title="Spotify" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="theme-bg-gradient bg-noise-overlay relative min-h-screen">
            <!-- Animated Background Blobs -->
            <div class="pointer-events-none fixed inset-0 overflow-hidden">
                <div
                    class="gradient-blob blob-1 blob-green blob-green-light blob-green-dark light-blob"
                />
                <div
                    class="gradient-blob blob-2 blob-green blob-green-light blob-green-dark light-blob"
                />
                <div
                    class="gradient-blob blob-3 blob-green blob-green-light blob-green-dark light-blob"
                />
            </div>

            <div class="relative z-10 mx-auto max-w-3xl p-6 sm:p-8">
                <!-- Hero Header -->
                <header
                    class="animate-fade-in mb-4 flex items-center gap-4 py-10"
                >
                    <div class="relative">
                        <div
                            class="absolute inset-0 animate-pulse rounded-2xl bg-gradient-to-br from-[#1DB954] to-[#169c46] opacity-50"
                        />
                        <div
                            class="relative flex h-16 w-16 items-center justify-center rounded-2xl bg-gradient-to-br from-[#1DB954] to-[#169c46] shadow-lg shadow-[#1DB954]/30 sm:h-18 sm:w-18"
                        >
                            <Music :size="28" class="text-themed-primary" />
                        </div>
                    </div>
                    <div class="flex-1">
                        <h1
                            class="text-3xl font-black tracking-tight sm:text-4xl"
                        >
                            <span
                                class="bg-gradient-to-r from-[#1DB954] via-[#1ed760] to-[#169c46] bg-clip-text text-transparent"
                                >Spotify</span
                            >
                            <span class="text-themed-primary">
                                Integration</span
                            >
                        </h1>
                        <p class="text-themed-secondary mt-1">
                            Connect your account to unlock the music API
                        </p>
                    </div>
                    <div
                        :class="[
                            'flex items-center gap-2 rounded-full px-4 py-2 text-sm font-medium backdrop-blur-sm transition-all',
                            props.spotify?.connected
                                ? 'border border-[#1DB954]/30 bg-[#1DB954]/15 text-[#1DB954]'
                                : 'bg-themed-hover border-themed text-themed-tertiary border',
                        ]"
                    >
                        <span
                            :class="[
                                'h-2 w-2 rounded-full',
                                props.spotify?.connected
                                    ? 'animate-status-pulse bg-[#1DB954]'
                                    : 'bg-themed-quaternary',
                            ]"
                        />
                        <span>{{
                            props.spotify?.connected
                                ? 'Connected'
                                : 'Not Connected'
                        }}</span>
                    </div>
                </header>

                <!-- Error Alert -->
                <div
                    v-if="error"
                    class="animate-fade-in mb-6 flex items-center gap-3 rounded-xl border border-red-500/20 bg-red-500/10 p-4 backdrop-blur-sm"
                    style="--delay: 0.1s"
                >
                    <div
                        class="flex h-8 w-8 items-center justify-center rounded-lg bg-red-500/20"
                    >
                        <Info :size="16" class="text-red-400" />
                    </div>
                    <span class="text-sm text-red-300">{{ error }}</span>
                </div>

                <!-- Connection Card (when connected) -->
                <div
                    v-if="props.spotify?.connected"
                    class="card-themed animate-fade-in mb-6 rounded-2xl p-5 backdrop-blur-xl"
                    style="--delay: 0.15s"
                >
                    <div
                        class="border-themed flex items-center gap-3 border-b pb-4"
                    >
                        <div
                            class="flex h-12 w-12 items-center justify-center rounded-xl bg-gradient-to-br from-[#1DB954] to-[#169c46]"
                        >
                            <Music :size="22" class="text-themed-primary" />
                        </div>
                        <div>
                            <h3 class="text-themed-primary font-semibold">
                                Account Linked
                            </h3>
                            <p class="text-themed-tertiary text-sm">
                                {{
                                    props.spotify.updated_at
                                        ? `Active since ${new Date(props.spotify.updated_at).toLocaleDateString()}`
                                        : 'Connected'
                                }}
                            </p>
                        </div>
                        <div
                            class="ml-auto flex items-center gap-1.5 rounded-full border border-[#1DB954]/30 bg-[#1DB954]/15 px-3 py-1.5 text-xs font-semibold text-[#1DB954]"
                        >
                            <Shield :size="12" />
                            <span>Secure</span>
                        </div>
                    </div>
                    <div class="space-y-4 pt-4">
                        <div class="flex items-center justify-between">
                            <span class="text-themed-tertiary text-sm"
                                >Token Type</span
                            >
                            <span
                                class="text-themed-primary font-mono text-sm font-medium"
                                >{{ props.spotify.token_type }}</span
                            >
                        </div>
                        <div class="space-y-2">
                            <span class="text-themed-tertiary text-sm"
                                >Granted Permissions</span
                            >
                            <div class="flex flex-wrap gap-2">
                                <span
                                    v-for="(
                                        s, idx
                                    ) in props.spotify.scope?.split(' ')"
                                    :key="idx"
                                    class="rounded-md border border-[#1DB954]/25 bg-[#1DB954]/15 px-2.5 py-1 text-xs font-medium text-[#1DB954]"
                                >
                                    {{ formatScope(s) }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Main Form Card -->
                <div
                    class="card-themed animate-fade-in mb-6 rounded-2xl p-6 backdrop-blur-xl"
                    style="--delay: 0.2s"
                >
                    <div class="mb-6 flex items-start justify-between gap-4">
                        <div>
                            <h2 class="text-themed-primary text-xl font-bold">
                                Select Permissions
                            </h2>
                            <p class="text-themed-tertiary mt-1 text-sm">
                                Choose which Spotify API scopes to authorize
                            </p>
                        </div>
                        <button
                            @click="toggleAll"
                            :class="[
                                'rounded-lg border px-4 py-2 text-sm font-medium transition-all',
                                someSelected || allSelected
                                    ? 'border-[#1DB954]/40 bg-[#1DB954]/15 text-[#1DB954]'
                                    : 'border-themed text-themed-secondary hover:bg-themed-hover hover:border-themed bg-transparent',
                            ]"
                        >
                            {{ allSelected ? 'Deselect All' : 'Select All' }}
                        </button>
                    </div>

                    <!-- Scopes Grid -->
                    <div
                        class="scrollbar-thin scrollbar-thumb-white/15 scrollbar-track-white/5 hover:scrollbar-thumb-white/25 mb-6 max-h-[400px] space-y-1 overflow-y-auto pr-2"
                    >
                        <label
                            v-for="scope in props.scopes"
                            :key="scope"
                            :class="[
                                'group flex cursor-pointer items-center gap-4 rounded-xl p-4 transition-all duration-200',
                                form.scopes.includes(scope)
                                    ? 'border border-[#1DB954]/30 bg-[#1DB954]/8'
                                    : 'bg-themed-input border-themed hover:bg-themed-hover hover:border-themed border hover:translate-x-1',
                            ]"
                        >
                            <input
                                type="checkbox"
                                :value="scope"
                                :checked="form.scopes.includes(scope)"
                                @change="toggleScope(scope)"
                                class="hidden"
                            />
                            <div class="flex-1">
                                <div class="text-themed-primary font-medium">
                                    {{ formatScope(scope) }}
                                </div>
                                <code
                                    class="text-themed-quaternary font-mono text-xs"
                                    >{{ scope }}</code
                                >
                            </div>
                            <div
                                :class="[
                                    'flex h-6 w-6 items-center justify-center rounded-md border-2 transition-all',
                                    form.scopes.includes(scope)
                                        ? 'border-[#1DB954] bg-[#1DB954]'
                                        : 'bg-themed-hover border-themed',
                                ]"
                            >
                                <span
                                    v-if="form.scopes.includes(scope)"
                                    class="text-themed-primary scale-in text-sm font-bold"
                                    >✓</span
                                >
                            </div>
                        </label>
                    </div>

                    <!-- Selected Count -->
                    <div
                        v-if="selectedCount > 0"
                        class="mb-6 flex items-center gap-3 rounded-xl border border-[#1DB954]/20 bg-[#1DB954]/8 p-4"
                    >
                        <span
                            class="h-2 w-2 rounded-full bg-[#1DB954] shadow-[0_0_12px_rgba(29,185,84,0.5)]"
                        />
                        <span class="text-sm font-medium text-[#1DB954]">
                            {{ selectedCount }} permission{{
                                selectedCount !== 1 ? 's' : ''
                            }}
                            selected
                        </span>
                    </div>

                    <!-- Submit Button -->
                    <button
                        @click="handleSubmit"
                        :disabled="form.processing || form.scopes.length === 0"
                        :class="[
                            'text-themed-primary flex w-full items-center justify-center gap-3 rounded-xl px-6 py-4 font-semibold transition-all duration-300',
                            form.processing || form.scopes.length === 0
                                ? 'cursor-not-allowed opacity-50'
                                : 'bg-gradient-to-br from-[#1DB954] to-[#169c46] hover:-translate-y-0.5 hover:shadow-xl hover:shadow-[#1DB954]/30 active:translate-y-0',
                        ]"
                    >
                        <span
                            v-if="form.processing"
                            class="border-themed-quaternary h-5 w-5 animate-spin rounded-full border-2 border-t-white"
                        />
                        <Music v-else :size="18" />
                        <span>{{
                            form.processing
                                ? 'Connecting...'
                                : 'Connect to Spotify'
                        }}</span>
                        <ExternalLink
                            v-if="!form.processing"
                            :size="16"
                            class="text-themed-secondary ml-auto"
                        />
                    </button>
                </div>

                <!-- Info Grid -->
                <div
                    class="animate-fade-in grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
                    style="--delay: 0.25s"
                >
                    <div
                        class="bg-themed-input border-themed hover:bg-themed-hover hover:border-themed -translate-y-0 rounded-2xl border p-5 transition-all duration-300 hover:-translate-y-0.5"
                    >
                        <div
                            class="mb-4 flex h-11 w-11 items-center justify-center rounded-xl bg-blue-500/15 text-blue-400"
                        >
                            <Lock :size="20" />
                        </div>
                        <h3 class="text-themed-primary mb-1 font-semibold">
                            OAuth 2.0 Flow
                        </h3>
                        <p class="text-themed-tertiary text-sm leading-relaxed">
                            Secure authorization redirect. Your credentials
                            never touch our servers.
                        </p>
                    </div>
                    <div
                        class="bg-themed-input border-themed hover:bg-themed-hover hover:border-themed -translate-y-0 rounded-2xl border p-5 transition-all duration-300 hover:-translate-y-0.5"
                    >
                        <div
                            class="mb-4 flex h-11 w-11 items-center justify-center rounded-xl bg-[#1DB954]/15 text-[#1DB954]"
                        >
                            <Shield :size="20" />
                        </div>
                        <h3 class="text-themed-primary mb-1 font-semibold">
                            Auto Refresh
                        </h3>
                        <p class="text-themed-tertiary text-sm leading-relaxed">
                            Tokens refresh automatically. Stay connected without
                            re-authenticating.
                        </p>
                    </div>
                    <div
                        class="bg-themed-input border-themed hover:bg-themed-hover hover:border-themed -translate-y-0 rounded-2xl border p-5 transition-all duration-300 hover:-translate-y-0.5 sm:col-span-2 lg:col-span-1"
                    >
                        <div
                            class="mb-4 flex h-11 w-11 items-center justify-center rounded-xl bg-green-500/15 text-green-400"
                        >
                            <Info :size="20" />
                        </div>
                        <h3 class="text-themed-primary mb-1 font-semibold">
                            Admin Access
                        </h3>
                        <p class="text-themed-tertiary text-sm leading-relaxed">
                            This page is admin-only. All actions are logged and
                            monitored.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
