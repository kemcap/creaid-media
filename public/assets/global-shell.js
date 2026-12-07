/* Global CreAid-Media navigation; independent of page-specific scripts. */
(() => {
  'use strict';
  // Production and preview may share IONOS files; the static build defaults to production text.
  const notice = document.querySelector('[data-creaid-preview-notice]');
  if (notice && location.origin !== 'https://creaid-media.de') {
    notice.textContent = ({tr:'Tasarım önizlemesi · Yayında olmayan site',en:'Design preview · Not the published company website'})[document.documentElement.lang] || 'Designvorschau · Nicht die veröffentlichte Unternehmenswebsite';
    notice.hidden = false;
  }
  const header = document.querySelector('#cm-global-header');
  if (!header || header.classList.contains('cm-header--ready')) return;
  const button = header.querySelector('#cm-menu-toggle');
  const nav = header.querySelector('#cm-primary-nav');
  if (!button || !nav) return;
  const details = header.querySelector('.cm-header__services');
  const language = header.querySelector('.cm-language-details');
  const preferenceKey = 'creaid-language-preference-v1';
  const supported = new Set(['de','tr','en']);
  const savePreference = code => { if (supported.has(code)) try { localStorage.setItem(preferenceKey, code); } catch {} };
  const readPreference = () => { try { const code = localStorage.getItem(preferenceKey); return supported.has(code) ? code : null; } catch { return null; } };
  if (language) {
    language.addEventListener('click', event => {
      const link = event.target.closest('a[hreflang]');
      if (link) savePreference(link.getAttribute('hreflang'));
      const current = event.target.closest('.cm-language-active-row');
      if (current) { savePreference(document.documentElement.lang); language.open = false; language.querySelector('summary')?.focus(); }
    });
    // Negotiate only the public landing root; preserve deep links and fragments.
    if (location.origin === 'https://creaid-media.de' && location.pathname === '/' && !location.hash) {
      let internal = false;
      try { internal = !!document.referrer && new URL(document.referrer).origin === location.origin; } catch {}
      if (!internal) {
        const preferred = readPreference() || (navigator.languages || [navigator.language]).map(value => String(value).toLowerCase().split(/[-_]/)[0]).find(code => supported.has(code)) || 'de';
        const link = language.querySelector('a[hreflang="' + preferred + '"]');
        if (preferred !== document.documentElement.lang && link) {
          const target = new URL(link.href, location.origin);
          if (target.origin === location.origin && (target.pathname === '/tr/' || target.pathname === '/en/')) {
            target.search = location.search;
            location.replace(target.href);
          }
        }
      }
    }
  }
  const mobile = () => window.matchMedia('(max-width: 860px)').matches;
  // Cap stagger at 110ms so even long nested service lists remain immediately usable.
  details?.querySelectorAll('.cm-header__dropdown-kicker,.cm-header__dropdown a').forEach((item,index)=>item.style.setProperty('--cm-submenu-item-delay',`${Math.min(index,5)*22}ms`));
  const close = (restoreFocus = false) => {
    nav.classList.remove('is-open');
    button.setAttribute('aria-expanded', 'false');
    header.classList.remove('cm-header--menu-open');
    if (details) details.open = false;
    if (restoreFocus) {
      const target = mobile() ? button : details?.querySelector('summary');
      target?.focus();
    }
  };
  language?.addEventListener('toggle', () => {
    if (language.open) close();
  });
  header.classList.add('cm-header--ready');
  button.addEventListener('click', () => {
    if (language) language.open = false;
    const open = !nav.classList.contains('is-open');
    nav.classList.toggle('is-open', open);
    button.setAttribute('aria-expanded', String(open));
    header.classList.toggle('cm-header--menu-open', open);
    if (!open && details) details.open = false;
  });
  nav.addEventListener('click', event => {
    if (event.target.closest('a') && mobile()) close();
  });
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && language?.open) {
      event.preventDefault();
      language.open = false;
      language.querySelector('summary')?.focus();
      return;
    }
    if (event.key === 'Escape' && (nav.classList.contains('is-open') || details?.open)) {
      event.preventDefault();
      close(true);
    }
  });
  document.addEventListener('pointerdown', event => {
    if (language?.open && !language.contains(event.target)) language.open = false;
    if (!header.contains(event.target) && (nav.classList.contains('is-open') || details?.open)) close();
  });
  window.addEventListener('resize', () => {
    if (!mobile() && nav.classList.contains('is-open')) close();
  }, { passive: true });
})();
