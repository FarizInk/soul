<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import tags from '@/routes/tags';
import notes from '@/routes/notes';
import { Plus, Folder, Trash2, Pencil } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Tags',
        href: tags.index().url,
    },
];

defineProps<{
    tags?: Array<{
        id: string;
        name: string;
        color: string;
    }>;
}>();

const deleteTag = async (tag: any) => {
    if (confirm('Are you sure you want to delete this tag?')) {
        await router.delete(tags.destroy(tag.id).url);
    }
};
</script>

<template>
    <Head title="Tags" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-6">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Tags</h1>
                    <p class="text-muted-foreground">
                        Organize your content with tags
                    </p>
                </div>
                <Link :href="tags.create().url">
                    <Button>
                        <Plus class="mr-2 size-4" />
                        Create Tag
                    </Button>
                </Link>
            </div>

            <!-- Tags Grid -->
            <div v-if="tags && tags.length > 0" class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                <div
                    v-for="tag in tags"
                    :key="tag.id"
                    class="group rounded-xl border border-sidebar-border/70 bg-card p-6 transition-all hover:shadow-md"
                >
                    <div class="flex items-start justify-between">
                        <div class="flex-1">
                            <div
                                class="mb-2 inline-flex items-center gap-2 rounded-lg px-3 py-1.5"
                                :style="{ backgroundColor: tag.color + '20' }"
                            >
                                <Folder class="size-4" :style="{ color: tag.color }" />
                                <span class="font-semibold" :style="{ color: tag.color }">
                                    {{ tag.name }}
                                </span>
                            </div>
                            <p class="text-xs text-muted-foreground">
                                {{ tag.color }}
                            </p>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="mt-4 flex items-center gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
                        <Link :href="tags.edit(tag.id).url" class="flex-1">
                            <Button variant="ghost" size="sm" class="w-full">
                                <Pencil class="mr-1 size-3" />
                                Edit
                            </Button>
                        </Link>
                        <Button
                            variant="ghost"
                            size="sm"
                            class="flex-1 text-destructive hover:text-destructive"
                            @click="deleteTag(tag)"
                        >
                            <Trash2 class="mr-1 size-3" />
                            Delete
                        </Button>
                    </div>
                </div>
            </div>

            <!-- Empty State -->
            <div v-else class="flex flex-1 items-center justify-center rounded-xl border border-sidebar-border/70 bg-card p-12">
                <div class="text-center">
                    <Folder class="mx-auto size-12 text-muted-foreground" />
                    <h3 class="mt-4 text-lg font-semibold">No tags yet</h3>
                    <p class="text-muted-foreground">Create tags to organize your notes.</p>
                    <Link :href="tags.create().url">
                        <Button class="mt-4">
                            <Plus class="mr-2 size-4" />
                            Create Tag
                        </Button>
                    </Link>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
