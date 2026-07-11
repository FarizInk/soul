<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { Key, Plus, Trash2, Copy, Check, X } from 'lucide-vue-next';
import { ref, computed } from 'vue';
import { Button } from '@/components/ui/button';
import FluidAppLayout from '@/layouts/FluidAppLayout.vue';
import { type BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'API Keys', href: '/api-keys' },
];

const { apiKeys } = defineProps<{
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

const activeCount = computed(() => apiKeys.filter((k) => !k.revoked_at).length);
</script>

<template>
    <Head title="API Keys" />

    <FluidAppLayout :breadcrumbs="breadcrumbs">
        <!-- Toolbar -->
        <div class="bg-card mb-4 flex items-center justify-between rounded-lg p-3 border border-border">
            <div class="flex items-center gap-3">
                <h1 class="text-ink text-lg font-bold">API Keys</h1>
                <span class="text-ink-muted font-mono text-xs tabular-nums">
                    {{ activeCount }} active
                </span>
            </div>
        </div>

        <!-- New Key Banner -->
        <div v-if="newKey && showNewKey" class="border-success/30 bg-success/10 mb-6 rounded-lg border p-4">
            <div class="flex items-start justify-between gap-4">
                <div class="flex-1">
                    <div class="mb-2 flex items-center gap-2">
                        <Check :size="16" class="text-success" />
                        <span class="text-success text-sm font-semibold">API Key Created — "{{ newKey.name }}"</span>
                    </div>
                    <p class="text-muted-foreground/70 mb-3 text-xs">Copy this key now. You won't be able to see it again.</p>
                    <div class="flex items-center gap-2">
                        <code class="bg-black/30 text-success flex-1 rounded-md px-3 py-2 font-mono text-sm break-all select-all">
                            {{ newKey.key }}
                        </code>
                        <Button
                            variant="outline"
                            size="sm"
                            @click="copyKey(newKey.key)"
                            class="shrink-0"
                        >
                            <component :is="copied ? Check : Copy" :size="13" />
                            {{ copied ? 'Copied!' : 'Copy' }}
                        </Button>
                    </div>
                </div>
                <button @click="dismissNewKey" class="hover:bg-muted shrink-0 rounded-md p-1 transition-colors">
                    <X :size="15" class="text-muted-foreground" />
                </button>
            </div>
        </div>

        <!-- Create Form -->
        <form @submit.prevent="submit" class="bg-card mb-6 rounded-lg p-4 border border-border">
            <label class="text-foreground mb-2 block text-sm font-medium">Generate New Key</label>
            <div class="flex gap-2">
                <input
                    v-model="form.name"
                    type="text"
                    placeholder="e.g. My Portfolio Site"
                    class="bg-popover border-border text-foreground placeholder:text-muted-foreground/70 flex-1 rounded-lg border px-3 py-2 text-sm transition-all focus:border-primary/30 focus:ring-2 focus:ring-primary/10 focus:outline-none"
                    required
                />
                <Button
                    type="submit"
                    :disabled="form.processing"
                    class="bg-primary hover:bg-primary-hover text-on-primary border-0"
                >
                    <Plus :size="15" />
                    Generate
                </Button>
            </div>
        </form>

        <!-- API Keys List (dense rows) -->
        <div v-if="apiKeys.length > 0" class="divide-border divide-y rounded-lg border border-border">
            <div
                v-for="key in apiKeys"
                :key="key.id"
                class="tv-row group flex items-center justify-between gap-4 px-3 py-2.5"
                :class="{ 'opacity-50': key.revoked_at }"
            >
                <div class="flex min-w-0 items-center gap-3">
                    <div
                        class="flex size-8 shrink-0 items-center justify-center rounded-lg"
                        :class="key.revoked_at ? 'bg-destructive/10' : 'bg-primary/10'"
                    >
                        <Key :size="15" :class="key.revoked_at ? 'text-destructive' : 'text-primary'" />
                    </div>
                    <div class="min-w-0">
                        <p class="text-foreground truncate text-sm font-semibold">{{ key.name }}</p>
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-0.5 mt-0.5">
                            <code class="text-muted-foreground/70 font-mono text-xs">{{ key.key_prefix }}</code>
                            <span v-if="key.last_used_at" class="text-muted-foreground/70 text-[11px]">
                                Last used {{ key.last_used_at }}
                            </span>
                        </div>
                    </div>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <span v-if="key.revoked_at" class="bg-destructive/10 text-destructive rounded-full px-2.5 py-0.5 text-[10px] font-medium">
                        Revoked
                    </span>
                    <button
                        v-else
                        @click="revoke(key.id)"
                        class="tv-row-actions text-destructive hover:bg-destructive/10 flex items-center gap-1 rounded-md px-2.5 py-1.5 text-xs font-medium transition-colors"
                    >
                        <Trash2 :size="12" />
                        Revoke
                    </button>
                </div>
            </div>
        </div>

        <!-- Empty State -->
        <div v-else class="bg-card flex flex-col items-center justify-center rounded-lg p-12 border border-border">
            <div class="border-border bg-popover mb-4 flex h-12 w-12 items-center justify-center rounded-lg border">
                <Key :size="22" class="text-muted-foreground/70" />
            </div>
            <h3 class="text-foreground mb-1 text-base font-bold">No API keys yet</h3>
            <p class="text-muted-foreground/70 text-sm">Generate one above to get started</p>
        </div>

        <!-- Usage Info -->
        <div class="bg-card mt-6 rounded-lg p-4 border border-border">
            <h3 class="text-foreground mb-3 text-sm font-bold">Usage</h3>
            <div class="bg-black/20 rounded-md p-3">
                <code class="text-muted-foreground/70 text-xs leading-relaxed">
                    curl -H "Authorization: Bearer sk_live_your_key_here" \<br>
                    &nbsp;&nbsp;https://your-domain.com/api/finance/summary
                </code>
            </div>
            <div class="mt-3 space-y-1">
                <p class="text-muted-foreground/70 text-xs"><strong class="text-muted-foreground">GET</strong> /api/finance/summary</p>
                <p class="text-muted-foreground/70 text-xs"><strong class="text-muted-foreground">GET</strong> /api/finance/transactions</p>
                <p class="text-muted-foreground/70 text-xs"><strong class="text-muted-foreground">GET</strong> /api/notes</p>
                <p class="text-muted-foreground/70 text-xs"><strong class="text-muted-foreground">GET</strong> /api/tags</p>
                <p class="text-muted-foreground/70 text-xs"><strong class="text-muted-foreground">GET</strong> /api/me</p>
            </div>
        </div>
    </FluidAppLayout>
</template>
