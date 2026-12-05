/* CreAid-Media quick design interactions.
   This stable, un-fingerprinted file is reserved for small, reviewed UI effects.
   Network access, dynamic code execution and HTML injection are intentionally not used. */
(() => {
  'use strict';
  const pluses = document.querySelectorAll(
    '.pink-plus, .plusmark, .statement-cross, .contact-graphic > span, .cm-footer__eyebrow > span'
  );
  if (!pluses.length) return;

  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  const configuredSpeed = Number.parseFloat(
    window.getComputedStyle(document.documentElement)
      .getPropertyValue('--cm-plus-rotation-degrees-per-pixel')
  );
  const degreesPerPixel = Number.isFinite(configuredSpeed) && configuredSpeed > 0
    ? Math.min(configuredSpeed, 1)
    : 0.18;
  let frame = 0;

  const paint = () => {
    frame = 0;
    const angle = reducedMotion.matches
      ? '0deg'
      : `${(window.scrollY * degreesPerPixel).toFixed(2)}deg`;
    pluses.forEach(plus => {
      plus.style.rotate = angle;
    });
  };

  const schedule = () => {
    if (!frame) frame = window.requestAnimationFrame(paint);
  };

  const syncMotionPreference = () => {
    pluses.forEach(plus => {
      plus.style.willChange = reducedMotion.matches ? 'auto' : 'rotate';
    });
    schedule();
  };

  paint();
  window.addEventListener('scroll', schedule, {passive: true});
  window.addEventListener('resize', schedule, {passive: true});
  if (typeof reducedMotion.addEventListener === 'function') {
    reducedMotion.addEventListener('change', syncMotionPreference);
  } else {
    reducedMotion.addListener(syncMotionPreference);
  }
  syncMotionPreference();
})();

(() => {
  'use strict';
  const viewport = document.querySelector('.cm-hero-ticker__viewport');
  if (!viewport) return;
  const track = viewport.querySelector('.cm-hero-ticker__track');
  if (!track || track.children.length !== 2) return;
  const firstGroup = track.firstElementChild;
  const clones = [];

  const fitTrack = () => {
    const groupWidth = firstGroup.getBoundingClientRect().width;
    if (!groupWidth) return;
    const groupsPerHalf = Math.max(1, Math.ceil(viewport.clientWidth / groupWidth));
    const requiredClones = (groupsPerHalf - 1) * 2;
    if (clones.length === requiredClones) return;
    while (clones.length > requiredClones) clones.pop().remove();
    while (clones.length < requiredClones) {
      const clone = firstGroup.cloneNode(true);
      track.append(clone);
      clones.push(clone);
    }
    // Both halves must cover the viewport. Keep the distance per second
    // constant when adding identical groups to both halves of the loop.
    track.style.setProperty('--cm-ticker-duration', (31 * groupsPerHalf) + 's');
  };

  fitTrack();
  if (typeof ResizeObserver === 'function') {
    const observer = new ResizeObserver(fitTrack);
    observer.observe(viewport);
    observer.observe(firstGroup);
  } else {
    window.addEventListener('resize', fitTrack, {passive: true});
  }
})();
