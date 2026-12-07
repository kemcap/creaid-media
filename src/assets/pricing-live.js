(() => {
  'use strict';

  const revealPrices = () => {
    document.documentElement.classList.remove('pricing-live-pending');
  };

  if (window.__creaidPricingLiveLoaded) {
    revealPrices();
    return;
  }
  window.__creaidPricingLiveLoaded = true;

  const nodes = [...document.querySelectorAll(
    '[data-live-price][data-pricing-service][data-pricing-package]'
  )];
  if (!nodes.length) {
    revealPrices();
    return;
  }

  // Static local/browser QA previews do not run the protected PHP endpoint.
  // Keep the editorial fallback there and sync only on the hosted site.
  if (['localhost', '127.0.0.1', '::1'].includes(window.location.hostname)) {
    revealPrices();
    return;
  }

  const money = new Intl.NumberFormat('de-DE', {
    style: 'currency',
    currency: 'EUR',
    minimumFractionDigits: 0,
    maximumFractionDigits: 2
  });

  function hideMappedItem(node) {
    const card = node.closest('.cm-pricing__card, .cm-pricing__module');
    if (card) card.hidden = true;

    const headerCell = node.closest('th');
    if (!headerCell) return;
    const table = headerCell.closest('table');
    if (!table) return;

    const column = Array.prototype.indexOf.call(
      headerCell.parentElement.children,
      headerCell
    );
    table.querySelectorAll('tr').forEach((row) => {
      const cell = row.children[column];
      if (cell) cell.hidden = true;
    });
  }

  function priceLabel(pkg) {
    if (
      pkg.showPrice !== true ||
      !Number.isInteger(pkg.priceCents) ||
      pkg.priceCents < 0 ||
      pkg.priceMode === 'request'
    ) {
      return 'Auf Anfrage';
    }

    const amount = money.format(pkg.priceCents / 100);
    if (pkg.priceMode === 'from') return 'ab ' + amount;
    if (pkg.priceMode === 'quantity') {
      const unit = typeof pkg.quantity?.unit === 'string'
        ? pkg.quantity.unit.trim()
        : '';
      return amount + (unit ? ' / ' + unit : '');
    }
    return amount;
  }

  function showUnavailablePrices() {
    nodes.forEach(node => { node.textContent = 'Auf Anfrage'; });
  }

  const controller = new AbortController();
  const timeout = window.setTimeout(() => controller.abort(), 10000);

  fetch('/intern/pricing/catalog.php', {
    method: 'GET',
    credentials: 'same-origin',
    cache: 'no-store',
    signal: controller.signal,
    headers: { Accept: 'application/json' }
  })
    .then((response) => {
      if (!response.ok) throw new Error('Preisliste nicht verfügbar');
      return response.json();
    })
    .then((payload) => {
      const catalog = payload?.catalog;
      if (
        payload?.available !== true ||
        catalog?.schemaVersion !== 3 ||
        !Array.isArray(catalog.services)
      ) {
        showUnavailablePrices();
        return;
      }

      const packages = new Map();
      catalog.services.forEach((service) => {
        if (!Array.isArray(service.packages)) return;
        service.packages.forEach((pkg) => {
          packages.set(service.id + '\u0000' + pkg.id, pkg);
        });
      });

      // Update every mapped price before revealing any of them, so the page
      // never paints a mixture of the authored and current manager prices.
      nodes.forEach((node) => {
        const key = node.dataset.pricingService + '\u0000' +
          node.dataset.pricingPackage;
        const pkg = packages.get(key);

        if (!pkg || pkg.website !== true) {
          hideMappedItem(node);
          return;
        }

        node.textContent = priceLabel(pkg);
        node.dataset.livePriceUpdated = 'true';
      });

      if (typeof catalog.version === 'string') {
        document.documentElement.dataset.creaidPricingVersion = catalog.version;
      }
    })
    .catch(() => {
      showUnavailablePrices();
    })
    .finally(() => {
      window.clearTimeout(timeout);
      revealPrices();
    });
})();