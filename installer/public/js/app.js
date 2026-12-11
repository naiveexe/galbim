document.getElementById('themeToggle')?.addEventListener('click', () => {
  const html = document.documentElement;
  html.dataset.theme = html.dataset.theme === 'light' ? 'dark' : 'light';
  try { localStorage.setItem('theme', html.dataset.theme); } catch (e) {}
});
