<?php
session_start();
require_once 'config.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email']    ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm  = trim($_POST['confirm']  ?? '');

    if (!$username || !$email || !$password || !$confirm) {
        $error = 'All fields are required.';
    } elseif (strlen($username) < 3 || strlen($username) > 60) {
        $error = 'Username must be between 3 and 60 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $u = mysqli_real_escape_string($conn, $username);
        $e = mysqli_real_escape_string($conn, $email);

        $check = mysqli_query($conn, "SELECT id FROM users WHERE username='$u' OR email='$e' LIMIT 1");
        if (mysqli_num_rows($check) > 0) {
            $row = mysqli_fetch_assoc($check);
            $error = 'Username or email is already taken.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $h    = mysqli_real_escape_string($conn, $hash);
            if (mysqli_query($conn, "INSERT INTO users (username, email, password_hash) VALUES ('$u','$e','$h')")) {
                $success = 'Account created! You can now sign in.';
            } else {
                $error = 'Something went wrong. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>TalkFlix — Register</title>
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
      align-items: flex-start;
      justify-content: center;
      overflow-y: auto;
      padding: 40px 0;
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
      width: 100%; max-width: 440px;
      padding: 20px;
    }
    .logo {
      font-family: var(--fh);
      font-size: 3rem;
      letter-spacing: 4px;
      color: var(--accent);
      text-align: center;
      margin-bottom: 6px;
    }
    .subtitle {
      text-align: center;
      font-size: .72rem;
      letter-spacing: 3px;
      text-transform: uppercase;
      color: var(--muted);
      margin-bottom: 40px;
    }
    .card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 16px;
      padding: 36px 32px;
      box-shadow: 0 40px 80px rgba(0,0,0,.6), 0 0 0 1px rgba(232,196,104,.06);
    }
    .card h2 {
      font-family: var(--fh);
      font-size: 1.5rem;
      letter-spacing: 2px;
      margin-bottom: 4px;
    }
    .card p {
      font-size: .8rem;
      color: var(--muted);
      margin-bottom: 28px;
    }
    .field { margin-bottom: 16px; }
    .field label {
      display: block;
      font-size: .65rem;
      font-weight: 600;
      letter-spacing: 2px;
      text-transform: uppercase;
      color: var(--muted);
      margin-bottom: 7px;
    }
    .field input {
      width: 100%;
      background: var(--surf2);
      border: 1px solid var(--border);
      border-radius: 8px;
      color: var(--text);
      font-family: var(--fb);
      font-size: .88rem;
      padding: 12px 16px;
      outline: none;
      transition: border-color .2s;
    }
    .field input::placeholder { color: var(--muted); }
    .field input:focus { border-color: var(--accent); }
    .alert {
      padding: 10px 14px;
      border-radius: 8px;
      margin-bottom: 16px;
      display: flex;
      align-items: center;
      gap: 8px;
      font-size: .78rem;
    }
    .alert-error   { background: rgba(239,68,68,.1);  border: 1px solid rgba(239,68,68,.25);  color: #f87171; }
    .alert-success { background: rgba(34,197,94,.1);  border: 1px solid rgba(34,197,94,.25);  color: #4ade80; }
    .btn {
      width: 100%;
      background: var(--accent);
      color: #000;
      border: none;
      border-radius: 8px;
      font-family: var(--fb);
      font-size: .8rem;
      font-weight: 700;
      letter-spacing: 2px;
      text-transform: uppercase;
      padding: 14px;
      cursor: pointer;
      transition: opacity .2s, transform .15s, box-shadow .2s;
      margin-top: 8px;
    }
    .btn:hover { opacity: .88; transform: translateY(-1px); box-shadow: 0 8px 32px rgba(232,196,104,.25); }
    .footer-links {
      display: flex;
      justify-content: center;
      gap: 24px;
      margin-top: 20px;
    }
    .footer-links a {
      font-size: .78rem;
      color: var(--muted);
      text-decoration: none;
      transition: color .2s;
    }
    .footer-links a:hover { color: var(--accent); }
    .footer-links span { opacity: .3; }
  </style>
</head>
<body>
<div class="wrap">
  <div class="logo">TALKFLIX</div>
  <div class="subtitle">Create your account</div>
  <div class="card">
    <h2>REGISTER</h2>
    <p>Join the community and start reviewing</p>

    <?php if ($error): ?>
    <div class="alert alert-error">
      <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
      <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>
    <?php if ($success): ?>
    <div class="alert alert-success">
      <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
      <?= htmlspecialchars($success) ?>
    </div>
    <?php endif; ?>

    <form method="POST" action="">
      <div class="field">
        <label>Username</label>
        <input type="text" name="username" placeholder="Choose a username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
      </div>
      <div class="field">
        <label>Email</label>
        <input type="email" name="email" placeholder="your@email.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
      </div>
      <div class="field">
        <label>Password</label>
        <input type="password" name="password" placeholder="At least 6 characters" required>
      </div>
      <div class="field">
        <label>Confirm Password</label>
        <input type="password" name="confirm" placeholder="Repeat your password" required>
      </div>
      <button type="submit" class="btn">Create Account</button>
    </form>
    <div class="footer-links" style="margin-top:20px;">
      <a href="login.php">Already have an account? Sign in</a>
      <span>|</span>
      <a href="index.php">← Back to TalkFlix</a>
    </div>
  </div>
</div>
</body>
</html>