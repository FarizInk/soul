<script setup lang="ts">
import { ref } from 'vue'
import { Head, useForm } from '@inertiajs/vue3'
import { Music, Shield, Lock, Info } from 'lucide-vue-next'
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
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
    {
        title: 'Spotify',
        href: '/spotify',
    },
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
</script>

<template>

    <Head title="Spotify - Soul" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-6">
            <!-- Header Section -->
            <div>
                <div class="flex items-center gap-3 mb-2">
                    <div class="flex size-10 items-center justify-center rounded-lg bg-primary/10">
                        <Music class="size-5 text-primary" />
                    </div>
                    <div>
                        <h1 class="text-2xl font-bold">Spotify Integration</h1>
                        <p class="text-muted-foreground">Connect your Spotify account to enable API features</p>
                    </div>
                </div>
            </div>

            <!-- Error Message -->
            <div v-if="error" class="rounded-xl border border-red-200 bg-red-50 p-4">
                <div class="flex items-start gap-3">
                    <div class="flex size-5 shrink-0 items-center justify-center rounded-full bg-red-100">
                        <Info class="size-3 text-red-600" />
                    </div>
                    <div class="text-sm text-red-600">
                        {{ error }}
                    </div>
                </div>
            </div>

            <!-- Spotify Connection Status -->
            <div v-if="props.spotify?.connected" class="rounded-xl border border-green-200 bg-green-50 p-4">
                <div class="flex items-start gap-3">
                    <div class="flex size-5 shrink-0 items-center justify-center rounded-full bg-green-100">
                        <Music class="size-3 text-green-600" />
                    </div>
                    <div class="flex-1 text-sm text-green-700">
                        <p class="font-semibold">Spotify Connected</p>
                        <div class="mt-2 space-y-1 text-green-600">
                            <p><span class="font-medium">Token Type:</span> {{ props.spotify.token_type }}</p>
                            <p><span class="font-medium">Scope:</span> {{ props.spotify.scope }}</p>
                            <p><span class="font-medium">Last Updated:</span> {{ props.spotify.updated_at ? new
                                Date(props.spotify.updated_at).toLocaleString() : 'N/A' }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Error Message -->
            <div class="flex items-start gap-3">
                <div class="flex size-5 shrink-0 items-center justify-center rounded-full bg-red-100">
                    <Info class="size-3 text-red-600" />
                </div>
                <div class="text-sm text-red-600">
                    {{ error }}
                </div>
            </div>
            <!-- Main Card -->
        <div class="rounded-xl border border-sidebar-border/70 bg-card p-6">
            <form @submit.prevent="handleSubmit" class="space-y-6">
                <!-- Scopes Section -->
                <div>
                    <label class="mb-3 text-sm font-medium">
                        Select Permissions (Scopes)
                    </label>
                    <div class="grid gap-2 max-h-64 overflow-y-auto p-2 rounded-lg border border-sidebar-border/50">
                        <label v-for="scope in props.scopes" :key="scope"
                            class="flex items-center gap-3 p-3 rounded-lg cursor-pointer transition-colors hover:bg-accent"
                            :class="{ 'bg-primary/10 border-primary': form.scopes.includes(scope) }">
                            <input type="checkbox" :value="scope" :checked="form.scopes.includes(scope)"
                                @change="toggleScope(scope)"
                                class="size-4 rounded border-primary text-primary focus:ring-2 focus:ring-primary focus:ring-offset-2" />
                            <code class="text-sm">{{ scope }}</code>
                        </label>
                    </div>
                </div>

                <!-- Selected Count -->
                <div v-if="form.scopes.length > 0" class="rounded-lg bg-primary/10 p-4">
                    <p class="text-sm font-medium">
                        <span class="text-primary">{{ form.scopes.length }}</span> permission(s) selected
                    </p>
                </div>

                <!-- Submit Button -->
                <button type="submit" :disabled="form.processing || form.scopes.length === 0"
                    class="w-full sm:w-auto inline-flex items-center justify-center rounded-lg bg-primary px-6 py-2.5 text-sm font-medium text-primary-foreground hover:bg-primary/90 disabled:pointer-events-none disabled:opacity-50 gap-2">
                    <Shield v-if="form.processing" class="size-4 animate-spin" />
                    {{ form.processing ? 'Connecting...' : 'Connect to Spotify' }}
                </button>
            </form>
        </div>

        <!-- Info Cards -->
        <div class="grid gap-4 md:grid-cols-2">
            <div class="rounded-xl border border-sidebar-border/70 bg-card p-6">
                <div class="flex items-center gap-3 mb-3">
                    <div class="flex size-8 items-center justify-center rounded-lg bg-blue-500/10">
                        <Lock class="size-4 text-blue-500" />
                    </div>
                    <h3 class="font-semibold">OAuth Flow</h3>
                </div>
                <p class="text-sm text-muted-foreground">
                    You'll be redirected to Spotify to authorize this application. After authorization, the token will
                    be stored automatically.
                </p>
            </div>

            <div class="rounded-xl border border-sidebar-border/70 bg-card p-6">
                <div class="flex items-center gap-3 mb-3">
                    <div class="flex size-8 items-center justify-center rounded-lg bg-green-500/10">
                        <Music class="size-4 text-green-500" />
                    </div>
                    <h3 class="font-semibold">Token Storage</h3>
                </div>
                <p class="text-sm text-muted-foreground">
                    Tokens are stored securely in the database and automatically refreshed when expired.
                </p>
            </div>
        </div>

        <!-- Admin Notice -->
        <div class="rounded-xl border border-yellow-200 bg-yellow-50 p-6">
            <div class="flex items-start gap-3">
                <div class="flex size-5 shrink-0 items-center justify-center rounded-full bg-yellow-100">
                    <Shield class="size-3 text-yellow-600" />
                </div>
                <div class="text-sm text-yellow-700">
                    <p class="font-semibold mb-1">Admin-Only Page</p>
                    <p class="text-yellow-600">This page is restricted to admin users only. All actions are logged and
                        monitored.</p>
                </div>
            </div>
        </div>
        </div>
    </AppLayout>
</template>
