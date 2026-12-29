(() => {
  const shell = document.querySelector('[data-admin-tabs]');
  if (!shell) return;
  const links = [...shell.querySelectorAll('[data-tab]')];
  const panels = [...shell.querySelectorAll('[data-panel]')];
  const storageKey = 'tugrill-admin-tab';
  function showTab() {
    const requested = location.hash.slice(1) || sessionStorage.getItem(storageKey) || 'overview';
    const current = panels.some(panel => panel.dataset.panel === requested) ? requested : 'overview';
    panels.forEach(panel => { panel.hidden = panel.dataset.panel !== current; });
    links.forEach(link => {
      if (link.dataset.tab === current) link.setAttribute('aria-current', 'page');
      else link.removeAttribute('aria-current');
    });
    sessionStorage.setItem(storageKey, current);
  }
  window.addEventListener('hashchange', showTab);
  showTab();

  const search = shell.querySelector('[data-product-search]');
  const entries = [...shell.querySelectorAll('[data-product-text]')];
  function filterProducts() {
    const query = search.value.trim().toLocaleLowerCase();
    let count = 0;
    entries.forEach(entry => {
      const matches = entry.dataset.productText.toLocaleLowerCase().includes(query);
      entry.hidden = !matches;
      if (matches) count++;
    });
    shell.querySelector('[data-search-count]').textContent = count + ' productos';
    shell.querySelector('[data-no-products]').hidden = count > 0;
  }
  search?.addEventListener('input', filterProducts);
  if (search) filterProducts();

  shell.querySelectorAll('[data-option-group]').forEach(group => {
    let index = group.querySelectorAll('.option-row').length;
    group.querySelector('.add-option').addEventListener('click', () => {
      const html = group.querySelector('template').innerHTML.replaceAll('__INDEX__', String(index++));
      group.querySelector('.option-rows').insertAdjacentHTML('beforeend', html);
      group.querySelector('.option-row:last-child input:not([type=hidden])')?.focus();
    });
    group.addEventListener('click', event => {
      if (event.target.classList.contains('remove-option')) event.target.closest('.option-row').remove();
    });
  });

  shell.querySelectorAll('[data-lines-editor]').forEach(source => {
    const zones = source.dataset.linesEditor === 'zones';
    const wrapper = document.createElement('div');
    const rows = document.createElement('div');
    const add = document.createElement('button');
    add.type = 'button';
    add.className = 'secondary';
    add.textContent = zones ? '+ Añadir zona' : '+ Añadir método';
    wrapper.append(rows, add);
    source.closest('label').after(wrapper);
    function sync() {
      source.value = [...rows.children].map(row =>
        [...row.querySelectorAll('input')].map(input => input.value.trim()).join(' | ')
      ).join('\n');
    }
    function addRow(value = '') {
      const row = document.createElement('div');
      row.className = 'row option-row';
      const values = zones ? value.split('|').map(part => part.trim()) : [value];
      (zones ? ['Radio en km', 'Tarifa USD'] : ['Método de pago']).forEach((label, index) => {
        const field = document.createElement('label');
        const input = document.createElement('input');
        field.textContent = label;
        input.value = values[index] ?? '';
        input.required = true;
        if (zones) { input.type = 'number'; input.min = index === 0 ? '0.000001' : '0'; input.step = 'any'; }
        field.append(input);
        row.append(field);
      });
      const remove = document.createElement('button');
      remove.type = 'button';
      remove.className = 'danger';
      remove.textContent = 'Quitar';
      remove.addEventListener('click', () => { row.remove(); sync(); });
      row.append(remove);
      row.addEventListener('input', sync);
      rows.append(row);
    }
    source.value.split('\n').filter(line => line.trim()).forEach(addRow);
    source.required = false;
    source.closest('label').hidden = true;
    add.addEventListener('click', () => { addRow(); rows.lastElementChild.querySelector('input').focus(); });
  });
})();
