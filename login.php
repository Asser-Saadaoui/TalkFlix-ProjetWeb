<?php
session_start();
require_once 'config.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifier'] ?? '');
    $password   = trim($_POST['password']   ?? '');

    if (!$identifier || !$password) {
        $error = 'All fields are required.';
    } elseif ($identifier === 'admin' && $password === 'adminadmin') {
        $_SESSION['admin_logged_in'] = true;
        header('Location: admin.php');
        exit;
    } else {
        $i   = mysqli_real_escape_string($conn, $identifier);
        $row = mysqli_fetch_assoc(
            mysqli_query($conn, "SELECT * FROM users WHERE username='$i' OR email='$i' LIMIT 1")
        );
        if (!$row) {
            $error = 'Username not found. Please register first.';
        } elseif (!password_verify($password, $row['password_hash'])) {
            $error = 'Incorrect password.';
        } else {
            $_SESSION['user_id']       = $row['id'];
            $_SESSION['user_username'] = $row['username'];
            header('Location: index.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>TalkFlix — Sign In</title>
  <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg:      #080a0f;
      --surface: #0f1219;
      --surf2:   #161b26;
      --border:  #1e2533;
      --text:    #e8eaf0;
      --muted:   #6b7280;
      --accent:  #e8c468;
      --fh:      'Bebas Neue', sans-serif;
      --fb:      'DM Sans', sans-serif;
    }
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: var(--fb);
      background: var(--bg);
      color: var(--text);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      overflow: hidden;
    }
    body::before {
      content: '';
      position: fixed; inset: 0;
      background-image:
        linear-gradient(rgba(232,196,104,.03) 1px, transparent 1px),
        linear-gradient(90deg, rgba(232,196,104,.03) 1px, transparent 1px);
      background-size: 60px 60px;
      pointer-events: none;
    }
    body::after {
      content: '';
      position: fixed; inset: 0;
      background: radial-gradient(ellipse 80% 60% at 50% 40%, rgba(232,196,104,.06) 0%, transparent 70%);
      pointer-events: none;
    }
    .wrap {
      position: relative; z-index: 1;
      width: 100%; max-width: 420px;
      padding: 20px;
    }
    .logo { font-family: var(--fh); font-size: 3rem; letter-spacing: 4px; color: var(--accent); text-align: center; margin-bottom: 6px; }
    .subtitle { text-align: center; font-size: .72rem; letter-spacing: 3px; text-transform: uppercase; color: var(--muted); margin-bottom: 40px; }
    .card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 16px;
      padding: 36px 32px;
      box-shadow: 0 40px 80px rgba(0,0,0,.6), 0 0 0 1px rgba(232,196,104,.06);
    }
    .card h2 { font-family: var(--fh); font-size: 1.5rem; letter-spacing: 2px; margin-bottom: 4px; }
    .card p { font-size: .8rem; color: var(--muted); margin-bottom: 28px; }
    .field { margin-bottom: 18px; }
    .field label { display: block; font-size: .65rem; font-weight: 600; letter-spacing: 2px; text-transform: uppercase; color: var(--muted); margin-bottom: 7px; }
    .field input {
      width: 100%; background: var(--surf2); border: 1px solid var(--border);
      border-radius: 8px; color: var(--text); font-family: var(--fb);
      font-size: .88rem; padding: 12px 16px; outline: none; transition: border-color .2s;
    }
    .field input::placeholder { color: var(--muted); }
    .field input:focus { border-color: var(--accent); }
    .alert-error {
      background: rgba(239,68,68,.1); border: 1px solid rgba(239,68,68,.25); color: #f87171;
      font-size: .78rem; padding: 10px 14px; border-radius: 8px; margin-bottom: 18px;
      display: flex; align-items: center; gap: 8px;
    }
    .btn {
      width: 100%; background: var(--accent); color: #000; border: none; border-radius: 8px;
      font-family: var(--fb); font-size: .8rem; font-weight: 700; letter-spacing: 2px;
      text-transform: uppercase; padding: 14px; cursor: pointer;
      transition: opacity .2s, transform .15s, box-shadow .2s; margin-top: 8px;
    }
    .btn:hover { opacity: .88; transform: translateY(-1px); box-shadow: 0 8px 32px rgba(232,196,104,.25); }
    .footer-links { display: flex; justify-content: center; gap: 24px; margin-top: 20px; flex-wrap: wrap; }
    .footer-links a { font-size: .78rem; color: var(--muted); text-decoration: none; transition: color .2s; }
    .footer-links a:hover { color: var(--accent); }
    .footer-links span { opacity: .3; }
  </style>
</head>
<body>
<div class="wrap">
  <div class="logo">TALKFLIX</div>
  <div class="subtitle">Welcome back</div>
  <div class="card">
    <h2>SIGN IN</h2>
    <p>Use your username or email to continue</p>

    <?php if ($error): ?>
    <div class="alert-error">
      <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
      <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <form method="POST" action="">
      <div class="field">
        <label>Username or Email</label>
        <input type="text" name="identifier" placeholder="Enter username or email" value="<?= htmlspecialchars($_POST['identifier'] ?? '') ?>" required>
      </div>
      <div class="field">
        <label>Password</label>
        <input type="password" name="password" placeholder="Enter your password" required>
      </div>
      <button type="submit" class="btn">Sign In</button>
    </form>
  </div>
  <div class="footer-links">
    <a href="register.php">No account? Register</a>
    <span>|</span>
    <a href="index.php">← Back to TalkFlix</a>
  </div>
</div>
</body>
</html>