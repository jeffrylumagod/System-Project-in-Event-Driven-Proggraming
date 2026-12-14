<?php

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/password_rules.php';
require_once __DIR__ . '/app/includes/activity.php';
require_once __DIR__ . '/app/includes/functions.php';
$areas = q('SELECT id, name FROM areas ORDER BY name')->fetchAll();

$errors = [];
$usernameInput = '';
$emailInput = '';
$fullNameInput = '';
$phoneInput = '';
$areaInput = 0;
$roleInput = 'resident';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usernameInput = trim($_POST['username'] ?? '');
    $emailInput    = trim($_POST['email'] ?? '');
    $password      = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirmPassword'] ?? '';
    $roleInput     = $_POST['account_type'] ?? 'resident';
    $fullNameInput = trim($_POST['full_name'] ?? '');
    $phoneInput    = trim($_POST['phone'] ?? '');
    $areaInput     = (int)($_POST['area_id'] ?? 0);

    if (!in_array($roleInput, ['resident', 'barangay_official', 'barangay_staff', 'driver'], true)) {
        $errors[] = 'Please select a valid account type.';
        $roleInput = 'resident';
    }

    if (strlen($fullNameInput) > 100) {
        $errors[] = 'Full name must be 100 characters or fewer.';
    }
    if ($roleInput === 'driver' && $fullNameInput === '') {
        $errors[] = 'Full name is required for drivers.';
    }
    if ($phoneInput !== '' && !preg_match('/^[0-9+()\-\s]{7,30}$/', $phoneInput)) {
        $errors[] = 'Please enter a valid phone number.';
    }
    if ($roleInput === 'driver' && $phoneInput === '') {
        $errors[] = 'Phone number is required for drivers.';
    }

    if ($roleInput === 'barangay_staff') {
        if ($fullNameInput === '') $errors[] = 'Full name is required for barangay staff.';
        if (!$areaInput || !in_array($areaInput, array_map('intval', array_column($areas, 'id')), true)) $errors[] = 'Please choose your barangay.';
    }

    if ($usernameInput === '') {
        $errors[] = 'Username is required.';
    } elseif (strlen($usernameInput) < 3) {
        $errors[] = 'Username must be at least 3 characters.';
    } elseif (!preg_match('/^[A-Za-z0-9_]+$/', $usernameInput)) {
        $errors[] = 'Username can only contain letters, numbers, and underscores.';
    }

    if ($emailInput === '') {
        $errors[] = 'Email is required.';
    } elseif (!filter_var($emailInput, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if ($password === '' || $confirmPassword === '') {
        $errors[] = 'Password and confirm password are both required.';
    } elseif ($password !== $confirmPassword) {
        $errors[] = 'Password and confirm password do not match.';
    } else {
        $strength = validatePasswordStrength($password, $usernameInput);
        if (!$strength['isStrong']) {
            foreach ($strength['failures'] as $f) {
                $errors[] = 'Password requirement not met: ' . $f;
            }
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE username = :username');
        $stmt->execute(['username' => $usernameInput]);
        if ($stmt->fetch()) {
            $errors[] = 'That username is already taken.';
        }

        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email');
        $stmt->execute(['email' => $emailInput]);
        if ($stmt->fetch()) {
            $errors[] = 'An account with that email already exists.';
        }
    }

    if (empty($errors)) {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $verificationStatus = 'not_required';

        $stmt = $pdo->prepare(
            'INSERT INTO users (username, email, password_hash, role, verification_status, full_name, phone) VALUES (:username, :email, :password_hash, :role, :verification_status, :full_name, :phone)'
        );
        $stmt->execute([
            'username'             => $usernameInput,
            'email'                => $emailInput,
            'password_hash'        => $passwordHash,
            'role'                 => $roleInput,
            'verification_status'  => $verificationStatus,
            'full_name'            => $fullNameInput !== '' ? $fullNameInput : null,
            'phone'                => $phoneInput !== '' ? $phoneInput : null,
        ]);
        $newId = (int)$pdo->lastInsertId();
        if ($roleInput === 'barangay_staff') {
            $pdo->prepare('INSERT INTO user_settings (user_id, area_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE area_id = VALUES(area_id)')->execute([$newId, $areaInput]);
        }
        log_activity('register', 'New ' . $roleInput . ' account registered: @' . $usernameInput,
                     ['id' => $newId, 'username' => $usernameInput, 'role' => $roleInput]);

        header('Location: login.php?registered=1');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Create Account — EcoCollect Scheduling</title>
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
    --line: #dfe3da;
    --font-display: "Iowan Old Style", "Palatino Linotype", Georgia, serif;
    --font-body: -apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
  }
  * { box-sizing: border-box; }
  body {
    margin: 0;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    font-family: var(--font-body);
    background:
      radial-gradient(circle at 15% 20%, rgba(63,187,130,0.10), transparent 40%),
      radial-gradient(circle at 85% 80%, rgba(20,58,48,0.06), transparent 40%),
      var(--sand-50);
    color: var(--ink-900);
    padding: 24px;
  }
  .card {
    width: 100%;
    max-width: 520px;
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 16px;
    padding: 34px 30px;
    box-shadow: 0 6px 20px rgba(14,43,35,0.10);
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
  .sub { font-size: 0.86rem; color: var(--ink-600); margin: 0 0 20px; }

  .account-type {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
    margin-bottom: 18px;
  }
  .account-type input[type="radio"] {
    position: absolute;
    opacity: 0;
    width: 0;
    height: 0;
  }
  .account-type label {
    display: block;
    border: 1.5px solid var(--line);
    border-radius: 10px;
    padding: 12px 6px;
    text-align: center;
    cursor: pointer;
    background: var(--sand-50);
    transition: border-color .15s ease, background .15s ease;
  }
  .account-type label .at-title {
    display: block;
    font-size: 0.86rem;
    font-weight: 700;
    color: var(--pine-900);
    margin-bottom: 2px;
  }
  .account-type label .at-sub {
    display: block;
    font-size: 0.72rem;
    color: var(--ink-600);
  }
  .account-type input[type="radio"]:checked + label {
    border-color: var(--green-500);
    background: var(--green-100, #e5f6ee);
  }
  .account-type input[type="radio"]:focus-visible + label {
    outline: 2px solid var(--green-500);
    outline-offset: 1px;
  }

  .field { margin-bottom: 15px; }
  .field label { display: block; font-size: 0.83rem; font-weight: 600; margin-bottom: 6px; }
  .field input, .field select {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid var(--line);
    border-radius: 7px;
    font-size: 0.92rem;
    background: var(--sand-50);
  }
  .field input:focus, .field select:focus { outline: 2px solid var(--green-500); outline-offset: 1px; background: #fff; }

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

  #passwordStrength {
    margin-top: 8px;
    font-size: 0.76rem;
  }
  #strengthBar {
    height: 6px;
    border-radius: 4px;
    background: var(--sand-200);
    overflow: hidden;
    margin-bottom: 7px;
  }
  #strengthBarFill {
    height: 100%;
    width: 0%;
    border-radius: 4px;
    background: var(--red-500);
    transition: width .2s ease, background-color .2s ease;
  }
  ul#requirementsList {
    list-style: none;
    margin: 0;
    padding: 0;
    display: grid;
    gap: 3px;
  }
  ul#requirementsList li {
    color: var(--ink-600);
    display: flex;
    align-items: center;
    gap: 6px;
  }
  ul#requirementsList li::before {
    content: "○";
    font-size: 0.7rem;
    color: var(--ink-600);
  }
  ul#requirementsList li.met {
    color: var(--green-500);
  }
  ul#requirementsList li.met::before {
    content: "●";
    color: var(--green-500);
  }

  #matchHint {
    margin-top: 6px;
    font-size: 0.76rem;
    display: none;
  }
  #matchHint.show { display: block; }
  #matchHint.ok { color: var(--green-500); }
  #matchHint.bad { color: var(--red-500); }

  button#registerBtn {
    width: 100%;
    padding: 11px;
    border: none;
    border-radius: 7px;
    background: var(--green-500);
    color: #fff;
    font-size: 0.94rem;
    font-weight: 600;
    cursor: pointer;
    margin-top: 6px;
  }
  button#registerBtn:hover { filter: brightness(1.05); }
  button#registerBtn:disabled { background: #9aa5c4; cursor: not-allowed; }

  .alert {
    margin-bottom: 16px;
    padding: 10px 12px;
    border-radius: 7px;
    font-size: 0.85rem;
  }
  .alert.error { background: var(--red-100); color: var(--red-500); }
  .alert.info { background: var(--info-100); color: var(--info-500); }
  .alert[hidden], .field[hidden] { display: none; }
  .alert ul { margin: 4px 0 0; padding-left: 18px; }

  .footer-link {
    margin-top: 18px;
    text-align: center;
    font-size: 0.85rem;
    color: var(--ink-600);
  }
  .footer-link a { color: var(--green-500); font-weight: 600; text-decoration: none; }
  .footer-link a:hover { text-decoration: underline; }
</style>
</head>
<body>

<div class="card">
  <div class="brand">
    <div class="mark">EC</div>
    <div class="name">EcoCollect Scheduling</div>
  </div>

  <h1>Create your account</h1>
  <p class="sub">Sign up to schedule pickups, track collection GPS status, and get email notifications.</p>

  <?php if (!empty($errors)): ?>
    <div class="alert error">
      <strong>Please fix the following:</strong>
      <ul>
        <?php foreach ($errors as $error): ?>
          <li><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form method="POST" action="" novalidate id="registerForm">

    <div class="field">
      <label>I am registering as</label>
      <div class="account-type">
        <input
          type="radio"
          id="typeResident"
          name="account_type"
          value="resident"
          <?php echo ($roleInput === 'resident') ? 'checked' : ''; ?>
        />
        <label for="typeResident">
          <span class="at-title">🏠 Resident</span>
          <span class="at-sub">Request pickups &amp; get notified</span>
        </label>

        <input
          type="radio"
          id="typeOfficial"
          name="account_type"
          value="barangay_official"
          <?php echo ($roleInput === 'barangay_official') ? 'checked' : ''; ?>
        />
        <label for="typeOfficial">
          <span class="at-title">🏛️ Municipal Staff</span>
          <span class="at-sub">LGU: manage your area's pickups</span>
        </label>

        <input
          type="radio"
          id="typeBarangay"
          name="account_type"
          value="barangay_staff"
          <?php echo ($roleInput === 'barangay_staff') ? 'checked' : ''; ?>
        />
        <label for="typeBarangay">
          <span class="at-title">🏘️ Barangay Staff</span>
          <span class="at-sub">Manage your barangay's pickups</span>
        </label>

        <input
          type="radio"
          id="typeDriver"
          name="account_type"
          value="driver"
          <?php echo ($roleInput === 'driver') ? 'checked' : ''; ?>
        />
        <label for="typeDriver">
          <span class="at-title">🚛 Driver</span>
          <span class="at-sub">Collect garbage &amp; share GPS</span>
        </label>
      </div>
    </div>

    <div class="field">
      <label for="full_name">Full name <span id="nameReq" style="font-weight:400;color:var(--ink-600)">(optional)</span></label>
      <input
        type="text"
        id="full_name"
        name="full_name"
        autocomplete="name"
        maxlength="100"
        value="<?php echo htmlspecialchars($fullNameInput, ENT_QUOTES, 'UTF-8'); ?>"
        placeholder="e.g. Juan Dela Cruz"
      />
    </div>

    <div class="field" id="areaField" hidden>
      <label for="area_id">Your barangay <span style="font-weight:400;color:var(--ink-600)">(required for barangay staff)</span></label>
      <select id="area_id" name="area_id">
        <option value="">— choose your barangay —</option>
        <?php foreach ($areas as $a): ?>
          <option value="<?php echo (int)$a['id']; ?>" <?php echo ($areaInput === (int)$a['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($a['name'], ENT_QUOTES, 'UTF-8'); ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="field" id="phoneField">
      <label for="phone">Phone number <span style="font-weight:400;color:var(--ink-600)">(required for drivers)</span></label>
      <input
        type="tel"
        id="phone"
        name="phone"
        autocomplete="tel"
        maxlength="30"
        value="<?php echo htmlspecialchars($phoneInput, ENT_QUOTES, 'UTF-8'); ?>"
        placeholder="e.g. 0917 123 4567"
      />
    </div>

    <div class="alert info" id="driverNote" hidden>
      <strong>Drivers must keep location (GPS) turned on.</strong>
      Your browser will ask for location access when you sign in. The map shows your live position, so the app cannot be used with location off.
      A truck is assigned to you by the admin or municipal staff.
      Press <b>Time in</b> when you start work and <b>Time out</b> when you finish: that is your attendance.
    </div>

    <div class="field">
      <label for="username">Username</label>
      <input
        type="text"
        id="username"
        name="username"
        autocomplete="username"
        value="<?php echo htmlspecialchars($usernameInput, ENT_QUOTES, 'UTF-8'); ?>"
        placeholder="e.g. juan_delacruz"
      />
    </div>

    <div class="field">
      <label for="email">Email</label>
      <input
        type="email"
        id="email"
        name="email"
        autocomplete="email"
        value="<?php echo htmlspecialchars($emailInput, ENT_QUOTES, 'UTF-8'); ?>"
        placeholder="you@example.com"
      />
    </div>

    <div class="field">
      <label for="password">Password</label>
      <div class="password-wrap">
        <input type="password" id="password" name="password" autocomplete="new-password" placeholder="••••••••" />
        <button type="button" class="toggle-visibility" data-target="password">Show</button>
      </div>

      <div id="passwordStrength">
        <div id="strengthBar"><div id="strengthBarFill"></div></div>
        <ul id="requirementsList">
          <li data-rule="length">At least 8 characters</li>
          <li data-rule="upper">One uppercase letter</li>
          <li data-rule="lower">One lowercase letter</li>
          <li data-rule="number">One number</li>
          <li data-rule="special">One special character</li>
          <li data-rule="notUsername">Different from your username</li>
        </ul>
      </div>
    </div>

    <div class="field">
      <label for="confirmPassword">Confirm password</label>
      <div class="password-wrap">
        <input type="password" id="confirmPassword" name="confirmPassword" autocomplete="new-password" placeholder="••••••••" />
        <button type="button" class="toggle-visibility" data-target="confirmPassword">Show</button>
      </div>
      <div id="matchHint"></div>
    </div>

    <button type="submit" id="registerBtn">Create account</button>
  </form>

  <p class="footer-link">Already have an account? <a href="login.php">Sign in</a></p>
</div>

<script>
const usernameField = document.getElementById('username');
const passwordField = document.getElementById('password');
const confirmField = document.getElementById('confirmPassword');

const strengthBarFill = document.getElementById('strengthBarFill');
const requirementsList = document.getElementById('requirementsList');
const matchHint = document.getElementById('matchHint');
const registerBtn = document.getElementById('registerBtn');

function evaluatePassword(password, username) {
  return {
    length: password.length >= 8,
    upper: /[A-Z]/.test(password),
    lower: /[a-z]/.test(password),
    number: /[0-9]/.test(password),
    special: /[^A-Za-z0-9]/.test(password),
    notUsername: password.length > 0 && username.length > 0
      ? password.toLowerCase() !== username.toLowerCase()
      : true,
  };
}

function updateStrengthUI() {
  const password = passwordField.value;
  const username = usernameField.value;
  const results = evaluatePassword(password, username);

  let metCount = 0;
  const total = Object.keys(results).length;

  requirementsList.querySelectorAll('li').forEach((li) => {
    const rule = li.dataset.rule;
    const met = results[rule];
    li.classList.toggle('met', met);
    if (met) metCount++;
  });

  const pct = password.length === 0 ? 0 : Math.round((metCount / total) * 100);
  strengthBarFill.style.width = pct + '%';

  if (pct < 40) {
    strengthBarFill.style.backgroundColor = 'var(--red-500)';
  } else if (pct < 100) {
    strengthBarFill.style.backgroundColor = '#d99a1f';
  } else {
    strengthBarFill.style.backgroundColor = 'var(--green-500)';
  }

  updateSubmitState();
  return metCount === total;
}

function updateMatchUI() {
  const password = passwordField.value;
  const confirm = confirmField.value;

  if (confirm.length === 0) {
    matchHint.classList.remove('show', 'ok', 'bad');
    matchHint.textContent = '';
  } else if (password === confirm) {
    matchHint.textContent = 'Passwords match.';
    matchHint.className = 'show ok';
  } else {
    matchHint.textContent = 'Passwords do not match.';
    matchHint.className = 'show bad';
  }

  updateSubmitState();
}

function updateSubmitState() {
  const password = passwordField.value;
  const username = usernameField.value;
  const results = evaluatePassword(password, username);
  const isStrong = Object.values(results).every(Boolean);
  const matches = password.length > 0 && password === confirmField.value;
  registerBtn.disabled = !(isStrong && matches && username.trim().length >= 3);
}

passwordField.addEventListener('input', () => {
  updateStrengthUI();
  updateMatchUI();
});
confirmField.addEventListener('input', updateMatchUI);
usernameField.addEventListener('input', () => {
  updateStrengthUI();
  updateMatchUI();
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

const driverNote = document.getElementById('driverNote');
const nameReq = document.getElementById('nameReq');
const areaField = document.getElementById('areaField');
function updateRoleUI() {
  const isDriver = document.getElementById('typeDriver').checked;
  const isBrgy = document.getElementById('typeBarangay').checked;
  driverNote.hidden = !isDriver;
  areaField.hidden = !isBrgy;
  nameReq.textContent = isDriver ? '(required for drivers)' : (isBrgy ? '(required for barangay staff)' : '(optional)');
}
document.querySelectorAll('input[name="account_type"]').forEach((r) => r.addEventListener('change', updateRoleUI));

updateStrengthUI();
updateMatchUI();
updateRoleUI();
</script>

</body>
</html>
