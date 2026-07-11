<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import {
    LayoutGrid,
    BookOpen,
    Wallet,
    Folder,
    Key,
    Database,
    Music,
    Sparkles,
    Upload,
    User,
    Plus,
    Search,
    CornerDownLeft,
    Loader2,
    FileText,
} from 'lucide-vue-next';
import { FocusScope } from 'reka-ui';
import { computed, nextTick, ref, watch, onUnmounted } from 'vue';
import { useCommandPalette } from '@/composables/useCommandPalette';
import { dashboard, spotify } from '@/routes';
import apiNotesIndex from '@/routes/api/notes';
import apiKeysRoute from '@/routes/api-keys';
import backupsRoute from '@/routes/backups';
import financeRoute from '@/routes/finance';
import notesRoute from '@/routes/notes';
import profileRoute from '@/routes/profile';
import summarizerRoute from '@/routes/summarizer';
import tagsRoute from '@/routes/tags';
import tempUploadRoute from '@/routes/temp-upload';

const { isOpen, close } = useCommandPalette();

type Icon = typeof LayoutGrid;

interface CmdItem {
    id: string;
    label: string;
    group: string;
    icon: Icon;
    href: string;
}

const staticItems: CmdItem[] = [
    // Navigate
    { id: 'nav-dashboard', label: 'Dashboard', group: 'Navigate', icon: LayoutGrid, href: dashboard().url },
    { id: 'nav-notes', label: 'Notes', group: 'Navigate', icon: BookOpen, href: notesRoute.index().url },
    { id: 'nav-finance', label: 'Finance', group: 'Navigate', icon: Wallet, href: financeRoute.index().url },
    { id: 'nav-tags', label: 'Tags', group: 'Navigate', icon: Folder, href: tagsRoute.index().url },
    { id: 'nav-api-keys', label: 'API Keys', group: 'Navigate', icon: Key, href: apiKeysRoute.index().url },
    { id: 'nav-backups', label: 'Backups', group: 'Navigate', icon: Database, href: backupsRoute.index().url },
    { id: 'nav-spotify', label: 'Spotify', group: 'Navigate', icon: Music, href: spotify().url },
    { id: 'nav-summarizer', label: 'Summarize Link', group: 'Navigate', icon: Sparkles, href: summarizerRoute.index().url },
    { id: 'nav-temp-upload', label: 'Temp Upload', group: 'Navigate', icon: Upload, href: tempUploadRoute.index().url },
    { id: 'nav-settings', label: 'Settings', group: 'Navigate', icon: User, href: profileRoute.edit().url },
    // Create
    { id: 'qa-new-note', label: 'New Note', group: 'Create', icon: Plus, href: notesRoute.create().url },
    { id: 'qa-new-transaction', label: 'New Transaction', group: 'Create', icon: Plus, href: financeRoute.create().url },
    { id: 'qa-new-tag', label: 'New Tag', group: 'Create', icon: Plus, href: tagsRoute.create().url },
];

const query = ref('');
const selectedIndex = ref(0);
const inputRef = ref<HTMLInputElement | null>(null);
const listRef = ref<HTMLElement | null>(null);

// --- Note search (debounced, abortable) ---
interface NoteResult {
    id: string;
    name: string;
}
const noteResults = ref<NoteResult[]>([]);
const searching = ref(false);
let searchTimer: ReturnType<typeof setTimeout> | null = null;
let abortCtrl: AbortController | null = null;

const performNoteSearch = async (q: string) => {
    abortCtrl?.abort();
    abortCtrl = new AbortController();
    searching.value = true;
    try {
        const url = apiNotesIndex.url({ query: { search: q, limit: 5 } });
        const res = await fetch(url, {
            signal: abortCtrl.signal,
            headers: { Accept: 'application/json' },
        });
        if (!res.ok) {
            noteResults.value = [];
            return;
        }
        const json = await res.json();
        noteResults.value = (json?.data?.notes ?? []) as NoteResult[];
    } catch {
        noteResults.value = [];
    } finally {
        searching.value = false;
    }
};

const noteItems = computed<CmdItem[]>(() => {
    if (query.value.trim().length < 2) return [];
    return noteResults.value.map((n) => ({
        id: `note-${n.id}`,
        label: n.name,
        group: 'Notes',
        icon: FileText,
        href: notesRoute.show(n.id).url,
    }));
});

const filteredStatic = computed(() => {
    const q = query.value.trim().toLowerCase();
    if (!q) return staticItems;
    return staticItems.filter(
        (i) => i.label.toLowerCase().includes(q) || i.group.toLowerCase().includes(q),
    );
});

// Flat ordered list: static matches first, then note hits
const allFiltered = computed<CmdItem[]>(() => [...filteredStatic.value, ...noteItems.value]);
const groups = computed(() => [...new Set(allFiltered.value.map((i) => i.group))]);
const itemsInGroup = (g: string) => allFiltered.value.filter((i) => i.group === g);
const flatIndexOf = (item: CmdItem) => allFiltered.value.findIndex((i) => i.id === item.id);

watch(query, (q) => {
    selectedIndex.value = 0;
    const trimmed = q.trim();
    if (trimmed.length >= 2) {
        if (searchTimer) clearTimeout(searchTimer);
        searchTimer = setTimeout(() => performNoteSearch(trimmed), 250);
    } else {
        if (searchTimer) clearTimeout(searchTimer);
        abortCtrl?.abort();
        noteResults.value = [];
        searching.value = false;
    }
});

watch(allFiltered, () => {
    if (selectedIndex.value >= allFiltered.value.length) {
        selectedIndex.value = Math.max(0, allFiltered.value.length - 1);
    }
});

// Open/close: scroll-lock + reset
watch(isOpen, (open) => {
    if (open) {
        query.value = '';
        noteResults.value = [];
        selectedIndex.value = 0;
        document.body.style.overflow = 'hidden';
    } else {
        document.body.style.overflow = '';
    }
});

onUnmounted(() => {
    document.body.style.overflow = '';
    abortCtrl?.abort();
    if (searchTimer) clearTimeout(searchTimer);
});

const runItem = (item: CmdItem) => {
    close();
    router.visit(item.href);
};

const scrollActiveIntoView = () => {
    nextTick(() => {
        const el = listRef.value?.querySelector('[data-active="true"]') as HTMLElement | null;
        el?.scrollIntoView({ block: 'nearest' });
    });
};

const onKeydown = (e: KeyboardEvent) => {
    if (e.key === 'ArrowDown') {
        e.preventDefault();
        selectedIndex.value = Math.min(selectedIndex.value + 1, allFiltered.value.length - 1);
        scrollActiveIntoView();
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        selectedIndex.value = Math.max(selectedIndex.value - 1, 0);
        scrollActiveIntoView();
    } else if (e.key === 'Enter') {
        e.preventDefault();
        const item = allFiltered.value[selectedIndex.value];
        if (item) runItem(item);
    } else if (e.key === 'Tab') {
        // Keep focus in the search input while navigating results via arrows.
        e.preventDefault();
    }
};

const onMountAutoFocus = (e: Event) => {
    e.preventDefault();
    nextTick(() => inputRef.value?.focus());
};
</script>

<template>
    <Teleport to="body">
        <Transition name="palette">
            <div
                v-if="isOpen"
                class="fixed inset-0 z-[100] flex items-start justify-center p-4 pt-[10vh]"
                @click.self="close"
            >
                <!-- Backdrop -->
                <div class="bg-black/60 absolute inset-0 -z-10 backdrop-blur-sm"></div>

                <!-- Panel: flex column capped to viewport so it never overflows -->
                <div
                    class="bg-popover palette-panel border border-border shadow-[0_16px_48px_rgba(0,55,112,0.15)] relative flex w-full max-w-lg max-h-[80vh] flex-col overflow-hidden rounded-xl"
                    role="dialog"
                    aria-modal="true"
                    aria-label="Command palette"
                >
                    <FocusScope trapped @mount-auto-focus="onMountAutoFocus">
                        <!-- Search input -->
                        <div class="border-border flex h-12 shrink-0 items-center gap-2.5 border-b px-4">
                            <Loader2 v-if="searching" :size="16" class="text-primary shrink-0 animate-spin" />
                            <Search v-else :size="16" class="text-muted-foreground/70 shrink-0" />
                            <input
                                ref="inputRef"
                                v-model="query"
                                type="text"
                                placeholder="Search pages, actions, or notes..."
                                class="text-foreground placeholder:text-muted-foreground/60 w-full bg-transparent text-sm outline-none"
                                @keydown="onKeydown"
                            />
                            <kbd class="text-ink-subdued bg-surface-3 hidden rounded px-1.5 py-0.5 text-[10px] sm:inline">esc</kbd>
                        </div>

                        <!-- List (scrolls within capped panel) -->
                        <div ref="listRef" class="min-h-0 flex-1 overflow-y-auto p-1.5">
                            <template v-for="g in groups" :key="g">
                                <div class="text-ink-subdued px-2 pb-1 pt-2 text-[10px] font-semibold tracking-wider uppercase">
                                    {{ g }}
                                </div>
                                <button
                                    v-for="item in itemsInGroup(g)"
                                    :key="item.id"
                                    type="button"
                                    :data-active="flatIndexOf(item) === selectedIndex"
                                    :class="[
                                        'flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-left text-sm transition-colors',
                                        flatIndexOf(item) === selectedIndex
                                            ? 'bg-primary/15 text-primary'
                                            : 'text-foreground hover:bg-muted',
                                    ]"
                                    @click="runItem(item)"
                                    @mousemove="selectedIndex = flatIndexOf(item)"
                                >
                                    <component :is="item.icon" :size="15" class="shrink-0" />
                                    <span class="flex-1 truncate" :class="flatIndexOf(item) === selectedIndex ? 'font-medium' : ''">{{ item.label }}</span>
                                    <CornerDownLeft
                                        v-if="flatIndexOf(item) === selectedIndex"
                                        :size="13"
                                        class="text-primary/70 shrink-0"
                                    />
                                </button>
                            </template>

                            <div
                                v-if="allFiltered.length === 0 && !searching"
                                class="text-muted-foreground/70 px-3 py-10 text-center text-sm"
                            >
                                No results for "{{ query }}"
                            </div>
                            <div
                                v-else-if="allFiltered.length === 0 && searching"
                                class="text-muted-foreground/70 px-3 py-10 text-center text-sm"
                            >
                                Searching notes...
                            </div>
                        </div>

                        <!-- Footer hint -->
                        <div class="border-border text-ink-subdued flex shrink-0 items-center gap-4 border-t px-4 py-2 text-[10px]">
                            <span class="flex items-center gap-1"><kbd class="bg-surface-3 rounded px-1 py-0.5">↑</kbd><kbd class="bg-surface-3 rounded px-1 py-0.5">↓</kbd> navigate</span>
                            <span class="flex items-center gap-1"><kbd class="bg-surface-3 rounded px-1 py-0.5">↵</kbd> select</span>
                        </div>
                    </FocusScope>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
.palette-enter-active,
.palette-leave-active {
    transition: opacity 0.15s ease;
}
.palette-enter-active .palette-panel,
.palette-leave-active .palette-panel {
    transition: opacity 0.15s ease, transform 0.15s ease;
}
.palette-enter-from,
.palette-leave-to {
    opacity: 0;
}
.palette-enter-from .palette-panel,
.palette-leave-to .palette-panel {
    opacity: 0;
    transform: translateY(-8px) scale(0.98);
}
@media (prefers-reduced-motion: reduce) {
    .palette-enter-active,
    .palette-leave-active,
    .palette-enter-active .palette-panel,
    .palette-leave-active .palette-panel {
        transition: none;
    }
}
</style>
