<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Star, Globe, Lock, ExternalLink, Pin, Pencil, Trash2 } from 'lucide-vue-next';
import { resolveTagColor } from '@/lib/tagColor';
import notesRoute from '@/routes/notes';

const note = defineProps<{
    note: {
        id: string;
        name: string;
        link: string | null;
        description: string | null;
        is_public: boolean;
        is_favorite: boolean;
        is_pinned: boolean;
        created_at: string;
        updated_at: string;
        tags: Array<{ id: string; name: string; color: string }>;
    };
}>();

const emit = defineEmits<{
    (e: 'delete', note: { id: string; name: string }): void;
    (e: 'togglePin', note: { id: string; is_pinned: boolean }): void;
}>();

const formatDate = (date: string) =>
    new Date(date).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });

</script>

<template>
    <div class="group flex items-center justify-between gap-3">
        <!-- Main content -->
        <div class="min-w-0 flex-1">
            <!-- Title + meta row -->
            <div class="flex items-center gap-1.5">
                <Link
                    :href="notesRoute.show(note.note.id).url"
                    class="text-ink min-w-0 truncate text-sm font-medium hover:text-primary"
                >
                    {{ note.note.name }}
                </Link>

                <a
                    v-if="note.note.link"
                    :href="note.note.link"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="text-ink-subdued hover:text-primary shrink-0 rounded p-0.5 transition-colors"
                    aria-label="Open link"
                    title="Open link"
                >
                    <ExternalLink :size="12" />
                </a>
                <Globe v-else-if="note.note.is_public" :size="12" class="text-primary shrink-0" />
                <Lock v-else :size="12" class="text-ink-subdued shrink-0" />

                <Star
                    v-if="note.note.is_favorite"
                    :size="12"
                    class="fill-gold text-gold shrink-0"
                />

                <span class="text-ink-subdued ml-auto font-mono text-[10px] tabular-nums">
                    {{ formatDate(note.note.updated_at) }}
                </span>
            </div>

            <!-- Tags row (only if tags exist) -->
            <div v-if="note.note.tags.length > 0" class="mt-1 flex items-center gap-1.5">
                <span
                    v-for="tag in note.note.tags.slice(0, 3)"
                    :key="tag.id"
                    class="inline-flex items-center gap-1 rounded px-1.5 py-0.5 text-[10px] font-medium"
                    :style="{ backgroundColor: resolveTagColor(tag.color) + '18', color: resolveTagColor(tag.color) }"
                >
                    <span class="size-1.5 rounded-full" :style="{ backgroundColor: resolveTagColor(tag.color) }" />
                    {{ tag.name }}
                </span>
                <span v-if="note.note.tags.length > 3" class="text-ink-muted text-[10px]">
                    +{{ note.note.tags.length - 3 }}
                </span>
            </div>
        </div>

        <!-- Action rail: always visible, compact -->
        <div class="relative z-10 flex shrink-0 items-center gap-0">
            <Link
                :href="notesRoute.edit(note.note.id).url"
                class="text-ink-muted hover:text-ink hover:bg-surface-2 flex size-7 items-center justify-center rounded-md transition-colors"
                aria-label="Edit note"
            >
                <Pencil :size="14" />
            </Link>
            <button
                type="button"
                @click="emit('togglePin', note.note)"
                class="flex size-7 items-center justify-center rounded-md transition-colors"
                :class="note.note.is_pinned
                    ? 'text-primary hover:bg-primary/10'
                    : 'text-ink-muted hover:text-ink hover:bg-surface-2'"
                :aria-label="note.note.is_pinned ? 'Unpin note' : 'Pin note'"
            >
                <Pin :size="14" />
            </button>
            <button
                type="button"
                @click="emit('delete', note.note)"
                class="text-ink-muted hover:text-danger hover:bg-danger/10 flex size-7 items-center justify-center rounded-md transition-colors"
                aria-label="Delete note"
            >
                <Trash2 :size="14" />
            </button>
        </div>
    </div>
</template>
