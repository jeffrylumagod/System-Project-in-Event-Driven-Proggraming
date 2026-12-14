<?php
 

session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Dashboard — EcoCollect Scheduling</title>
<style>
  :root {
    --pine-900: #0e2b23;
    --green-500: #2f9e6b;
    --green-400: #3fbb82;
    --sand-50:  #faf8f3;
    --ink-900: #1a2420;
    --ink-600: #4c5750;
    --line: #dfe3da;
    --font-display: "Iowan Old Style", "Palatino Linotype", Georgia, serif;
    --font-body: -apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
  }
  * { box-sizing: border-box; }
  body {
    margin: 0;
    min-height: 100vh;
    font-family: var(--font-body);
    background: var(--sand-50);
    color: var(--ink-900);
    padding: 32px 24px;
  }
  .topbar {
    max-width: 720px;
    margin: 0 auto 24px;
    display: flex;
    align-items: center;
    justify-content: space-between;
  }
  .brand { display: flex; align-items: center; gap: 10px; }
  .brand .mark {
    width: 34px; height: 34px; border-radius: 9px;
    background: linear-gradient(135deg, var(--green-400), var(--green-500));
    display: flex; align-items: center; justify-content: center;
    font-weight: 700; color: var(--pine-900); font-size: 0.95rem;
  }
  .brand .name { font-family: var(--font-display); font-size: 1.05rem; color: var(--pine-900); }
  a.logout {
    font-size: 0.85rem;
    color: var(--ink-600);
    text-decoration: none;
    border: 1px solid var(--line);
    padding: 6px 12px;
    border-radius: 7px;
  }
  a.logout:hover { background: #fff; }
  .card {
    max-width: 720px;
    margin: 0 auto;
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 16px;
    padding: 30px;
  }
  h1 { font-family: var(--font-display); color: var(--pine-900); margin-top: 0; }
</style>
</head>
<body>
  <div class="topbar">
    <div class="brand">
      <div class="mark">EC</div>
      <div class="name">EcoCollect Scheduling</div>
    </div>
    <div style="display:flex;gap:10px;align-items:center;">
      <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
      <?php endif; ?>
      <a class="logout" href="logout.php">Log out</a>
    </div>
  </div>

  <div class="card">
    <h1>Welcome, <?php echo htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8'); ?> 👋</h1>
    <p>You're signed in. This is where garbage collection scheduling, GPS tracking, and email notification features will live.</p>
    <p style="color:var(--ink-600);font-size:0.85rem;">Role: <?php echo htmlspecialchars($_SESSION['role'], ENT_QUOTES, 'UTF-8'); ?></p>
  </div>
</body>
</html>
