/* CreAid-Media — scroll-linked decorative plus rotation. */
(() => {
  'use strict';

  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  if (reduceMotion.matches) return;

  const selector = [
    '.pink-plus',
    '.plusmark',
    '.statement-cross',
    '.contact-graphic > span',
    '.cross-small',
    '.a-grid-cross > b'
  ].join(',');

  const marks = [...document.querySelectorAll(selector)];
  if (!marks.length) return;

  const settings = marks.map((element, index) => ({
    element,
    // Small speed differences create a natural stagger without making the motion chaotic.
    speed: 0.14 + (index % 3) * 0.025
  }));

  let frame = 0;
  let lastScrollY = window.scrollY;

  function paint() {
    frame = 0;
    const scrollY = window.scrollY;
    if (scrollY === lastScrollY) return;
    lastScrollY = scrollY;

    for (const item of settings) {
      item.element.style.rotate = (scrollY * item.speed).toFixed(1) + 'deg';
    }
  }

  function schedule() {
    if (!frame) frame = window.requestAnimationFrame(paint);
  }

  settings.forEach(({ element }) => {
    element.style.transformOrigin = 'center center';
    element.style.willChange = 'rotate';
  });

  window.addEventListener('scroll', schedule, { passive: true });
  window.addEventListener('pageshow', schedule, { passive: true });

  reduceMotion.addEventListener('change', event => {
    if (event.matches) {
      window.removeEventListener('scroll', schedule);
      if (frame) window.cancelAnimationFrame(frame);
      settings.forEach(({ element }) => {
        element.style.rotate = '0deg';
        element.style.willChange = '';
      });
    }
  });
})();
