<?php
function head(string $title): void { ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title) ?></title><script>try{if(localStorage.getItem('lifesim-theme')==='dark')document.documentElement.dataset.theme='dark'}catch(error){console.error('Could not read the saved theme preference.',error)}</script><link rel="stylesheet" href="assets/style.css?v=<?= filemtime(__DIR__ . '/../assets/style.css') ?>"></head><body>
<?php }
function theme_toggle(): void { ?>
<button class="theme-toggle" id="theme-toggle" type="button" aria-pressed="false">Dark mode</button>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const toggle = document.getElementById('theme-toggle');
  if (!toggle) return;
  const update = () => {
    const dark = document.documentElement.dataset.theme === 'dark';
    toggle.textContent = dark ? 'Light mode' : 'Dark mode';
    toggle.setAttribute('aria-pressed', String(dark));
  };
  update();
  toggle.addEventListener('click', () => {
    const mode = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
    document.documentElement.dataset.theme = mode;
    try { localStorage.setItem('lifesim-theme', mode); }
    catch (error) { console.error('Could not save the theme preference.', error); }
    update();
  });
});
</script>
<?php }
