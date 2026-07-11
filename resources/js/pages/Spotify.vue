<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Music, Shield, Lock, Info, ExternalLink } from 'lucide-vue-next';
import { ref, computed } from 'vue';
import { generate } from '@/actions/App/Http/Controllers/SpotifyController';
import FluidAppLayout from '@/layouts/FluidAppLayout.vue';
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

    <FluidAppLayout :breadcrumbs="breadcrumbs">
        <!-- Toolbar -->
        <div class="bg-card mb-4 flex items-center justify-between rounded-lg p-3 border border-border">
            <div>
                <h1 class="text-ink text-lg font-bold">Spotify Integration</h1>
                <p class="text-ink-muted text-xs">Connect your account to unlock the music API</p>
            </div>
            <div
                :class="[
                    'flex items-center gap-2 rounded-full px-3 py-1 text-xs font-medium transition-all',
                    props.spotify?.connected
                        ? 'border border-[#1DB954]/30 bg-[#1DB954]/15 text-[#1DB954]'
                        : 'bg-muted border-border text-muted-foreground/70 border',
                ]"
            >
                <span
                    :class="[
                        'h-2 w-2 rounded-full',
                        props.spotify?.connected
                            ? 'bg-[#1DB954]'
                            : 'bg-muted-foreground/50',
                    ]"
                />
                <span>{{ props.spotify?.connected ? 'Connected' : 'Not Connected' }}</span>
            </div>
        </div>

                <!-- Error Alert -->
                <div
                    v-if="error"
                    class="animate-fade-in mb-6 flex items-center gap-3 rounded-xl border border-red-500/20 bg-red-500/10 p-4-sm"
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
                    class="bg-card rounded-lg animate-fade-in mb-6 p-5 border border-border"
                    style="--delay: 0.15s"
                >
                    <div
                        class="border-border flex items-center gap-3 border-b pb-4"
                    >
                        <div
                            class="flex h-12 w-12 items-center justify-center rounded-xl bg-gradient-to-br from-[#1DB954] to-[#169c46]"
                        >
                            <Music :size="22" class="text-foreground" />
                        </div>
                        <div>
                            <h3 class="text-foreground font-semibold">
                                Account Linked
                            </h3>
                            <p class="text-muted-foreground/70 text-sm">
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
                        <div class="flex items-center justify-between flex-wrap gap-4">
                            <span class="text-muted-foreground/70 text-sm"
                                >Token Type</span
                            >
                            <span
                                class="text-foreground font-mono text-sm font-medium"
                                >{{ props.spotify.token_type }}</span
                            >
                        </div>
                        <div class="space-y-2">
                            <span class="text-muted-foreground/70 text-sm"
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
                    class="bg-card rounded-lg animate-fade-in mb-6 p-6 border border-border"
                    style="--delay: 0.2s"
                >
                    <div class="mb-6 flex items-start justify-between gap-4">
                        <div>
                            <h2 class="text-foreground text-xl font-bold">
                                Select Permissions
                            </h2>
                            <p class="text-muted-foreground/70 mt-1 text-sm">
                                Choose which Spotify API scopes to authorize
                            </p>
                        </div>
                        <button
                            @click="toggleAll"
                            :class="[
                                'rounded-lg border px-4 py-2 text-sm font-medium transition-all',
                                someSelected || allSelected
                                    ? 'border-[#1DB954]/40 bg-[#1DB954]/15 text-[#1DB954]'
                                    : 'border-border text-muted-foreground hover:bg-muted hover:border-border bg-transparent',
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
                                    : 'bg-popover border-border hover:bg-muted hover:border-border border hover:translate-x-1',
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
                                <div class="text-foreground font-medium">
                                    {{ formatScope(scope) }}
                                </div>
                                <code
                                    class="text-muted-foreground/70 font-mono text-xs"
                                    >{{ scope }}</code
                                >
                            </div>
                            <div
                                :class="[
                                    'flex h-6 w-6 items-center justify-center rounded-md border-2 transition-all',
                                    form.scopes.includes(scope)
                                        ? 'border-[#1DB954] bg-[#1DB954]'
                                        : 'bg-muted border-border',
                                ]"
                            >
                                <span
                                    v-if="form.scopes.includes(scope)"
                                    class="text-foreground scale-in text-sm font-bold"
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
                            'text-foreground flex w-full items-center justify-center gap-3 rounded-xl px-6 py-4 font-semibold transition-all duration-300',
                            form.processing || form.scopes.length === 0
                                ? 'cursor-not-allowed opacity-50'
                                : 'bg-gradient-to-br from-[#1DB954] to-[#169c46] active:translate-y-0',
                        ]"
                    >
                        <span
                            v-if="form.processing"
                            class="border-border h-5 w-5 animate-spin rounded-full border-2 border-t-white"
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
                            class="text-muted-foreground ml-auto"
                        />
                    </button>
                </div>

        <!-- Info Grid -->
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <div class="bg-card hover:border-primary/30 rounded-lg p-4 transition-all">
                <div class="bg-primary/10 text-primary mb-3 flex h-9 w-9 items-center justify-center rounded-lg">
                    <Lock :size="16" />
                </div>
                <h3 class="text-foreground mb-1 text-sm font-semibold">
                    OAuth 2.0 Flow
                </h3>
                <p class="text-muted-foreground/70 text-xs leading-relaxed">
                    Secure authorization redirect. Your credentials never touch our servers.
                </p>
            </div>
            <div class="bg-card hover:border-[#1DB954]/30 rounded-lg p-4 transition-all border border-border">
                <div class="mb-3 flex h-9 w-9 items-center justify-center rounded-lg bg-[#1DB954]/15 text-[#1DB954]">
                    <Shield :size="16" />
                </div>
                <h3 class="text-foreground mb-1 text-sm font-semibold">
                    Auto Refresh
                </h3>
                <p class="text-muted-foreground/70 text-xs leading-relaxed">
                    Tokens refresh automatically. Stay connected without re-authenticating.
                </p>
            </div>
            <div class="bg-card hover:border-primary/30 sm:col-span-2 rounded-lg p-4 transition-all lg:col-span-1">
                <div class="bg-success/10 text-success mb-3 flex h-9 w-9 items-center justify-center rounded-lg">
                    <Info :size="16" />
                </div>
                <h3 class="text-foreground mb-1 text-sm font-semibold">
                    Admin Access
                </h3>
                <p class="text-muted-foreground/70 text-xs leading-relaxed">
                    This page is admin-only. All actions are logged and monitored.
                </p>
            </div>
        </div>
    </FluidAppLayout>
</template>