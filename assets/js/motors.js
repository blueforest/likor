(() => {
  'use strict';
  const byId = id => document.getElementById(id);
  const motors = new Map();
  for (const node of document.querySelectorAll('script.likor-motors[type="application/json"]')) {
    for (const motor of JSON.parse(node.textContent)) motors.set(String(motor.id), motor);
  }
  const motorOf = el => motors.get(el.dataset.motorId);
  const chosen = new Set();
  const boxes = new Map();
  const panel = byId('panel');
  if (!panel || !motors.size) return;

  const number = (value, unit) => value == null ? '—' : `${value} ${unit}`;
  const name = m => `${m.model} · ${number(m.kv, 'KV')}`;
  const element = (tag, text, className) => {
    const node = document.createElement(tag);
    if (text != null) node.textContent = text;
    if (className) node.className = className;
    return node;
  };
  function picture(parent, motor) {
    if (!motor.image) return;
    const img = new Image();
    img.alt = motor.imageAlt || name(motor);
    img.loading = 'lazy';
    if (motor.srcset) {
      img.sizes = parent.tagName === 'TH' ? '110px' : '240px';
      img.srcset = motor.srcset;
    }
    img.src = motor.image;
    parent.append(img);
  }

  // Union of named extension fields, independent of each motor's row order.
  function specifications(items) {
    const table = element('table');
    if (items.length > 1) {
      const row = table.createTHead().insertRow();
      row.append(element('th', 'Model'));
      for (const m of items) {
        const header = element('th');
        header.scope = 'col';
        picture(header, m);
        header.append(name(m));
        row.append(header);
      }
    }
    const tbody = table.createTBody();
    function addRow(label, values) {
      const row = tbody.insertRow();
      const header = element('th', label);
      header.scope = 'row';
      row.append(header);
      for (const value of values) row.insertCell().textContent = value || '—';
    }
    addRow('KV rating', items.map(m => number(m.kv, 'KV')));
    addRow('Battery', items.map(m => m.battery));
    addRow('Propeller', items.map(m => m.propeller));
    addRow('Weight (incl. wires)', items.map(m => number(m.weight, 'g')));
    // Round gram-force before scaling to avoid binary rounding at 0.005 kgf.
    addRow('Peak thrust', items.map(m => m.peakThrust == null ? '—' : `${(Math.round(m.peakThrust / 10) / 100).toFixed(2)} kgf`));
    addRow('Recommended ESC', items.map(m => m.esc));
    const labels = new Map();
    const extensions = items.map(m => {
      const values = new Map();
      for (const field of m.extraSpecs) {
        const key = field.name.trim().toLowerCase();
        if (!labels.has(key)) labels.set(key, field.name);
        values.set(key, [field.value, field.unit].filter(Boolean).join(' '));
      }
      return values;
    });
    for (const [key, label] of labels) addRow(label, extensions.map(values => values.get(key)));
    const wrap = element('div', null, 'overflow-x-auto');
    wrap.tabIndex = 0;
    wrap.setAttribute('aria-label', 'Motor specifications');
    wrap.append(table);
    return wrap;
  }

  function details(items, owner) {
    const multi = items.length > 1;
    const body = byId('panelBody');
    panel.classList.toggle('multi', multi);
    byId('panelType').textContent = multi ? 'Motor selection' : 'Product specifications';
    byId('panelHeading').textContent = multi ? 'Compare motors' : name(items[0]);
    body.replaceChildren();
    if (!multi) {
      picture(body, items[0]);
      if (items[0].description) {
        const description = element('div', null, 'likor-rich mb-6');
        // Only the server allowlisted rich text is HTML. All parameter values are text.
        description.innerHTML = items[0].description;
        body.append(description);
      }
    }
    body.append(specifications(items));
    for (const m of items) {
      if (m.note) body.append(element('p', m.note, 'footnote whitespace-pre-line'));
      if (!multi && m.pdf) {
        const pdf = element('a', 'Download PDF', 'block mt-4 underline');
        pdf.href = m.pdf;
        pdf.download = '';
        body.append(pdf);
      }
    }
    const forms = [...document.querySelectorAll('form.inquiry')];
    const form = forms.find(f => owner && (owner.compareDocumentPosition(f) & Node.DOCUMENT_POSITION_FOLLOWING)) || forms[0];
    const pick = byId('pick');
    pick.hidden = !form;
    pick.onclick = () => {
      panel.close();
      const selection = items.map(m => ({ id: m.id, label: name(m) }));
      form.dispatchEvent(new CustomEvent('likor:prefill', { detail: { motors: selection } }));
      chosen.clear();
      updateTray();
      form.closest('section').scrollIntoView();
      form.elements.namedItem('details').focus({ preventScroll: true });
    };
    panel.showModal();
    panel.scrollTop = 0;
  }

  function updateTray() {
    byId('tray').hidden = !chosen.size;
    byId('chosen').replaceChildren();
    for (const motor of chosen) {
      const button = element('button', `${name(motor)} ×`);
      button.type = 'button';
      button.setAttribute('aria-label', `Remove ${name(motor)}`);
      button.onclick = () => {
        chosen.delete(motor);
        updateTray();
      };
      byId('chosen').append(button);
    }
    byId('compare').disabled = chosen.size < 2;
    byId('limit').textContent = chosen.size === 1 ? 'Choose one more' : `${chosen.size} of 3 selected`;
    for (const [box, motor] of boxes) {
      box.checked = chosen.has(motor);
      box.disabled = chosen.size >= 3 && !box.checked;
    }
  }
  byId('clear').onclick = () => {
    chosen.clear();
    updateTray();
  };
  byId('compare').onclick = () => details([...chosen]);

  for (const block of document.querySelectorAll('.likor-catalog')) {
    const products = block.querySelector('.products');
    if (!products) continue;
    const cards = [...products.querySelectorAll('.motor[data-motor-id]')].filter(motorOf);
    const sort = block.querySelector('.sort');
    sort?.addEventListener('change', () => {
      const key = sort.value === 'peak' ? 'peakThrust' : sort.value;
      cards.sort((a, b) => {
        const left = motorOf(a)[key];
        const right = motorOf(b)[key];
        let order;
        if (key === 'model') order = left.localeCompare(right, 'en', { sensitivity: 'base' });
        else if (left == null || right == null) order = Number(left == null) - Number(right == null);
        else order = key === 'peakThrust' ? right - left : left - right;
        return order || Number(a.dataset.order) - Number(b.dataset.order);
      });
      products.append(...cards);
    });
    const views = block.querySelectorAll('button[data-view]');
    for (const view of views) {
      view.onclick = () => {
        for (const item of views) item.setAttribute('aria-pressed', String(item === view));
        block.querySelector('.results').classList.toggle('rows', view.dataset.view === 'list');
      };
    }
    for (const card of cards) {
      const motor = motorOf(card);
      for (const btn of card.querySelectorAll('.visual > button, .specLink')) {
        btn.onclick = () => details([motor], block);
      }
      const box = card.querySelector('.actions input[type="checkbox"]');
      if (!box) continue;
      boxes.set(box, motor);
      box.onchange = () => {
        if (!box.checked) chosen.delete(motor);
        else if (chosen.size < 3) chosen.add(motor);
        updateTray();
      };
    }
  }
  updateTray();

  for (const block of document.querySelectorAll('.likor-hero .showcase')) {
    const slides = [...block.querySelectorAll('.drawing img[data-motor-id]')].filter(motorOf);
    if (!slides.length) continue;
    let index = 0;
    const pad = n => String(n).padStart(2, '0');
    function rotate(delta) {
      index = (index + delta + slides.length) % slides.length;
      slides.forEach((img, i) => { img.hidden = i !== index; });
      const m = motorOf(slides[index]);
      block.querySelector('.heroKV').textContent = number(m.kv, 'KV');
      block.querySelector('.heroBattery').textContent = m.battery ? `${m.battery} LiPo` : '—';
      block.querySelector('.heroDetail span').textContent = `${m.model} Series`;
      block.querySelector('.number').textContent = `${pad(index + 1)} / ${pad(slides.length)}`;
    }
    block.querySelector('.prev')?.addEventListener('click', () => rotate(-1));
    block.querySelector('.next')?.addEventListener('click', () => rotate(1));
    block.querySelector('.heroDetail').onclick = () => details([motorOf(slides[index])], block);
  }
})();
