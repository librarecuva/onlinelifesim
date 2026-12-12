<?php
require __DIR__ . '/includes/boot.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/data.php';
if (empty($_SESSION['uid'])) { header('Location: auth.php?mode=login'); exit; }
head('OnlineLifeSim | Game'); ?>
<header class="nav"><b class="brand">OnlineLifeSim</b>
  <div class="nav-actions"><button class="btn ghost" id="home">My lives</button> <?= e($_SESSION['username']) ?> · <a href="auth.php?logout=<?= e($_SESSION['csrf']) ?>">Sign out</a><?php theme_toggle(); ?></div></header>
<main class="wrap" id="app" aria-busy="true">Loading...</main>
<div id="toast" role="status"></div>
<nav class="game-nav" id="game-nav" aria-label="Game categories" hidden>
  <button type="button" data-tab="activity" aria-pressed="true">
    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M20.8 4.7a5.5 5.5 0 0 0-7.8 0L12 5.8l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.4 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"/></svg>
    <span>Activity</span>
  </button>
  <button type="button" data-tab="work" aria-pressed="false">
    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="3" y="7" width="18" height="14" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 12h18M10 12v2h4v-2"/></svg>
    <span>Work &amp; school</span>
  </button>
  <button type="button" data-tab="assets" aria-pressed="false">
    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-6v-7h-4v7H4a1 1 0 0 1-1-1z"/></svg>
    <span>Assets</span>
  </button>
  <button type="button" data-tab="savings" aria-pressed="false">
    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="3" y="5" width="18" height="15" rx="2"/><path d="M3 9h18M16 14h2"/></svg>
    <span>Savings</span>
  </button>
  <button type="button" data-tab="relations" aria-pressed="false">
    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="9" cy="8" r="3"/><circle cx="17" cy="9" r="2.5"/><path d="M3 20v-1a6 6 0 0 1 12 0v1M15 15a5 5 0 0 1 6 5"/></svg>
    <span>Relationships</span>
  </button>
</nav>
<dialog class="confirm-dialog" id="action-confirmation" aria-labelledby="confirm-title" aria-describedby="confirm-description"><div id="confirm-content"></div></dialog>
<dialog class="stats-dialog" id="stats-dialog" aria-labelledby="stats-title"><div id="stats-content"></div></dialog>
<dialog class="event-dialog" id="event-dialog" aria-labelledby="event-title" aria-describedby="event-question"><div id="event-content"></div></dialog>
<dialog class="event-dialog event-result-dialog" id="event-result-dialog" aria-labelledby="event-result-title" aria-describedby="event-result-outcome"><div id="event-result-content"></div></dialog>
<script>const CSRF = <?= json_encode($_SESSION['csrf']) ?>, CITIES = <?= json_encode(CITIES) ?>, IDR_PER_USD = <?= IDR_PER_USD ?>;</script>
<script src="assets/app.js?v=<?= filemtime(__DIR__ . '/assets/app.js') ?>"></script></body></html>
