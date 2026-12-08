(() => {
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const themeToggle = document.querySelector('#themeToggle');
  const savedTheme = localStorage.getItem('mizan-theme');
  const initialTheme = savedTheme === 'light' ? 'light' : 'dark';
  document.body.dataset.theme = initialTheme;
  const syncThemeToggle = () => {
    const isDark = document.body.dataset.theme === 'dark';
    themeToggle?.setAttribute('aria-pressed', String(isDark));
    themeToggle?.setAttribute('aria-label', isDark ? 'Switch to light theme' : 'Switch to dark theme');
    const icon = themeToggle?.querySelector('.theme-icon');
    if (icon) icon.textContent = isDark ? '☾' : '☀';
  };
  syncThemeToggle();
  themeToggle?.addEventListener('click', () => {
    const nextTheme = document.body.dataset.theme === 'dark' ? 'light' : 'dark';
    document.body.dataset.theme = nextTheme;
    localStorage.setItem('mizan-theme', nextTheme);
    syncThemeToggle();
  });
  const sidebar = document.querySelector('#sidebar');
  const scrim = document.querySelector('#scrim');
  const burger = document.querySelector('#burger');

  const closeMenu = () => {
    sidebar?.classList.remove('open');
    scrim?.classList.remove('on');
    burger?.setAttribute('aria-expanded', 'false');
  };

  burger?.addEventListener('click', () => {
    const open = !sidebar.classList.contains('open');
    sidebar.classList.toggle('open', open);
    scrim?.classList.toggle('on', open);
    burger.setAttribute('aria-expanded', String(open));
  });
  scrim?.addEventListener('click', closeMenu);
  sidebar?.querySelectorAll('a').forEach(link => link.addEventListener('click', closeMenu));
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape') closeMenu();
  });

  const showTab = id => {
    document.querySelectorAll('[data-tabs] button').forEach(button => {
      button.classList.toggle('on', button.dataset.t === id);
    });
    document.querySelectorAll('.pane').forEach(pane => {
      pane.classList.toggle('on', pane.dataset.p === id);
    });
  };

  document.querySelectorAll('[data-tabs]').forEach(bar => {
    bar.addEventListener('click', event => {
      const button = event.target.closest('button[data-t]');
      if (!button) return;
      showTab(button.dataset.t);
      history.replaceState(null, '', '#' + encodeURIComponent(button.dataset.t));
    });
  });

  const hash = location.hash.slice(1);
  if ([...document.querySelectorAll('[data-tabs] button')].some(button => button.dataset.t === hash)) {
    showTab(hash);
  }

  const openModal = dialog => {
    const pane = dialog.closest('.pane');
    if (pane && !pane.classList.contains('on')) showTab(pane.dataset.p);
    if (!dialog.open) dialog.showModal();
  };
  document.addEventListener('click', event => {
    const openButton = event.target.closest('[data-modal-open]');
    if (openButton) {
      const dialog = document.getElementById(openButton.dataset.modalOpen);
      if (dialog instanceof HTMLDialogElement) openModal(dialog);
      return;
    }

    const closeButton = event.target.closest('[data-modal-close]');
    if (closeButton) closeButton.closest('dialog')?.close();
  });
  document.querySelectorAll('dialog.workspace-modal').forEach(dialog => {
    dialog.addEventListener('click', event => {
      if (event.target === dialog) dialog.close();
    });
  });
  document.querySelectorAll('dialog[data-modal-autoshow]').forEach(openModal);

  document.querySelectorAll('[data-invoice-form]').forEach(form => {
    const lineContainer = form.querySelector('[data-invoice-lines]');
    const lineTemplate = form.querySelector('template[data-invoice-line-template]');
    const addLineButton = form.querySelector('[data-invoice-line-add]');
    const totals = form.querySelector('[data-invoice-totals]');
    if (!lineContainer || !lineTemplate || !addLineButton || !totals) return;

    const roundToCurrencyUnit = amount => Math.round((amount + Number.EPSILON) * 1000) / 1000;
    const updateTotals = () => {
      let subtotal = 0;
      let taxTotal = 0;
      lineContainer.querySelectorAll('[data-invoice-line]').forEach(line => {
        const quantity = Number(line.querySelector('[name$="[quantity]"]')?.value || 0);
        const unitPrice = Number(line.querySelector('[name$="[unit_price]"]')?.value || 0);
        const taxSelect = line.querySelector('[data-invoice-tax]');
        const taxRate = Number(taxSelect?.selectedOptions[0]?.dataset.rate || 0);
        if (!Number.isFinite(quantity) || !Number.isFinite(unitPrice) || !Number.isFinite(taxRate)) return;
        subtotal += roundToCurrencyUnit(quantity * unitPrice);
        taxTotal += roundToCurrencyUnit(quantity * unitPrice * taxRate / 100);
      });

      totals.querySelector('[data-invoice-subtotal]').textContent = subtotal.toLocaleString('en-US', { minimumFractionDigits: 3, maximumFractionDigits: 3 });
      totals.querySelector('[data-invoice-tax-total]').textContent = taxTotal.toLocaleString('en-US', { minimumFractionDigits: 3, maximumFractionDigits: 3 });
      totals.querySelector('[data-invoice-total]').textContent = (subtotal + taxTotal).toLocaleString('en-US', { minimumFractionDigits: 3, maximumFractionDigits: 3 });
    };
    const updateLineControls = () => {
      const lines = [...lineContainer.querySelectorAll('[data-invoice-line]')];
      lines.forEach(line => {
        const removeButton = line.querySelector('[data-invoice-line-remove]');
        if (removeButton) removeButton.disabled = lines.length === 1;
      });
      addLineButton.disabled = lines.length >= 30;
    };
    const currentIndexes = [...form.querySelectorAll('[name^="lines["]')]
      .map(field => Number(field.name.match(/^lines\[(\d+)\]/)?.[1]))
      .filter(Number.isInteger);
    let nextIndex = currentIndexes.length ? Math.max(...currentIndexes) + 1 : 0;

    form.addEventListener('click', event => {
      const addButton = event.target.closest('[data-invoice-line-add]');
      if (addButton) {
        if (lineContainer.querySelectorAll('[data-invoice-line]').length >= 30) return;
        const fragment = lineTemplate.content.cloneNode(true);
        fragment.querySelectorAll('[data-name]').forEach(field => {
          field.name = field.dataset.name.replace(/__INDEX__/g, String(nextIndex));
          delete field.dataset.name;
        });
        nextIndex += 1;
        lineContainer.append(fragment);
        updateLineControls();
        updateTotals();
        return;
      }

      const removeButton = event.target.closest('[data-invoice-line-remove]');
      if (removeButton && lineContainer.querySelectorAll('[data-invoice-line]').length > 1) {
        removeButton.closest('[data-invoice-line]').remove();
        updateLineControls();
        updateTotals();
      }
    });
    form.addEventListener('input', updateTotals);
    form.addEventListener('change', updateTotals);
    updateLineControls();
    updateTotals();
  });

  const globalSearch = document.querySelector('.top .search');
  const applyFilters = () => {
    const globalQuery = globalSearch?.value.trim().toLocaleLowerCase() || '';
    document.querySelectorAll('[data-filter-rows] tr').forEach(row => {
      const scope = row.closest('.card') || row.closest('main') || document;
      const localQuery = scope.querySelector('[data-table-search]')?.value.trim().toLocaleLowerCase() || '';
      const status = scope.querySelector('[data-table-status]')?.value.toLocaleLowerCase() || '';
      const text = row.textContent.toLocaleLowerCase();
      row.hidden = !text.includes(globalQuery)
        || !text.includes(localQuery)
        || Boolean(status && row.dataset.status !== status);
    });
  };
  document.querySelectorAll('[data-table-search], [data-table-status]').forEach(input => {
    input.addEventListener('input', applyFilters);
    input.addEventListener('change', applyFilters);
  });
  globalSearch?.addEventListener('input', applyFilters);

  document.querySelectorAll('[data-count]').forEach(element => {
    const end = Number(element.dataset.count);
    if (reduce || !Number.isFinite(end)) return;
    const start = performance.now();
    const duration = 900;
    const step = now => {
      const progress = Math.min(1, (now - start) / duration);
      const eased = 1 - Math.pow(1 - progress, 3);
      element.textContent = Math.round(end * eased).toLocaleString('en-US');
      if (progress < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
  });

  requestAnimationFrame(() => {
    document.querySelectorAll('.bars i').forEach((bar, index) => {
      setTimeout(() => bar.classList.add('g'), 120 + index * 60);
    });
  });
})();
