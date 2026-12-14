<?php

session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/app/includes/activity.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}


function handleLoginAttempt(PDO $pdo, string $username, string $password): array {
    $username = trim($username);
    $password = trim($password);

    if ($username === '' || $password === '') {
        return [
            'type'    => 'error',
            'message' => 'Username and password are both required.',
        ];
    }

    $stmt = $pdo->prepare('SELECT id, username, password_hash, role, verification_status FROM users WHERE username = :username');
    $stmt->execute(['username' => $username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {

        $_SESSION['user_id']  = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role']     = $user['role'];
        log_activity('login', 'Signed in as ' . $user['role'], ['id' => $user['id'], 'username' => $user['username'], 'role' => $user['role']]);

        return [
            'type'       => 'success',
            'message'    => 'Login successful — redirecting…',
            'redirect'   => 'dashboard.php',
        ];
    }

    log_activity('login_failed', 'Failed sign-in for username "' . substr($username, 0, 50) . '"' . ($user ? ' (wrong password)' : ' (no such user)'),
                 $user ? ['id' => $user['id'], 'username' => $user['username'], 'role' => $user['role']] : ['username' => substr($username, 0, 50)]);
    return [
        'type'    => 'error',
        'message' => 'Invalid username or password.',
    ];
}


$result = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usernameInput = $_POST['username'] ?? '';
    $passwordInput = $_POST['password'] ?? '';
    $result = handleLoginAttempt($pdo, $usernameInput, $passwordInput);

    if ($result['type'] === 'success' && isset($result['redirect'])) {
        header('Location: ' . $result['redirect']);
        exit;
    }
} else {
    $usernameInput = '';
    $passwordInput = '';
}

$justRegistered = isset($_GET['registered']) && $_GET['registered'] === '1';
$pendingVerification = isset($_GET['pending_verification']) && $_GET['pending_verification'] === '1';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Login — Garbage Collection Scheduling w/ GPS Tracking &amp; Email Notification</title>
<style>
  :root {
    --pine-900: #0e2b23;
    --pine-700: #1c4f40;
    --green-500: #2f9e6b;
    --green-400: #3fbb82;
    --sand-50:  #faf8f3;
    --sand-100: #f3efe4;
    --sand-200: #e8e1cf;
    --ink-900: #1a2420;
    --ink-600: #4c5750;
    --red-500: #c0392b;
    --red-100: #fbe9e7;
    --info-500: #3457d5;
    --info-100: #eaefff;
    --green-100: #e5f6ee;
    --line: #dfe3da;
    --radius: 10px;
    --font-display: "Iowan Old Style", "Palatino Linotype", Georgia, serif;
    --font-body: -apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
  }
  * { box-sizing: border-box; }
  html, body { height: 100%; }
  body {
    margin: 0;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    font-family: var(--font-body);
    color: var(--ink-900);
    padding: 24px;
    position: relative;
    overflow: hidden;
    background: linear-gradient(160deg, var(--pine-900) 0%, var(--pine-700) 38%, var(--green-500) 100%);
    background-size: 220% 220%;
    animation: gradientDrift 16s ease infinite;
  }
  @keyframes gradientDrift {
    0%   { background-position: 0% 30%; }
    50%  { background-position: 100% 70%; }
    100% { background-position: 0% 30%; }
  }

  .bg-blob {
    position: absolute;
    border-radius: 50%;
    filter: blur(60px);
    opacity: 0.55;
    pointer-events: none;
    z-index: 0;
  }
  .bg-blob.one {
    width: 420px; height: 420px;
    top: -120px; left: -100px;
    background: radial-gradient(circle, var(--green-400), transparent 70%);
    animation: floatSlow 14s ease-in-out infinite;
  }
  .bg-blob.two {
    width: 380px; height: 380px;
    bottom: -140px; right: -80px;
    background: radial-gradient(circle, rgba(255,255,255,0.25), transparent 70%);
    animation: floatSlow 18s ease-in-out infinite reverse;
  }
  .bg-blob.three {
    width: 260px; height: 260px;
    top: 55%; left: 8%;
    background: radial-gradient(circle, rgba(63,187,130,0.35), transparent 70%);
    animation: floatSlow 20s ease-in-out infinite;
  }
  @keyframes floatSlow {
    0%, 100% { transform: translate(0, 0) scale(1); }
    50% { transform: translate(30px, -25px) scale(1.08); }
  }

  .bg-pattern {
    position: absolute;
    inset: 0;
    background-image: radial-gradient(rgba(255,255,255,0.08) 1px, transparent 1px);
    background-size: 26px 26px;
    z-index: 0;
    pointer-events: none;
  }

  .login-card {
    position: relative;
    z-index: 1;
    width: 100%;
    max-width: 400px;
    background: rgba(255,255,255,0.97);
    backdrop-filter: blur(6px);
    border: 1px solid rgba(255,255,255,0.6);
    border-radius: 16px;
    padding: 34px 30px;
    box-shadow: 0 20px 50px rgba(6,20,16,0.35);
    animation: cardIn .5s ease;
  }
  @keyframes cardIn {
    from { opacity: 0; transform: translateY(14px) scale(0.98); }
    to   { opacity: 1; transform: translateY(0) scale(1); }
  }
  .brand { display: flex; align-items: center; gap: 10px; margin-bottom: 18px; }
  .brand .mark {
    width: 34px; height: 34px; border-radius: 9px;
    background: linear-gradient(135deg, var(--green-400), var(--green-500));
    display: flex; align-items: center; justify-content: center;
    font-weight: 700; color: var(--pine-900); font-size: 0.95rem;
  }
  .brand .name { font-family: var(--font-display); font-size: 1.05rem; color: var(--pine-900); }

  h1 { font-family: var(--font-display); font-size: 1.35rem; margin: 0 0 4px; color: var(--pine-900); }
  .sub { font-size: 0.86rem; color: var(--ink-600); margin: 0 0 22px; }

  .field { margin-bottom: 16px; }
  .field label { display: block; font-size: 0.83rem; font-weight: 600; margin-bottom: 6px; }
  .field input {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid var(--line);
    border-radius: 7px;
    font-size: 0.92rem;
    background: var(--sand-50);
  }
  .field input:focus { outline: 2px solid var(--green-500); outline-offset: 1px; background: #fff; }

  .password-wrap { position: relative; }
  .password-wrap input { padding-right: 68px; }
  .password-wrap .toggle-visibility {
    position: absolute;
    right: 6px;
    top: 50%;
    transform: translateY(-50%);
    border: none;
    background: transparent;
    color: var(--green-500);
    font-size: 0.76rem;
    font-weight: 600;
    cursor: pointer;
    padding: 5px 8px;
  }
  .password-wrap .toggle-visibility:hover { text-decoration: underline; }

  button#loginBtn {
    width: 100%;
    padding: 11px;
    border: none;
    border-radius: 7px;
    background: var(--green-500);
    color: #fff;
    font-size: 0.94rem;
    font-weight: 600;
    cursor: pointer;
  }
  button#loginBtn:hover { filter: brightness(1.05); }

  .demo-note {
    margin-top: 18px;
    font-size: 0.74rem;
    color: var(--ink-600);
    background: var(--sand-100);
    border: 1px solid var(--sand-200);
    border-radius: 8px;
    padding: 9px 11px;
  }
  .demo-note code {
    background: #fff;
    border: 1px solid var(--sand-200);
    padding: 1px 5px;
    border-radius: 4px;
  }

  .register-link {
    margin-top: 16px;
    text-align: center;
    font-size: 0.85rem;
    color: var(--ink-600);
  }
  .register-link a { color: var(--green-500); font-weight: 600; text-decoration: none; }
  .register-link a:hover { text-decoration: underline; }

  .field input:disabled {
    background: var(--sand-200);
    color: var(--ink-600);
    cursor: not-allowed;
    opacity: 0.75;
  }
  button#loginBtn:disabled { background: #9aa5c4; cursor: not-allowed; }

  #passwordHint {
    display: none;
    font-size: 0.74rem;
    color: var(--info-500);
    background: var(--info-100);
    border-radius: 6px;
    padding: 6px 9px;
    margin-top: 6px;
  }
  #passwordHint.show { display: block; }

  #toastStack {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 9999;
    display: flex;
    flex-direction: column;
    gap: 10px;
  }
  .toast {
    min-width: 260px;
    max-width: 340px;
    background: #fff;
    border-radius: 10px;
    padding: 12px 14px;
    box-shadow: 0 10px 30px rgba(14,43,35,0.25);
    display: flex;
    align-items: flex-start;
    gap: 10px;
    font-size: 0.85rem;
    border-left: 4px solid var(--green-500);
    animation: toastIn .3s ease forwards;
  }
  .toast.hide { animation: toastOut .3s ease forwards; }
  @keyframes toastIn {
    from { opacity: 0; transform: translateX(30px); }
    to   { opacity: 1; transform: translateX(0); }
  }
  @keyframes toastOut {
    from { opacity: 1; transform: translateX(0); }
    to   { opacity: 0; transform: translateX(30px); }
  }
  .toast.error   { border-left-color: var(--red-500); }
  .toast.info    { border-left-color: var(--info-500); }
  .toast.success { border-left-color: var(--green-500); }
  .toast .toast-icon { font-size: 1.05rem; line-height: 1; margin-top: 1px; }
  .toast .toast-text { flex: 1; color: var(--ink-900); line-height: 1.4; }
  .toast .toast-close {
    border: none; background: transparent; cursor: pointer;
    color: var(--ink-600); font-size: 0.9rem; line-height: 1; padding: 0 2px;
  }

  #loadingOverlay {
    position: fixed;
    inset: 0;
    background: rgba(14,43,35,0.55);
    backdrop-filter: blur(2px);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 9998;
  }
  #loadingOverlay.show { display: flex; }
  .spinner-box {
    background: #fff;
    border-radius: 14px;
    padding: 26px 34px;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 12px;
    box-shadow: 0 20px 50px rgba(0,0,0,0.3);
  }
  .spinner {
    width: 34px; height: 34px;
    border: 3px solid var(--sand-200);
    border-top-color: var(--green-500);
    border-radius: 50%;
    animation: spin .8s linear infinite;
  }
  @keyframes spin { to { transform: rotate(360deg); } }
  .spinner-box span { font-size: 0.85rem; color: var(--ink-600); font-weight: 600; }
</style>
</head>
<body>

<div class="bg-pattern"></div>
<div class="bg-blob one"></div>
<div class="bg-blob two"></div>
<div class="bg-blob three"></div>

<div id="toastStack"></div>

<div id="loadingOverlay">
  <div class="spinner-box">
    <div class="spinner"></div>
    <span>Signing you in…</span>
  </div>
</div>

<div class="login-card">
  <div class="brand">
    <div class="mark">EC</div>
    <div class="name">EcoCollect Scheduling</div>
  </div>

  <h1>Sign in</h1>
  <p class="sub">Garbage Collection Scheduling w/ GPS Tracking &amp; Email Notification</p>

  <form
    method="POST"
    action=""
    novalidate
    id="loginForm"
    data-just-registered="<?php echo $justRegistered ? '1' : '0'; ?>"
    data-pending-verification="<?php echo $pendingVerification ? '1' : '0'; ?>"
    data-server-result-type="<?php echo $result !== null ? htmlspecialchars($result['type'], ENT_QUOTES, 'UTF-8') : ''; ?>"
    data-server-result-message="<?php echo $result !== null ? htmlspecialchars($result['message'], ENT_QUOTES, 'UTF-8') : ''; ?>"
  >

    <div class="field">
      <label for="username">Username</label>
      <input
        type="text"
        id="username"
        name="username"
        autocomplete="username"
        value="<?php echo htmlspecialchars($usernameInput, ENT_QUOTES, 'UTF-8'); ?>"
        placeholder="e.g. juan"
      />
    </div>

    <div class="field">
      <label for="password">Password</label>
      <div class="password-wrap">
        <input
          type="password"
          id="password"
          name="password"
          autocomplete="current-password"
          placeholder="••••••••"
        />
        <button type="button" class="toggle-visibility" data-target="password">Show</button>
      </div>
      <div id="passwordHint">Password must be at least 6 characters. Pressing <strong>Enter</strong> here also logs in.</div>
    </div>

    <button type="submit" id="loginBtn">Login</button>
  </form>

  <p class="register-link">Don't have an account? <a href="register.php">Create one</a></p>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
const loginForm = document.getElementById('loginForm');
const loginBtn = document.getElementById('loginBtn');
const usernameField = document.getElementById('username');
const passwordField = document.getElementById('password');
const passwordHint = document.getElementById('passwordHint');
const toastStack = document.getElementById('toastStack');
const loadingOverlay = document.getElementById('loadingOverlay');

 
const TOAST_ICONS = { success: '✅', error: '⚠️', info: 'ℹ️' };

function showToast(message, type = 'info', duration = 4000) {
  const toast = document.createElement('div');
  toast.className = 'toast ' + type;
  toast.innerHTML = `
    <span class="toast-icon">${TOAST_ICONS[type] || 'ℹ️'}</span>
    <span class="toast-text"></span>
    <button type="button" class="toast-close" aria-label="Dismiss">✕</button>
  `;
  toast.querySelector('.toast-text').textContent = message;
  toastStack.appendChild(toast);

  const remove = () => {
    toast.classList.add('hide');
    setTimeout(() => toast.remove(), 280);
  };
  toast.querySelector('.toast-close').addEventListener('click', remove);
  setTimeout(remove, duration);
}

function fieldsAreFilled() {
  const username = usernameField.value.trim();
  const password = passwordField.value.trim();
  return username !== '' && password !== '';
}

let realSubmitPending = false;

function attemptLogin() {
  if (!fieldsAreFilled()) {
    showToast('Username and password are both required.', 'error');
    return;
  }

  showToast('Validating credentials…', 'info', 2500);

  loginBtn.disabled = true;
  loadingOverlay.classList.add('show');

  setTimeout(() => {
    submitForReal();
  }, 600);
}

function submitForReal() {
  realSubmitPending = true;
  loginForm.submit();
}

loginForm.addEventListener('submit', (event) => {
  if (realSubmitPending) {
    return;
  }
  event.preventDefault();
  attemptLogin();
});

passwordField.addEventListener('focus', () => {
  passwordHint.classList.add('show');
});
passwordField.addEventListener('blur', () => {
  passwordHint.classList.remove('show');
});

document.querySelectorAll('.toggle-visibility').forEach((btn) => {
  btn.addEventListener('click', () => {
    const targetId = btn.dataset.target;
    const input = document.getElementById(targetId);
    const isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';
    btn.textContent = isHidden ? 'Hide' : 'Show';
  });
});

 
window.addEventListener('DOMContentLoaded', () => {
  loadingOverlay.classList.remove('show');
  loginBtn.disabled = false;

  const justRegistered = loginForm.dataset.justRegistered === '1';
  const pendingVerification = loginForm.dataset.pendingVerification === '1';
  const resultType = loginForm.dataset.serverResultType;
  const resultMessage = loginForm.dataset.serverResultMessage;

  if (justRegistered) {
    Swal.fire({
      icon: 'success',
      title: 'Account created!',
      text: 'You can sign in now.',
      confirmButtonColor: '#2f9e6b',
    });
  } else if (pendingVerification) {
    Swal.fire({
      icon: 'info',
      title: 'Verification pending',
      text: "Your account was created and is pending admin verification. You'll be able to log in once approved.",
      confirmButtonColor: '#3457d5',
    });
  } else if (resultType === 'success') {
    Swal.fire({
      icon: 'success',
      title: 'Welcome back!',
      text: resultMessage || 'Login successful.',
      timer: 1200,
      showConfirmButton: false,
    });
  } else if (resultType === 'error') {
    Swal.fire({
      icon: 'error',
      title: 'Login failed',
      text: resultMessage || 'Invalid username or password.',
      confirmButtonColor: '#c0392b',
    });
    showToast(resultMessage || 'Login failed.', 'error');
  }
});
</script>

</body>
</html>
