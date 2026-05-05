<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { Key, Plus, Trash2, Copy, Check, X } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { ref, computed } from 'vue';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'API Keys', href: '/api-keys' },
];

const { apiKeys, flash } = defineProps<{
    apiKeys: Array<{
        id: string;
        name: string;
        key_prefix: string;
        last_used_at: string | null;
        revoked_at: string | null;
        created_at: string;
    }>;
    flash?: {
        newKey?: {
            id: string;
            name: string;
            key: string;
        };
        success?: string;
    };
}>();

const page = usePage();
const newKey = computed(() => page.props.flash?.newKey as { id: string; name: string; key: string } | undefined);
const showNewKey = ref(!!newKey.value);
const copied = ref(false);

const form = useForm({
    name: '',
});

const submit = () => {
    form.post('/api-keys', {
        onSuccess: () => {
            form.reset();
            showNewKey.value = true;
        },
    });
};

const copyKey = async (key: string) => {
    await navigator.clipboard.writeText(key);
    copied.value = true;
    setTimeout(() => {
        copied.value = false;
    }, 2000);
};

const revoke = (id: string) => {
    if (confirm('Are you sure you want to revoke this API key? This action cannot be undone.')) {
        useForm({}).delete(`/api-keys/${id}`, {
            preserveScroll: true,
        });
    }
};

const dismissNewKey = () => {
    showNewKey.value = false;
};
</script>

<template>
    <Head title="API Keys" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="theme-bg-gradient bg-noise-overlay relative min-h-screen">
            <div class="pointer-events-none fixed inset-0 overflow-hidden">
                <div class="gradient-blob blob-1 blob-primary blob-primary-light blob-primary-dark light-blob" />
                <div class="gradient-blob blob-2 blob-primary blob-primary-light blob-primary-dark light-blob" />
                <div class="gradient-blob blob-3 blob-primary blob-primary-light blob-primary-dark light-blob" />
            </div>

            <div class="relative z-10 mx-auto max-w-4xl p-6 sm:p-8">
                <!-- Header -->
                <header class="animate-fade-in mb-6 flex items-center justify-between py-8">
                    <div class="flex items-center gap-4">
                        <div class="relative">
                            <div class="absolute inset-0 animate-pulse rounded-2xl bg-gradient-to-br from-purple-500 to-purple-600 opacity-50" />
                            <div class="relative flex h-16 w-16 items-center justify-center rounded-2xl bg-gradient-to-br from-purple-500 to-purple-600 shadow-lg shadow-purple-500/30">
                                <Key :size="28" class="text-white" />
                            </div>
                        </div>
                        <div>
                            <h1 class="text-themed-primary text-3xl font-black tracking-tight sm:text-4xl">API Keys</h1>
                            <p class="text-themed-secondary">Manage API keys for external applications</p>
                        </div>
                    </div>
                </header>

                <!-- New Key Banner -->
                <div v-if="newKey && showNewKey" class="animate-fade-in mb-6 rounded-2xl border border-emerald-500/30 bg-emerald-500/10 p-5 backdrop-blur-xl">
                    <div class="flex items-start justify-between gap-4">
                        <div class="flex-1">
                            <div class="flex items-center gap-2 mb-2">
                                <Check :size="18" class="text-emerald-500" />
                                <span class="text-emerald-500 text-sm font-semibold">API Key Created — "{{ newKey.name }}"</span>
                            </div>
                            <p class="text-themed-tertiary mb-3 text-xs">Copy this key now. You won't be able to see it again.</p>
                            <div class="flex items-center gap-2">
                                <code class="flex-1 rounded-lg bg-black/30 px-4 py-2.5 font-mono text-sm text-emerald-400 break-all select-all">
                                    {{ newKey.key }}
                                </code>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    @click="copyKey(newKey.key)"
                                    class="shrink-0"
                                >
                                    <component :is="copied ? Check : Copy" :size="14" class="mr-1" />
                                    {{ copied ? 'Copied!' : 'Copy' }}
                                </Button>
                            </div>
                        </div>
                        <button @click="dismissNewKey" class="shrink-0 rounded-lg p-1 transition-colors hover:bg-white/10">
                            <X :size="16" class="text-themed-secondary" />
                        </button>
                    </div>
                </div>

                <!-- Create Form -->
                <form @submit.prevent="submit" class="card-themed animate-fade-in mb-8 rounded-2xl p-6 backdrop-blur-xl" style="--delay: 0.05s">
                    <h2 class="text-themed-primary mb-4 text-lg font-bold">Generate New Key</h2>
                    <div class="flex gap-3">
                        <input
                            v-model="form.name"
                            type="text"
                            placeholder="e.g. My Portfolio Site"
                            class="bg-themed-input border-themed text-themed-primary placeholder:text-themed-quaternary flex-1 rounded-xl border px-4 py-2.5 text-sm transition-all focus:border-purple-500/50 focus:ring-2 focus:ring-purple-500/20 focus:outline-none"
                            required
                        />
                        <Button
                            type="submit"
                            :disabled="form.processing"
                            class="text-white border-0 bg-gradient-to-br from-purple-500 to-purple-600 hover:shadow-xl hover:shadow-purple-500/30"
                        >
                            <Plus class="mr-2 size-4" />
                            Generate
                        </Button>
                    </div>
                </form>

                <!-- API Keys List -->
                <div class="space-y-3">
                    <div
                        v-for="key in apiKeys"
                        :key="key.id"
                        class="card-themed group flex items-center justify-between rounded-2xl p-5 backdrop-blur-xl transition-all duration-300 hover:-translate-y-0.5 hover:bg-themed-hover"
                        :class="{ 'opacity-50': key.revoked_at }"
                    >
                        <div class="flex items-center gap-4">
                            <div class="flex h-12 w-12 items-center justify-center rounded-xl"
                                :class="key.revoked_at ? 'bg-red-500/10' : 'bg-purple-500/10'"
                            >
                                <Key :size="22" :class="key.revoked_at ? 'text-red-500' : 'text-purple-500'" />
                            </div>
                            <div>
                                <p class="text-themed-primary font-semibold">{{ key.name }}</p>
                                <div class="flex items-center gap-3 mt-1">
                                    <code class="text-themed-tertiary font-mono text-xs">{{ key.key_prefix }}</code>
                                    <span class="text-themed-quaternary text-xs">Created {{ key.created_at }}</span>
                                    <span v-if="key.last_used_at" class="text-themed-quaternary text-xs">Last used {{ key.last_used_at }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <span v-if="key.revoked_at" class="rounded-full bg-red-500/10 px-3 py-1 text-xs font-medium text-red-500">Revoked</span>
                            <button
                                v-else
                                @click="revoke(key.id)"
                                class="opacity-0 group-hover:opacity-100 flex items-center gap-1 rounded-lg px-3 py-2 text-sm text-red-500 transition-all hover:bg-red-500/10"
                            >
                                <Trash2 :size="14" />
                                Revoke
                            </button>
                        </div>
                    </div>

                    <!-- Empty State -->
                    <div v-if="apiKeys.length === 0" class="card-themed animate-fade-in flex flex-col items-center justify-center rounded-2xl p-12 backdrop-blur-xl" style="--delay: 0.1s">
                        <div class="bg-themed-input border-themed mb-4 flex h-16 w-16 items-center justify-center rounded-2xl border">
                            <Key :size="32" class="text-themed-quaternary" />
                        </div>
                        <h3 class="text-themed-primary mb-2 text-xl font-bold">No API keys yet</h3>
                        <p class="text-themed-tertiary">Generate one above to get started</p>
                    </div>
                </div>

                <!-- Usage Info -->
                <div class="card-themed animate-fade-in mt-8 rounded-2xl p-6 backdrop-blur-xl" style="--delay: 0.15s">
                    <h3 class="text-themed-primary mb-3 text-sm font-bold">Usage</h3>
                    <div class="bg-black/20 rounded-xl p-4">
                        <code class="text-themed-tertiary text-xs leading-relaxed">
                            curl -H "Authorization: Bearer sk_live_your_key_here" \<br>
                            &nbsp;&nbsp;https://your-domain.com/api/finance/summary
                        </code>
                    </div>
                    <div class="mt-3 space-y-1">
                        <p class="text-themed-tertiary text-xs"><strong class="text-themed-secondary">GET</strong> /api/finance/summary</p>
                        <p class="text-themed-tertiary text-xs"><strong class="text-themed-secondary">GET</strong> /api/finance/transactions</p>
                        <p class="text-themed-tertiary text-xs"><strong class="text-themed-secondary">GET</strong> /api/notes</p>
                        <p class="text-themed-tertiary text-xs"><strong class="text-themed-secondary">GET</strong> /api/tags</p>
                        <p class="text-themed-tertiary text-xs"><strong class="text-themed-secondary">GET</strong> /api/me</p>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
