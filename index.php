<?php
require __DIR__ . '/includes/boot.php';
require __DIR__ . '/includes/layout.php';
if (!empty($_SESSION['uid'])) { header('Location: game.php'); exit; }
head('OnlineLifeSim | A Second Life'); ?>
<header class="nav landing-nav" id="page-top">
  <b class="brand">OnlineLifeSim</b>
  <nav class="landing-links" aria-label="Page sections">
    <a href="#how-it-works">How it works</a>
    <a href="#life-options">Life options</a>
  </nav>
  <div class="nav-actions"><a class="nav-signin" href="auth.php?mode=login">Sign in</a><?php theme_toggle(); ?></div>
</header>
<main class="wrap landing-wrap">
  <section class="hero">
    <h1>One click. One year of life.</h1>
    <div class="hero-footer">
      <p>Start as a baby, go to school, build a career, fall in love, and grow your wealth. Then pass your story on to the next generation.</p>
      <a class="btn big" href="auth.php">Create an account</a>
    </div>
  </section>
  <h2 id="how-it-works">How it works</h2>
  <ol class="steps">
    <li><b>Create a sim</b><p>Each account has three separate life slots.</p></li>
    <li><b>Advance a year</b><p>Age, income, bills, and the people around you all change.</p></li>
    <li><b>Make choices</b><p>Your decisions shape your stats, traits, personality, skills, and hobbies.</p></li>
    <li><b>Shape your life</b><p>Explore activities, work and education, assets, savings, and relationships at your own pace.</p></li>
  </ol>
  <h2 id="life-options">Build a life your way</h2>
  <ul class="offerings">
    <li><h3>Relationships and family</h3><p>Make friends, date, propose, marry, raise children, or divorce the people in your life.</p></li>
    <li><h3>Education and career</h3><p>Go to school or college, earn a master's degree, and choose from 18 careers with promotions and retirement.</p></li>
    <li><h3>Assets and business</h3><p>Buy a home, vehicles, businesses, jewelry, and pets with cash or financing.</p></li>
    <li><h3>Money and investing</h3><p>Manage savings, time deposits, loans, stocks, gold, and cryptocurrency.</p></li>
  </ul>
</main>
<footer class="landing-footer">
  <span>OnlineLifeSim</span>
  <a href="#page-top">Back to top</a>
</footer>
</body></html>
