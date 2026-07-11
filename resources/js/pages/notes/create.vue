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
import TiptapEditor from '@/components/TiptapEditor.vue';
import FluidAppLayout from '@/layouts/FluidAppLayout.vue';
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
                <h1 class="text-ink text-base font-bold">Create Note</h1>
                <p class="text-ink-muted text-xs">Add a new note to your collection</p>
            </div>
        </div>

        <!-- Borderless form -->
        <form @submit.prevent="submit" class="mx-auto max-w-2xl space-y-5">
            <!-- Name -->
            <div class="space-y-2">
                <label class="text-foreground block text-sm font-medium">
                    Name <span class="text-destructive">*</span>
                </label>
                <input
                    v-model="form.name"
                    type="text"
                    placeholder="Enter note name"
                    class="bg-popover border-border text-foreground placeholder:text-muted-foreground/70 w-full rounded-lg border px-4 py-2.5 transition-all focus:border-primary/30 focus:ring-2 focus:ring-primary/10 focus:outline-none"
                    :class="{
                        'border-destructive/50 focus:border-destructive/50 focus:ring-destructive/20':
                            form.errors.name,
                    }"
                />
                <p v-if="form.errors.name" class="text-destructive text-sm">
                    {{ form.errors.name }}
                </p>
            </div>

            <!-- Link -->
            <div class="space-y-2">
                <label class="text-foreground block text-sm font-medium">
                    Link (URL)
                </label>
                <input
                    v-model="form.link"
                    type="url"
                    placeholder="https://example.com"
                    class="bg-popover border-border text-foreground placeholder:text-muted-foreground/70 w-full rounded-lg border px-4 py-2.5 transition-all focus:border-primary/30 focus:ring-2 focus:ring-primary/10 focus:outline-none"
                    :class="{
                        'border-destructive/50 focus:border-destructive/50 focus:ring-destructive/20':
                            form.errors.link,
                    }"
                />
                <p v-if="form.errors.link" class="text-destructive text-sm">
                    {{ form.errors.link }}
                </p>
            </div>

            <!-- Description -->
            <div class="space-y-2">
                <label class="text-foreground block text-sm font-medium">
                    Description
                </label>
                <TiptapEditor
                    v-model="form.description"
                    placeholder="Write your note description…"
                    :class="{
                        'ring-2 ring-destructive/20': form.errors.description,
                    }"
                />
                <p v-if="form.errors.description" class="text-destructive text-sm">
                    {{ form.errors.description }}
                </p>
                <p class="text-muted-foreground/70 text-xs">
                    Formatting supported — bold, headings, lists, links
                </p>
            </div>

            <!-- Tags -->
            <div v-if="allTags && allTags.length > 0" class="space-y-2">
                <label class="text-foreground block text-sm font-medium">
                    Tags
                </label>
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="tag in allTags"
                        :key="tag.id"
                        type="button"
                        @click="toggleTag(tag.id)"
                        class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-medium transition-all"
                        :class="
                            isTagSelected(tag.id)
                                ? 'ring-1 ring-offset-0'
                                : 'border-border bg-popover hover:bg-muted'
                        "
                        :style="
                            isTagSelected(tag.id)
                                ? {
                                      backgroundColor: tag.color + '20',
                                      color: tag.color,
                                      borderColor: tag.color + '40',
                                      '--tw-ring-color': tag.color + '30',
                                  }
                                : {}
                        "
                    >
                        <Check v-if="isTagSelected(tag.id)" :size="10" />
                        <TagIcon v-else :size="10" />
                        {{ tag.name }}
                    </button>
                </div>
            </div>

            <!-- Toggles -->
            <div class="flex flex-wrap gap-3">
                <button
                    type="button"
                    @click="form.is_public = !form.is_public"
                    class="border-border flex items-center gap-2 rounded-lg border px-4 py-2 text-sm transition-all"
                    :class="
                        form.is_public
                            ? 'bg-primary/10 text-primary border-primary/30'
                            : 'bg-popover text-muted-foreground hover:bg-muted'
                    "
                >
                    <Globe v-if="form.is_public" :size="15" />
                    <Lock v-else :size="15" />
                    {{ form.is_public ? 'Public' : 'Private' }}
                </button>

                <button
                    type="button"
                    @click="form.is_favorite = !form.is_favorite"
                    class="border-border flex items-center gap-2 rounded-lg border px-4 py-2 text-sm transition-all"
                    :class="
                        form.is_favorite
                            ? 'bg-gold/10 text-gold border-gold/30'
                            : 'bg-popover text-muted-foreground hover:bg-muted'
                    "
                >
                    <Star :size="15" :class="form.is_favorite ? 'fill-gold' : ''" />
                    {{ form.is_favorite ? 'Favorite' : 'Not Favorite' }}
                </button>
            </div>

            <!-- Actions -->
            <div class="border-border flex items-center justify-end gap-3 border-t pt-4">
                <Link :href="notesRoute.index().url">
                    <button
                        type="button"
                        class="border-border bg-popover text-muted-foreground hover:bg-muted flex items-center gap-2 rounded-lg border px-4 py-2 text-sm transition-all"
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
