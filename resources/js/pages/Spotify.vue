<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import { ref, onMounted } from 'vue'
import axios from 'axios'

const scopes = ref<string[]>([])
const selectedScopes = ref<string[]>([])
const loading = ref(false)
const error = ref('')

const fetchScopes = async () => {
    try {
        const response = await axios.get('/api/spotify/scopes')
        scopes.value = response.data.data
    } catch (err) {
        console.error('Failed to fetch scopes:', err)
    }
}

const toggleScope = (scope: string) => {
    const index = selectedScopes.value.indexOf(scope)
    if (index > -1) {
        selectedScopes.value.splice(index, 1)
    } else {
        selectedScopes.value.push(scope)
    }
}

const handleSubmit = async (e: Event) => {
    e.preventDefault()
    loading.value = true
    error.value = ''

    try {
        const response = await axios.post('/api/spotify/generate', {
            scopes: selectedScopes.value,
        })

        if (response.data.success && response.data.data.authorize_url) {
            window.location.href = response.data.data.authorize_url
        }
    } catch (err: any) {
        error.value = err.response?.data?.error?.message || 'Failed to generate authorization URL'
    } finally {
        loading.value = false
    }
}

onMounted(() => {
    fetchScopes()
})
</script>

<template>
    <Head title="Spotify OAuth - Soul" />
    <div class="min-h-screen bg-gradient-to-br from-indigo-900 via-purple-900 to-pink-800">
        <div class="flex items-center justify-center px-4 sm:px-6 lg:px-8 py-12">
            <div class="w-full max-w-md">
                <!-- Header -->
                <div class="text-center mb-8">
                    <svg class="w-20 h-20 mx-auto mb-4 text-green-500" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 0C5.4 0 0 5.4 0 12s5.4 12 12 12 12-5.4 12-12S18.6 0 12 0zm5.521 17.34c-.24.359-.66.48-1.107.48-.543-.108-1.019-.48-1.019-.984 0-.428.252-.924.648-1.074.427-.146.948.198 1.376.384.326.232.64.46 1.055.46 1.656 0 .566-.253 1.056-.658 1.302-.532 1.293-.575 2.518-.575 2.518 0 .728.278 1.347.76 1.827.474.47.76 1.01 1.555 1.01 3.163 0 1.458-.57 2.858-1.595 2.858-.234 0-.536-.085-.788-.186-.715-.481-.913-.705-1.514-.705-.962 0-1.761.697-3.179 1.543-3.179.849 0 1.555-.639 2.83-1.543 2.83-.432 0-.791-.232-1.142-.582-1.498-.349-.356-.794-.848-1.168-1.498-.366-.636-.545-1.376-.545-2.168 0-1.204.366-2.33.984-3.182.618-.85.374-1.784 1.043-2.76 1.043-1.248 0-2.263-.546-4.218-1.642-4.218-.901 0-1.647.602-3.07 1.556-4.009.953-.938 1.642-2.003 1.556-4.009.953z"/>
                    </svg>
                    <h1 class="text-3xl font-bold text-white">Spotify OAuth</h1>
                    <p class="text-indigo-200 mt-2">Connect your Spotify account to enable API features</p>
                </div>

                <!-- Error Message -->
                <div v-if="error" class="mb-6 p-4 bg-red-500/20 backdrop-blur border border-red-400/30 rounded-lg">
                    <p class="text-sm text-red-200">{{ error }}</p>
                </div>

                <!-- Scopes Card -->
                <div class="bg-white/95 backdrop-blur rounded-2xl shadow-2xl overflow-hidden">
                    <form @submit.prevent="handleSubmit" class="p-8 space-y-6">
                        <!-- Scopes Selection -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-3">
                                Select Permissions (Scopes)
                            </label>
                            <div class="space-y-2 max-h-64 overflow-y-auto">
                                <label v-for="scope in scopes" :key="scope"
                                    class="flex items-center p-3 bg-gray-50 rounded-lg hover:bg-gray-100 cursor-pointer transition"
                                    :class="{ 'bg-green-50 border-green-500 border': selectedScopes.includes(scope) }"
                                >
                                    <input
                                        type="checkbox"
                                        :value="scope"
                                        :checked="selectedScopes.includes(scope)"
                                        @change="toggleScope(scope)"
                                        class="w-4 h-4 text-green-600 rounded focus:ring-green-500"
                                    />
                                    <span class="ml-3 text-sm text-gray-700 font-mono">{{ scope }}</span>
                                </label>
                            </div>
                        </div>

                        <!-- Selected Scopes Summary -->
                        <div v-if="selectedScopes.length > 0" class="p-4 bg-indigo-50 rounded-lg">
                            <p class="text-sm text-indigo-700">
                                <span class="font-semibold">{{ selectedScopes.length }}</span> permission(s) selected
                            </p>
                        </div>

                        <!-- Submit Button -->
                        <button
                            type="submit"
                            :disabled="loading || selectedScopes.length === 0"
                            class="w-full py-3 px-4 bg-green-500 hover:bg-green-600 disabled:bg-gray-400 disabled:cursor-not-allowed text-white font-semibold rounded-lg transition duration-200 flex items-center justify-center gap-2 shadow-lg shadow-green-500/30"
                        >
                            <svg v-if="loading" class="animate-spin h-5 w-5" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V8a8 8 0 00-8 8h8a8 8 0 008 8v8a8 8 0 00-8-8H4z"></path>
                            </svg>
                            {{ loading ? 'Redirecting to Spotify...' : 'Connect to Spotify' }}
                        </button>
                    </form>
                </div>

                <!-- Info Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-6">
                    <div class="p-4 bg-white/10 backdrop-blur rounded-lg">
                        <h3 class="text-sm font-semibold text-white mb-2 flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v3m0 0-6-3m0-6 0-6 0-6 0 12 3 3 0 12 0 0 12-3 3 0 012-3z"/>
                            </svg>
                            OAuth Flow
                        </h3>
                        <p class="text-xs text-indigo-200">
                            You'll be redirected to Spotify to authorize this application. After authorization, the token will be stored automatically.
                        </p>
                    </div>
                    <div class="p-4 bg-white/10 backdrop-blur rounded-lg">
                        <h3 class="text-sm font-semibold text-white mb-2 flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m0 0 6 6 012M4 10a4 4 0 008 8v8a4 4 0 008-8H4z"/>
                            </svg>
                            Token Storage
                        </h3>
                        <p class="text-xs text-indigo-200">
                            Tokens are stored securely in the database and automatically refreshed when expired.
                        </p>
                    </div>
                </div>

                <!-- Security Notice -->
                <div class="mt-6 p-4 bg-yellow-500/20 backdrop-blur border border-yellow-500/30 rounded-lg">
                    <div class="flex items-start gap-3">
                        <svg class="w-5 h-5 text-yellow-300 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M8.257 3.099c.765 0 1.36.756 1.775 3.815a1.099 1.099 0 001-1.463-.1.828-3.16-3.16-5.496 0-5.496-1.099 0 003.225.43 1.43 1.758a1.099 1.099 0 011.654 4.009 3.166-3.166 5.496 0 5.496 0 003.225.43 1.43 1.758c.578 0 1.028.638-1.48 1.033-1.647-.028 2.527-.484 3.168-.484 4.049 0 5.496 0 5.496-2.983-3.698 5.099-5.099 5.099a.84.84 0 0001.168.884 0l.496.496a.84.84 0 0001.168.884l-.496.496a.84.84 0 0001.168-.884l.496.496a.84.84 0 0001.168-.884 0c0-1.228-.843-1.647-2.411-1.463-3.424-3.424-4.926a.84.84 0 0001.168-.884l-.496-.496a.84.84 0 0001.168-.884l.496-.496a.84.84 0 0001.168.884 0c.613 1.266 1.344 2.725 1.647 4.551 2.647 5.326a.84.84 0 0001.168-.884l.496.496a.84.84 0 0001.168-.884l.496.496a.84.84 0 0001.168.884 0c.615 3.698 4.365 4.365 5.496a.84.84 0 0001.168-.884l.496.496a.84.84 0 0001.168-.884l.496.496a.84.84 0 0001.168.884 0c-.843.971-1.266-2.647-3.424-2.647-4.365-4.551 2.647-5.326a.84.84 0 0001.168-.884l.496-.496a.84.84 0 0001.168-.884l-.496.496a.84.84 0 0001.168.884 0c0 1.228-.843.984-1.647-2.411-1.463-3.424-3.424-4.926a.84.84 0 0001.168-.884l.496-.496a.84.84 0 0001.168-.884l.496-.496a.84.84 0 0001.168.884 0z"/>
                        </svg>
                        <div class="text-xs text-yellow-200">
                            <p class="font-semibold text-yellow-100 mb-1">Admin-Only Page</p>
                            <p>This page is restricted to admin users only. All actions are logged and monitored.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
