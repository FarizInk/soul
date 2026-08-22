/**
 * Resolve a tag color with a safe fallback.
 *
 * Legacy tags may have a null/empty color stored in the database. Instead of
 * rendering transparent/invalid colors (e.g. "null1a"), we fall back to the
 * frost primary.
 */
export const resolveTagColor = (color: string | null | undefined): string => {
    if (color && color.startsWith('#') && color.length === 7) return color;
    return '#3e6b8c';
};
