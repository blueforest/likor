(() => {
  for (const form of document.querySelectorAll('form.inquiry')) {
    const fields = form.elements;
    const details = fields.namedItem('details');
    const ids = fields.namedItem('motor_ids');
    const status = form.querySelector('.form-status');
    const button = form.querySelector('[type="submit"]');
    const label = button.querySelector('span');
    const original = label.textContent;

    form.addEventListener('likor:prefill', ({ detail }) => {
      const lines = [];
      const selected = new Set(ids.value.split(',').filter(Boolean));
      const names = [];
      for (const motor of detail.motors || []) {
        selected.add(String(motor.id));
        if (!details.value.includes(motor.label) && !names.includes(motor.label)) names.push(motor.label);
      }
      if (names.length) lines.push(`Motors: ${names.join(', ')}`);
      if (detail.project && !details.value.includes(`Application: ${detail.project}`)) {
        lines.push(`Application: ${detail.project}`);
      }
      const next = [...lines, details.value].join('\n');
      if (next.length > details.maxLength || selected.size > 50) {
        status.textContent = 'Please shorten your message or selection before adding more items.';
        return;
      }
      ids.value = [...selected].join(',');
      details.value = next;
      details.dispatchEvent(new Event('input', { bubbles: true }));
    });

    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      if (button.disabled || !form.reportValidity()) return;
      button.disabled = true;
      label.textContent = 'Submitting…';
      form.setAttribute('aria-busy', 'true');
      status.textContent = '';
      const data = new FormData(form);
      const source = new URL(location.href);
      for (const key of [...source.searchParams.keys()]) {
        if (!['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'gclid'].includes(key)) {
          source.searchParams.delete(key);
        }
      }
      source.hash = '';
      data.set('source_url', source.href);
      const controller = new AbortController();
      const timeout = setTimeout(() => controller.abort(), 30000);
      try {
        // The WordPress hidden input named "action" shadows form.action.
        const response = await fetch(form.getAttribute('action'), {
          method: 'POST', credentials: 'same-origin', body: data, signal: controller.signal,
        });
        const result = await response.json();
        if (!response.ok || !result.success || !result.data?.redirect) {
          status.textContent = result.data?.message || 'Unable to save your inquiry. Please try again.';
          return;
        }
        const target = new URL(result.data.redirect, location.href);
        if (target.origin !== location.origin) throw new Error('Invalid redirect');
        // No customer fields in storage, the URL or the tracking event.
        if (result.data.conversion) {
          try {
            sessionStorage.setItem('likor:receipt', JSON.stringify({
              id: result.data.conversion, path: target.pathname, expires: Date.now() + 60000,
            }));
          } catch { /* Storage is optional; never prevent a successful redirect. */ }
        }
        form.reset();
        location.assign(target.href);
      } catch {
        status.textContent = 'Unable to confirm submission. Please check your connection and try again.';
      } finally {
        clearTimeout(timeout);
        if (status.textContent) {
          form.removeAttribute('aria-busy');
          label.textContent = original;
          button.disabled = false;
        }
      }
    });
    window.addEventListener('pageshow', (event) => {
      if (event.persisted) {
        form.removeAttribute('aria-busy');
        label.textContent = original;
        button.disabled = false;
      }
    });
  }
})();
