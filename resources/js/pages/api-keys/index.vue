<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { Key, Plus, Trash2, Copy, Check, X } from 'lucide-vue-next';
import { ref, computed } from 'vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';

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

    <AppLayout :breadcrumbs="breadcrumbs">                <!-- Header -->
                <header class="animate-fade-in mb-6 flex items-center justify-between flex-wrap gap-4 py-6">
                    <div class="flex items-center gap-4">
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-primary">
                            <Key :size="22" class="text-primary-foreground" />
                        </div>
                        <div>
                            <h1 class="text-foreground text-2xl font-black tracking-tight sm:text-3xl">API Keys</h1>
                            <p class="text-muted-foreground">Manage API keys for external applications</p>
                        </div>
                    </div>
                </header>

                <!-- New Key Banner -->
                <div v-if="newKey && showNewKey" class="animate-fade-in mb-6 rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-5">
                    <div class="flex items-start justify-between gap-4">
                        <div class="flex-1">
                            <div class="flex items-center gap-2 mb-2">
                                <Check :size="18" class="text-emerald-500" />
                                <span class="text-emerald-500 text-sm font-semibold">API Key Created — "{{ newKey.name }}"</span>
                            </div>
                            <p class="text-muted-foreground/70 mb-3 text-xs">Copy this key now. You won't be able to see it again.</p>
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
                            <X :size="16" class="text-muted-foreground" />
                        </button>
                    </div>
                </div>

                <!-- Create Form -->
                <form @submit.prevent="submit" class="bg-card border border-border rounded-lg animate-fade-in mb-8 p-6" style="--delay: 0.05s">
                    <h2 class="text-foreground mb-4 text-lg font-bold">Generate New Key</h2>
                    <div class="flex gap-3">
                        <input
                            v-model="form.name"
                            type="text"
                            placeholder="e.g. My Portfolio Site"
                            class="bg-popover border-border text-foreground placeholder:text-muted-foreground/70 flex-1 rounded-xl border px-4 py-2.5 text-sm transition-all focus:border-primary/30 focus:ring-2 focus:ring-primary/10 focus:outline-none"
                            required
                        />
                        <Button
                            type="submit"
                            :disabled="form.processing"
                            class="text-white border-0 bg-primary"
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
                        class="bg-card border border-border rounded-lg group flex items-center justify-between flex-wrap gap-4 p-5 transition-all duration-300 hover:bg-muted"
                        :class="{ 'opacity-50': key.revoked_at }"
                    >
                        <div class="flex items-center gap-4">
                            <div class="flex h-12 w-12 items-center justify-center rounded-xl"
                                :class="key.revoked_at ? 'bg-red-500/10' : 'bg-primary/10'"
                            >
                                <Key :size="22" :class="key.revoked_at ? 'text-red-500' : 'text-primary'" />
                            </div>
                            <div>
                                <p class="text-foreground font-semibold">{{ key.name }}</p>
                                <div class="flex items-center gap-3 mt-1">
                                    <code class="text-muted-foreground/70 font-mono text-xs">{{ key.key_prefix }}</code>
                                    <span class="text-muted-foreground/70 text-xs">Created {{ key.created_at }}</span>
                                    <span v-if="key.last_used_at" class="text-muted-foreground/70 text-xs">Last used {{ key.last_used_at }}</span>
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
                    <div v-if="apiKeys.length === 0" class="bg-card border border-border rounded-lg animate-fade-in flex flex-col items-center justify-center p-12" style="--delay: 0.1s">
                        <div class="bg-popover border-border mb-4 flex h-16 w-16 items-center justify-center rounded-xl border">
                            <Key :size="32" class="text-muted-foreground/70" />
                        </div>
                        <h3 class="text-foreground mb-2 text-xl font-bold">No API keys yet</h3>
                        <p class="text-muted-foreground/70">Generate one above to get started</p>
                    </div>
                </div>

                <!-- Usage Info -->
                <div class="bg-card border border-border rounded-lg animate-fade-in mt-8 p-6" style="--delay: 0.15s">
                    <h3 class="text-foreground mb-3 text-sm font-bold">Usage</h3>
                    <div class="bg-black/20 rounded-xl p-4">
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
           </AppLayout>
</template>
