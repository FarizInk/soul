<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { BookOpen, Folder, LayoutGrid, Music, Database, Sparkles } from 'lucide-vue-next';
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarSeparator,
} from '@/components/ui/sidebar';
import { dashboard, home, spotify } from '@/routes';
import backups from '@/routes/backups';
import notes from '@/routes/notes';
import summarizer from '@/routes/summarizer';
import tags from '@/routes/tags';
import { type NavItem } from '@/types';
import AppLogo from './AppLogo.vue';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Notes',
        href: notes.index(),
        icon: BookOpen,
    },
    {
        title: 'Tags',
        href: tags.index(),
        icon: Folder,
    },
    {
        title: 'Backups',
        href: backups.index(),
        icon: Database,
    },
    {
        title: 'Spotify',
        href: spotify(),
        icon: Music,
    },
    {
        title: 'Summarize Link',
        href: summarizer.index(),
        icon: Sparkles,
    },
];

const footerNavItems: NavItem[] = [
    {
        title: 'Github Repo',
        href: 'https://github.com/laravel/vue-starter-kit',
        icon: Folder,
    },
    {
        title: 'Documentation',
        href: 'https://laravel.com/docs/starter-kits#vue',
        icon: BookOpen,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset" class="border-themed bg-themed-sidebar backdrop-blur-xl">
        <SidebarHeader class="border-themed">
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child class="hover:bg-themed-hover data-[active=true]:bg-primary/10 data-[active=true]:text-primary">
                        <Link :href="home()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent class="bg-transparent">
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter class="border-t border-themed bg-transparent">
            <NavFooter :items="footerNavItems" />
            <SidebarSeparator class="border-themed" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
