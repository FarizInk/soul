/* Reduced-motion guard. Decision A: motion is always-on except for reduced-motion. */

let reducedMotion = false;
if (typeof window !== 'undefined' && typeof window.matchMedia === 'function') {
  const mq = window.matchMedia('(prefers-reduced-motion: reduce)');
  reducedMotion = mq.matches;
  mq.addEventListener('change', (e) => {
    reducedMotion = e.matches;
  });
}

export function prefersReducedMotion(): boolean {
  return reducedMotion;
}

/** True when Lenis + View Transitions should run. */
export function motionAllowed(): boolean {
  return !reducedMotion;
}
