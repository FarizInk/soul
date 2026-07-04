import { router } from '@inertiajs/vue3';
import Lenis from 'lenis';
import { onMounted, onUnmounted } from 'vue';
import { motionAllowed } from '@/lib/motion';

let lenisInstance: Lenis | null = null;
let rafId: number | null = null;
// Reference count so nested overlays (dialog + sheet) resume only when all close.
let stopDepth = 0;

function raf(time: number): void {
  lenisInstance?.raf(time);
  rafId = requestAnimationFrame(raf);
}

/**
 * Initialise Lenis on the app scroll root ([data-scroll-root]). Call once from
 * the persistent layout component (AppSidebar). Client-only; no-op under
 * reduced-motion (Decision A).
 */
export function useLenis(): void {
  onMounted(() => {
    if (typeof window === 'undefined') return;
    if (lenisInstance) return;
    if (!motionAllowed()) return;

    const root = document.querySelector<HTMLElement>('[data-scroll-root]');
    if (!root) return;

    lenisInstance = new Lenis({
      wrapper: root,
      lerp: 0.1,
      smoothWheel: true,
      // Let nested scrollables inside the page (code blocks, inner panels) scroll
      // natively instead of being hijacked. reka dialogs portal outside `root`,
      // so they already scroll natively; this covers nested scrollables within.
      allowNestedScroll: true,
    });
    rafId = requestAnimationFrame(raf);
  });

  onUnmounted(() => {
    if (rafId !== null) {
      cancelAnimationFrame(rafId);
      rafId = null;
    }
    lenisInstance?.destroy();
    lenisInstance = null;
    stopDepth = 0;
  });
}

// Reset scroll to top on real Inertia navigations (registered once at import).
if (typeof window !== 'undefined') {
  router.on('navigate', () => {
    lenisInstance?.scrollTo(0, { immediate: true });
  });
}

export function getLenis(): Lenis | null {
  return lenisInstance;
}

/** Pause background scrolling while an overlay is open. Safe to nest. */
export function stopLenis(): void {
  if (!lenisInstance) return;
  stopDepth += 1;
  lenisInstance.stop();
}

/** Resume background scrolling when the last overlay closes. Safe to nest. */
export function startLenis(): void {
  if (!lenisInstance) return;
  stopDepth = Math.max(0, stopDepth - 1);
  if (stopDepth === 0) lenisInstance.start();
}
