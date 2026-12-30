(() => {
  const dialog = document.getElementById('motorVideo');
  if (!dialog) return;
  const player = dialog.querySelector('#videoPlayer');
  dialog.addEventListener('close', () => player.replaceChildren());
  for (const button of document.querySelectorAll('button[data-video-id]')) {
    const id = button.dataset.videoId;
    if (!/^[\w-]{11}$/.test(id)) {
      button.hidden = true;
      continue;
    }
    button.addEventListener('click', () => {
      const title = button.getAttribute('aria-label');
      dialog.querySelector('#videoTitle').textContent = title;
      const frame = document.createElement('iframe');
      frame.title = title;
      frame.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
      frame.allowFullscreen = true;
      frame.referrerPolicy = 'strict-origin-when-cross-origin';
      frame.src = `https://www.youtube-nocookie.com/embed/${id}?autoplay=1&playsinline=1&rel=0`;
      player.classList.toggle('wide-video', button.dataset.short !== '1');
      player.replaceChildren(frame);
      dialog.showModal();
    });
  }
})();
