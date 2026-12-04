/* CreAid-Media quick design interactions.
   This stable, un-fingerprinted file is reserved for small, reviewed UI effects.
   Network access, dynamic code execution and HTML injection are intentionally not used. */
(() => {
  'use strict';
  const pluses = document.querySelectorAll(
    '.pink-plus, .plusmark, .statement-cross, .contact-graphic > span, .cm-footer__eyebrow > span'
  );
  const tickerItems = document.querySelectorAll(
    '.hero-stage .cm-hero-ticker__item'
  );
  if (!pluses.length && !tickerItems.length) return;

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
    const tickerAngle = reducedMotion.matches
      ? '0deg'
      : `${(-window.scrollY * degreesPerPixel).toFixed(2)}deg`;
    pluses.forEach(plus => {
      plus.style.rotate = angle;
    });
    tickerItems.forEach(item => {
      item.style.setProperty('--cm-ticker-plus-angle', tickerAngle);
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
