(() => {
  const toggle = document.getElementById('toggle');
  const menu = document.getElementById('site-menus');
  function navigation(open) {
    menu.classList.toggle('open', open);
    toggle.setAttribute('aria-expanded', String(open));
  }
  toggle?.addEventListener('click', () => navigation(!menu.classList.contains('open')));
  menu?.addEventListener('click', () => navigation(false));
  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    const dialog = document.querySelector('#motorVideo[open], #panel[open]');
    if (dialog) {
      event.preventDefault();
      dialog.close();
    } else if (menu?.classList.contains('open')) {
      navigation(false);
      toggle.focus();
    }
  });

  for (const dialog of document.querySelectorAll('#motorVideo, #panel')) {
    dialog.querySelector('[data-dismiss]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', (event) => {
      if (event.target !== dialog) return;
      const rect = dialog.getBoundingClientRect();
      if (event.clientX < rect.left || event.clientX > rect.right ||
          event.clientY < rect.top || event.clientY > rect.bottom) dialog.close();
    });
  }
})();
