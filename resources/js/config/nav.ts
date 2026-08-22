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
} from 'lucide-vue-next';
import type { Component } from 'vue';
import { dashboard, spotify } from '@/routes';
import apiKeys from '@/routes/api-keys';
import backups from '@/routes/backups';
import finance from '@/routes/finance';
import notes from '@/routes/notes';
import profile from '@/routes/profile';
import summarizer from '@/routes/summarizer';
import tags from '@/routes/tags';
import tempUpload from '@/routes/temp-upload';

export interface NavItem {
    id: string;
    title: string;
    href: string;
    icon: Component;
}

export interface NavGroup {
    id: 'chapters' | 'tools' | 'new';
    label: string;
    items: NavItem[];
}

/** Single source of truth for navigation. Consumed by the sidebar rail,
 *  the mobile drawer, the mobile bottom nav, and the command palette —
 *  so nav is defined exactly once and never drifts between surfaces. */
export const navGroups: NavGroup[] = [
    {
        id: 'chapters',
        label: 'Chapters',
        items: [
            { id: 'dashboard', title: 'Dashboard', href: dashboard().url, icon: LayoutGrid },
            { id: 'notes', title: 'Notes', href: notes.index().url, icon: BookOpen },
            { id: 'tags', title: 'Tags', href: tags.index().url, icon: Folder },
            { id: 'finance', title: 'Finance', href: finance.index().url, icon: Wallet },
            { id: 'api-keys', title: 'API Keys', href: apiKeys.index().url, icon: Key },
        ],
    },
    {
        id: 'tools',
        label: 'Tools',
        items: [
            { id: 'backups', title: 'Backups', href: backups.index().url, icon: Database },
            { id: 'spotify', title: 'Spotify', href: spotify().url, icon: Music },
            { id: 'summarizer', title: 'Summarize Link', href: summarizer.index().url, icon: Sparkles },
            { id: 'temp-upload', title: 'Temp Upload', href: tempUpload.index().url, icon: Upload },
        ],
    },
    {
        id: 'new',
        label: 'New',
        items: [
            { id: 'new-note', title: 'New Note', href: notes.create().url, icon: Plus },
            { id: 'new-tag', title: 'New Tag', href: tags.create().url, icon: Plus },
            { id: 'new-tx', title: 'Add Transaction', href: finance.create().url, icon: Plus },
        ],
    },
];

/** Mobile bottom nav: first four chapters + a "More" affordance (handled by
 *  the consumer, which opens the full drawer). */
export const mobilePrimary = navGroups[0].items.slice(0, 4);

/** Command palette: flattened, tagged with the group label for sectioning. */
export const paletteItems = navGroups.flatMap((g) =>
    g.items.map((i) => ({ id: i.id, label: i.title, group: g.label, icon: i.icon, href: i.href })),
);

/** Settings link — separate (lives in the sidebar reader footer + palette),
 *  not part of the chapter/tool grouping. */
export const settingsItem: NavItem = {
    id: 'settings',
    title: 'Settings',
    href: profile.edit().url,
    icon: User,
};