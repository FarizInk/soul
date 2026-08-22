<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    Save,
    X,
    Globe,
    Lock,
    Star,
    Tag as TagIcon,
    Check,
} from 'lucide-vue-next';
import FormField from '@/components/FormField.vue';
import TiptapEditor from '@/components/TiptapEditor.vue';
import { Switch } from '@/components/ui/switch';
import FluidAppLayout from '@/layouts/FluidAppLayout.vue';
import { resolveTagColor } from '@/lib/tagColor';
import notesRoute from '@/routes/notes';
import { type BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Notes', href: notesRoute.index().url },
    { title: 'Create', href: notesRoute.create().url },
];

defineProps<{
    allTags?: Array<{ id: string; tag: string; name: string; color: string }>;
}>();

const form = useForm({
    name: '',
    link: '',
    description: '',
    is_public: true,
    is_favorite: false,
    tag_ids: [] as string[],
});

const toggleTag = (tagId: string) => {
    const index = form.tag_ids.indexOf(tagId);
    if (index > -1) {
        form.tag_ids.splice(index, 1);
    } else {
        form.tag_ids.push(tagId);
    }
};

const isTagSelected = (tagId: string) => form.tag_ids.includes(tagId);

const submit = () => {
    form.post(notesRoute.store().url, {
        onSuccess: () => form.reset(),
    });
};
</script>

<template>
    <Head title="Create Note" />

    <FluidAppLayout :breadcrumbs="breadcrumbs">
        <!-- Toolbar -->
        <div class="bg-card mb-6 flex items-center justify-between rounded-lg p-3 border border-border">
            <div>
                <h1 class="text-ink text-base font-display font-medium">Create Note</h1>
                <p class="text-ink-muted text-xs">Add a new note to your collection</p>
            </div>
        </div>

        <!-- Two-column editor: main content left, meta right -->
        <form @submit.prevent="submit" class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- Main content (wider) -->
            <div class="space-y-5 lg:col-span-2">
                <FormField
                    label="Name"
                    required
                    :error="form.errors.name"
                    v-model="form.name"
                />

                <FormField
                    label="Link (URL)"
                    :error="form.errors.link"
                    v-model="form.link"
                    as="url"
                />

                <FormField
                    label="Description"
                    :error="form.errors.description"
                    hint="Formatting supported — bold, headings, lists, links"
                >
                    <TiptapEditor
                        v-model="form.description"
                        placeholder="Write your note description…"
                        :class="{
                            'ring-2 ring-danger/20': form.errors.description,
                        }"
                    />
                </FormField>
            </div>

            <!-- Meta sidebar (narrower) -->
            <aside class="space-y-5 lg:col-span-1">
                <div class="bg-card space-y-4 rounded-lg p-4 border border-border">
                    <h2 class="text-ink-muted text-[11px] font-semibold tracking-wide uppercase">
                        Details
                    </h2>

                    <!-- Visibility -->
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2">
                            <component
                                :is="form.is_public ? Globe : Lock"
                                :size="14"
                                :class="form.is_public ? 'text-primary' : 'text-ink-muted'"
                            />
                            <div>
                                <p class="text-ink text-sm font-medium">
                                    {{ form.is_public ? 'Public' : 'Private' }}
                                </p>
                                <p class="text-ink-subdued text-[11px]">
                                    {{ form.is_public ? 'Visible to everyone' : 'Only you' }}
                                </p>
                            </div>
                        </div>
                        <Switch v-model="form.is_public" />
                    </div>

                    <div class="border-border h-px border-t" />

                    <!-- Favorite -->
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2">
                            <Star
                                :size="14"
                                :class="form.is_favorite ? 'fill-gold text-gold' : 'text-ink-muted'"
                            />
                            <div>
                                <p class="text-ink text-sm font-medium">Favorite</p>
                                <p class="text-ink-subdued text-[11px]">Star this note</p>
                            </div>
                        </div>
                        <Switch v-model="form.is_favorite" />
                    </div>
                </div>

                <!-- Tags -->
                <FormField
                    v-if="allTags && allTags.length > 0"
                    label="Tags"
                >
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="tag in allTags"
                            :key="tag.id"
                            type="button"
                            @click="toggleTag(tag.id)"
                            class="inline-flex items-center gap-1.5 rounded-pill border px-2.5 py-1 text-xs font-medium transition-all"
                            :class="
                                isTagSelected(tag.id)
                                    ? 'border-transparent'
                                    : 'border-border bg-surface-2 text-ink-muted hover:bg-surface-3'
                            "
                            :style="
                                isTagSelected(tag.id)
                                    ? {
                                          backgroundColor: resolveTagColor(tag.color) + '20',
                                          color: resolveTagColor(tag.color),
                                          borderColor: resolveTagColor(tag.color) + '40',
                                      }
                                    : {}
                            "
                        >
                            <Check v-if="isTagSelected(tag.id)" :size="10" />
                            <TagIcon v-else :size="10" />
                            {{ tag.name }}
                        </button>
                    </div>
                </FormField>
            </aside>

            <!-- Actions (full width) -->
            <div class="border-border flex items-center justify-end gap-3 border-t pt-4 lg:col-span-3">
                <Link :href="notesRoute.index().url">
                    <button
                        type="button"
                        class="border-border bg-surface-2 hover:bg-surface-3 text-ink-muted flex items-center gap-2 rounded-lg border px-4 py-2 text-sm transition-all"
                    >
                        <X :size="15" />
                        Cancel
                    </button>
                </Link>
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="bg-primary hover:bg-primary-hover text-on-primary flex items-center gap-2 rounded-lg px-5 py-2 text-sm font-semibold transition-all disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <Save :size="15" />
                    {{ form.processing ? 'Creating...' : 'Create Note' }}
                </button>
            </div>
        </form>
    </FluidAppLayout>
</template>
