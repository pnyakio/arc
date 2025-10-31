<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>ARC — Ann's Retreat Center</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body class="landing-page">

  <nav class="navbar">
    <div class="wrap">
      <a href="index.php" class="nav-logo">ARC</a>
      <div class="nav-links">
        <a href="#about" class="btn btn-black">About</a>
        <a href="#features" class="btn">Features</a>
        <a href="client/client-login.php" class="btn">Client Portal</a>
      </div>
    </div>
  </nav>

  <header class="hero" style="background-image:url('assets/images/landing-bg.svg')">
    <div class="hero-inner">
      <h1 class="logo">ARC</h1>
      <p class="tag">Your Retreat, Simplified.</p>
      <div class="hero-cta">
        <a class="btn" href="client/client-login.php">Client Login</a>
        <a class="btn" href="client/client-register.php">Register</a>
      </div>
    </div>
  </header>

  <main class="wrap">
    <section id="about" class="card">
      <h2>About ARC</h2>
      <p>ARC simplifies retreat management. Effortless booking, seamless transport, and powerful admin tools for a perfect retreat experience.</p>
    </section>

    <section id="features" class="features-section">
      <h2>Key Features</h2>
      <div class="features-grid">
        <div class="feature-item">
          <div class="feature-icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/><path d="m9 16 2 2 4-4"/></svg>
          </div>
          <h3>Effortless Booking</h3>
          <p>Intuitive booking for facilities and transport.</p>
        </div>
        <div class="feature-item">
          <div class="feature-icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
          </div>
          <h3>Admin Dashboard</h3>
          <p>Centralized management for all operations.</p>
        </div>
        <div class="feature-item">
          <div class="feature-icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/><line x1="16" x2="8" y1="13" y2="13"/><line x1="16" x2="8" y1="17" y2="17"/><line x1="10" x2="8" y1="9" y2="9"/></svg>
          </div>
          <h3>Clear Reporting</h3>
          <p>Detailed reports for informed decision-making.</p>
        </div>
      </div>
    </section>
  </main>

  <footer class="footer">
    <p>© <?= date('Y') ?> ARC — Ann's Retreat Center</p>
  </footer>

</body>
</html>
