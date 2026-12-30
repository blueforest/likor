(() => {
  for (const link of document.querySelectorAll('.likor-applications a[data-project]')) {
    link.addEventListener('click', () => {
      if (link.target === '_blank' || !link.hash || link.origin !== location.origin || link.pathname !== location.pathname) return;
      const form = document.getElementById(link.hash.slice(1))?.querySelector('form.inquiry');
      form?.dispatchEvent(new CustomEvent('likor:prefill', { detail: { project: link.dataset.project } }));
    });
  }
})();
