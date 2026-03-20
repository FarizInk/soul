<script setup lang="ts">
import { computed } from 'vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useInitials } from '@/composables/useInitials';
import type { User } from '@/types';

type Props = {
    user: User | null;
    showEmail?: boolean;
};

const props = withDefaults(defineProps<Props>(), {
    showEmail: false,
});

const { getInitials } = useInitials();

// Compute whether we should show the avatar image
const showAvatar = computed(
    () => props.user?.avatar && props.user?.avatar !== '',
);

// Display name - fallback to 'User' if null
const displayName = computed(() => props.user?.name || 'User');
const displayEmail = computed(() => props.user?.email || '');
</script>

<template>
    <Avatar class="ring-themed h-8 w-8 overflow-hidden rounded-lg ring-2">
        <AvatarImage
            v-if="showAvatar"
            :src="user?.avatar!"
            :alt="displayName"
        />
        <AvatarFallback
            class="rounded-lg bg-gradient-to-br from-[#A855F7] to-[#9333EA] text-xs font-semibold text-white"
        >
            {{ getInitials(displayName) }}
        </AvatarFallback>
    </Avatar>

    <div class="grid flex-1 text-left text-sm leading-tight">
        <span class="text-themed-primary truncate font-medium">{{
            displayName
        }}</span>
        <span
            v-if="showEmail && displayEmail"
            class="text-themed-tertiary truncate text-xs"
            >{{ displayEmail }}</span
        >
    </div>
</template>
