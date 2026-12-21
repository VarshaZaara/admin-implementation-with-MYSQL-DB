<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

require dirname(__DIR__) . '/PHPMailer/src/Exception.php';
require dirname(__DIR__) . '/PHPMailer/src/PHPMailer.php';
require dirname(__DIR__) . '/PHPMailer/src/SMTP.php';

session_start();
date_default_timezone_set('Asia/Kolkata');

require 'db.php';

// Ensure admin_users table has a default user if empty
$checkAdmin = $pdo->query("SELECT COUNT(*) FROM admin_users")->fetchColumn();
if ((int)$checkAdmin === 0) {
    $defaultHash = password_hash('PremDental@2026', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO admin_users (username, email, password_hash) VALUES ('admin', 'premkumarnov2026@gmail.com', :hash)");
    $stmt->execute([':hash' => $defaultHash]);
}

// Handle Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin.php');
    exit;
}

$authMsg   = '';
$authError = '';
$viewMode  = $_GET['mode'] ?? 'login'; // 'login', 'forgot', or 'reset'

// 1. HANDLE LOGIN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'login') {
    $userInput = trim($_POST['username'] ?? '');
    $passInput = trim($_POST['password'] ?? '');

    $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE username = :u OR email = :u LIMIT 1");
    $stmt->execute([':u' => $userInput]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($admin && password_verify($passInput, $admin['password_hash'])) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username']  = $admin['username'];
        header('Location: admin.php');
        exit;
    } else {
        $authError = 'Invalid username or password.';
    }
}

// 2. HANDLE FORGOT USERNAME / PASSWORD REQUEST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'forgot') {
    $email = trim($_POST['email'] ?? '');
    $stmt  = $pdo->prepare("SELECT * FROM admin_users WHERE email = :email LIMIT 1");
    $stmt->execute([':email' => $email]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($admin) {
        $token   = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+30 minutes'));

        $upd = $pdo->prepare("UPDATE admin_users SET reset_token = :tok, reset_expires = :exp WHERE id = :id");
        $upd->execute([':tok' => $token, ':exp' => $expires, ':id' => $admin['id']]);

        $protocol  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
        $resetLink = $protocol . $_SERVER['HTTP_HOST'] . "/Server/admin.php?mode=reset&token=" . $token;

        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host       = 'smtp' . '.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'premkumarnov2026@gmail.com';
            $mail->Password   = 'jepfjhhmhhzriwfe';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;

            $mail->SMTPOptions = [
                'ssl' => [
                    'verify_peer'       => false,
                    'verify_peer_name'  => false,
                    'allow_self_signed' => true,
                ],
            ];

            $mail->setFrom('premkumarnov2026@gmail.com', "Prem's Dental Care");
            $mail->addAddress($email);

            $safeUsername  = htmlspecialchars($admin['username'], ENT_QUOTES, 'UTF-8');
            $safeResetLink = htmlspecialchars($resetLink, ENT_QUOTES, 'UTF-8');

            $mail->isHTML(true);
            $mail->Subject = "Prem's Dental Care — Admin Account Recovery";
            $mail->Body    = <<<HTML
                <div>
                    <h2>Admin Account Recovery</h2>
                    <p>Hello,</p>
                    <p>Your Admin Username is: <strong>{$safeUsername}</strong></p>
                    <p>Click the button below to reset your password (valid for 30 minutes):</p>
                    <p>
                        <a href="{$safeResetLink}" style="display: inline-block; background: #0f766e; color: #ffffff; padding: 10px 18px; text-decoration: none; border-radius: 5px; font-weight: bold;">
                            Reset Password
                        </a>
                    </p>
                    <p>
                        Or copy and paste this link into your browser:<br>{$safeResetLink}
                    </p>
                </div>
            HTML;

            $mail->AltBody = "Hello,\n\n"
                           . "Your Admin Username is: {$admin['username']}\n"
                           . "Reset your password here (valid for 30 minutes): {$resetLink}";

            $mail->send();
            $authMsg = "Recovery details and password reset link have been sent to <b>" . htmlspecialchars($email) . "</b>.";
        } catch (Exception $e) {
            $authError = "Could not send recovery email. Mailer Error: " . htmlspecialchars($mail->ErrorInfo);
        }
    } else {
        $authError = "No admin account found with that email address.";
    }
    $viewMode = 'forgot';
}


// 3. HANDLE PASSWORD RESET SUBMISSION
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reset_password') {
    $token   = trim($_POST['token'] ?? '');
    $newUser = trim($_POST['new_username'] ?? '');
    $newPass = trim($_POST['new_password'] ?? '');

    $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE reset_token = :tok AND reset_expires > :now LIMIT 1");
    $stmt->execute([':tok' => $token, ':now' => date('Y-m-d H:i:s')]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$admin) {
        $authError = "This reset link is invalid or has expired.";
        $viewMode  = 'forgot';
    } elseif (strlen($newUser) < 3) {
        $authError = "Username must be at least 3 characters.";
        $viewMode  = 'reset';
    } elseif (strlen($newPass) < 8) {
        $authError = "New password must be at least 8 characters.";
        $viewMode  = 'reset';
    } else {
        $newHash = password_hash($newPass, PASSWORD_DEFAULT);
        $upd = $pdo->prepare("UPDATE admin_users SET username = :u, password_hash = :h, reset_token = NULL, reset_expires = NULL WHERE id = :id");
        $upd->execute([':u' => $newUser, ':h' => $newHash, ':id' => $admin['id']]);

        $authMsg  = "Username and password updated successfully! Please log in.";
        $viewMode = 'login';
    }
}

// Show Auth Screens if Not Logged In
if (empty($_SESSION['admin_logged_in'])):
?>
<!DOCTYPE html>
<html lang="en-IN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Access — Prem's Dental Care</title>
    <link rel="stylesheet" href="../style.css" />
    <link rel="stylesheet" href="admin.css" />
    <script src="../script.js" defer></script>
</head>
<body class="auth-page-wrapper">

 
 <!-- Top Info Bar -->
<div class="top-bar">
  <div class="container flex-between">
    <div class="top-bar-info">
     <span class="top-bar-item">
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
  </svg>
  <span>+91 9176620666</span>
</span>


      <span class="top-bar-divider" aria-hidden="true"></span>

      <span class="top-bar-item hide-mobile">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <circle cx="12" cy="12" r="10"/>
          <polyline points="12 6 12 12 16 14"/>
        </svg>
        <span>Mon – Sat: 10:00 AM – 1:00 PM &amp; 5:00 PM – 9:00 PM</span>
      </span>

      <span class="top-bar-divider hide-mobile" aria-hidden="true"></span>

      <span class="top-bar-item hide-tablet">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
          <circle cx="12" cy="10" r="3"/>
        </svg>
        <span>Ajax, Tiruvottiyur</span>
      </span>
    </div>

    <a href="admin.php" class="top-admin-link" title="Admin Dashboard">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
      </svg>
      <span>Admin</span>
    </a>
  </div>
</div>


  <!-- Header & Navigation with SVG Tooth Logo -->
  <header class="navbar">
    <div class="container flex-between">
      <button id="hamburgerBtn" class="hamburger-btn" aria-label="Menu">☰</button>

      <a href="../index.html" class="logo-wrap" aria-label="Prem's Dental Care Home">
        <svg class="tooth-icon" viewBox="5 4 53 55" fill="none" aria-hidden="true">
          <path d="M27 16C20 16 17 22 18 30C19 37 22 49 25 55C26.8 58.2 29.5 56.5 31 50C32.5 43.5 34.2 40.5 37 40.5C39.8 40.5 41.5 43.5 43 50C44.5 56.5 47.2 58.2 49 55C52 49 55 37 56 30C57 22 54 16 47 16C42.5 16 39.8 18.5 37 18.5C34.2 18.5 31.5 16 27 16Z" stroke="#AD56C4" stroke-width="3.4" stroke-linecap="round" stroke-linejoin="round" />
          <path d="M14 9C14.6 13.4 16.6 15.4 21 16C16.6 16.6 14.6 18.6 14 23C13.4 18.6 11.4 16.6 7 16C11.4 15.4 13.4 13.4 14 9Z" fill="#FF8DA1" />
          <path d="M23 5C23.3 7.5 24.5 8.7 27 9C24.5 9.3 23.3 10.5 23 13C22.7 10.5 21.5 9.3 19 9C21.5 8.7 22.7 7.5 23 5Z" fill="#FF8DA1" />
          <path d="M10 23C10.3 25.5 11.5 26.7 14 27C11.5 27.3 10.3 28.5 10 31C9.7 28.5 8.5 27.3 6 27C8.5 26.7 9.7 25.5 10 23Z" fill="#FF8DA1" />
        </svg>
        <div class="logo-text">
          <span class="brand-main">Prem's</span>
          <span class="brand-sub">Dental Care</span>
        </div>
      </a>

      <nav class="nav-links" aria-label="Primary Navigation">
        <a href="../index.html">HOME</a>
        <a href="../about.html">ABOUT US</a>
        <a href="../treatment.html">TREATMENTS</a>

        <div class="nav-dropdown">
          <button type="button" class="nav-dropdown-toggle" aria-haspopup="true" aria-expanded="false">
            <span>SERVICES</span>
            <span class="dropdown-caret" aria-hidden="true">▾</span>
          </button>
          <div class="nav-dropdown-menu" role="menu">
            <a href="../general-dentistry.html" role="menuitem">General Dentistry</a>
            <a href="../braces-aligners.html" role="menuitem">Braces &amp; Aligners</a>
            <a href="../dental-implants.html" role="menuitem">Dental Implants</a>
            <a href="../laser-dentistry.html" role="menuitem">Laser Dentistry</a>
            <a href="../pediatric-dentistry.html" role="menuitem">Pediatric Dentistry</a>
            <a href="../preventive-dentistry.html" role="menuitem">Preventive Dentistry</a>
            <a href="../bridges-crowns.html" role="menuitem">Bridges &amp; Crowns</a>
            <a href="../root-canal.html" role="menuitem">Root Canal Treatment</a>
            <a href="../tooth-extraction.html" role="menuitem">Wisdom Tooth Extractions</a>
            <a href="../wedding-smile-makeover.html" role="menuitem">Wedding Smile Makeover</a>
            <a href="../full-mouth-rehabilitation.html" role="menuitem">Full Mouth Rehabilitation</a>
            <a href="../teeth-whitening.html" role="menuitem">Teeth Whitening &amp; Cosmetics</a>
          </div>
        </div>

        <a href="../facilities.html">FACILITIES</a>
        <a href="../contact.html">CONTACT US</a>
        <a href="../blog.html">BLOG</a>
        <a href="../appointment.html?service=General%20Consultation" class="mobile-book-link">Book Appointment</a>
      </nav>

      <a href="../appointment.html?service=General%20Consultation" class="btn btn-primary">
        Book Appointment
      </a>
    </div>
  </header>

<main class="auth-main-section">
  <div class="auth-split-container">
    
    <!-- Right Column: Heading on top + Login Box below -->
    <div class="auth-form-side">
      
      <!-- Heading directly on top of the box -->
      <div class="auth-welcome-caption">
        <h3>Prem's Dental Care</h3>
        <p>Staff &amp; Appointment Management Portal</p>
      </div>

      <!-- Login / Recovery Box -->
      <div class="login-box">
        <?php if ($viewMode === 'forgot'): ?>
            <h2>Recover Admin Account</h2>
            <?php if ($authError): ?><p class="err"><?= htmlspecialchars($authError) ?></p><?php endif; ?>
            <?php if ($authMsg): ?><div class="ok-msg"><?= $authMsg ?></div><?php endif; ?>
                <!-- 1. Forgot Password Form -->
                <form method="POST" action="admin.php?mode=forgot">

                <input type="hidden" name="action" value="forgot">
                <input type="email" name="email" placeholder="Enter registered clinic email" required>
                <button type="submit">Send Recovery Link</button>
            </form>
            <div class="auth-links"><a href="admin.php">Back to Login</a></div>

        <?php elseif ($viewMode === 'reset'): ?>
            <?php
            $tokenParam = htmlspecialchars($_GET['token'] ?? ($_POST['token'] ?? ''));
            $stmt = $pdo->prepare("SELECT username FROM admin_users WHERE reset_token = :tok AND reset_expires > :now LIMIT 1");
            $stmt->execute([':tok' => $_GET['token'] ?? ($_POST['token'] ?? ''), ':now' => date('Y-m-d H:i:s')]);
            $resetUser = $stmt->fetch(PDO::FETCH_ASSOC);
            ?>
            <h2>Reset Credentials</h2>
            <?php if ($authError): ?><p class="err"><?= htmlspecialchars($authError) ?></p><?php endif; ?>
            <?php if ($resetUser): ?>
                <!-- 2. Reset Password Form -->
                    <form method="POST" action="admin.php?mode=reset">

                    <input type="hidden" name="action" value="reset_password">
                    <input type="hidden" name="token" value="<?= $tokenParam ?>">
                    <input type="text" name="new_username" value="<?= htmlspecialchars($resetUser['username']) ?>" placeholder="New Username" required>
                    <input type="password" name="new_password" placeholder="New Password (min 8 chars)" required>
                    <button type="submit">Update Username &amp; Password</button>
                </form>
            <?php else: ?>
                <p class="err">Invalid or expired reset link.</p>
            <?php endif; ?>
           <div class="auth-links"><a href="admin.php">Back to Login</a> </div>

        <?php else: ?>
            <h2>Admin Account</h2>
            <?php if ($authError): ?><p class="err"><?= htmlspecialchars($authError) ?></p><?php endif; ?>
            <?php if ($authMsg): ?><div class="ok-msg"><?= $authMsg ?></div><?php endif; ?>
            <form method="POST">
                <input type="hidden" name="action" value="login">
                <input type="text" name="username" placeholder="Username or Email" required>
                <input type="password" name="password" placeholder="Password" required>
                <button type="submit">Login</button>
            </form>
            <div class="auth-links">
                <a href="admin.php?mode=forgot">Forgot Username or Password?</a>
            </div>
        <?php endif; ?>
      </div>

    </div>
  </div>
</main>




  <!-- 4-Column Dark Footer -->
<footer id="contact" class="site-footer" itemscope itemtype="https://schema.org">
  <div class="container footer-grid">

    <!-- Column 1: White Tooth Logo, Description & Social Icons -->
    <div class="footer-brand">
      <a href="/" class="footer-logo" aria-label="Prem's Dental Care Home">
        <svg class="footer-tooth" viewBox="0 0 64 64" fill="none" stroke="#ffffff" stroke-width="3.5"
          stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path
            d="M20 10C12 10 8 17 9 26C10 35 14 48 18 54C20 57 23 55 25 48C27 41 29 38 32 38C35 38 37 41 39 48C41 55 44 57 46 54C50 48 54 35 55 26C56 17 52 10 44 10C39 10 36 13 32 13C28 13 25 10 20 10Z" />
          <path d="M12 24C20 28 44 28 52 24" stroke="#ffffff" stroke-width="3" />
        </svg>
        <div class="footer-logo-text">
          <span class="f-main" itemprop="name">Prem's</span>
          <span class="f-sub">Dental Care</span>
        </div>
      </a>
      <p class="footer-desc" itemprop="description">
        Trusted multi-specialty dental clinic in Tiruvottiyur, Chennai. Serving 1000+ patients across Tiruvottiyur,
        Kaladipet, Tondiarpet, Manali, and Ennore for over 15 years.
      </p>
      <div class="social-links">
        <a href="#" class="social-circle" aria-label="Prem's Dental Care on Facebook">f</a>
        <a href="#" class="social-circle" aria-label="Prem's Dental Care on Instagram">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <rect x="3" y="3" width="18" height="18" rx="5" />
          </svg>
        </a>
        <a href="#" class="social-circle" aria-label="Prem's Dental Care on X">𝕏</a>
      </div>
    </div>

    <!-- Column 2: Quick Links -->
    <div class="footer-col">
      <h4>QUICK LINKS</h4>
      <ul>
         <li><a href="index.html">Home</a></li>
          <li><a href="about.html">About Us</a></li>
          <li><a href="treatment.html">Treatments</a></li>
          <li><a href="facilities.html">Facilities</a></li>
          <li><a href="preventive-dentistry.html">Preventive Dentistry</a></li>
          <li><a href="appointment.html">Book Appointment</a></li>
          <li><a href="contact.html">Contact Us</a></li>
          <li><a href="blog.html">Blog</a></li>
      </ul>
    </div>

    <!-- Column 3: Our Services (Direct Page Links for SEO) -->
<div class="footer-col">
  <h4>OUR SERVICES</h4>
  <ul>
    <li><a href="braces-aligners.html">Braces &amp; Aligners</a></li>
    <li><a href="dental-implants.html">Dental Implants</a></li>
    <li><a href="bridges-crowns.html">Bridges &amp; Crowns</a></li>
    <li><a href="root-canal.html">Root Canal Treatment</a></li>
    <li><a href="laser-dentistry.html">Laser Dentistry</a></li>
    <li><a href="tooth-extraction.html">Wisdom Tooth Extractions</a></li>
    <li><a href="pediatric-dentistry.html">Pediatric Dentistry</a></li>
    <li><a href="teeth-whitening.html">Teeth Whitening &amp; Cosmetics</a></li>
  </ul>
</div>


    <!-- Column 4: Contact Us with Microdata NAP (Name, Address, Phone) -->
    <div class="footer-col">
      <h4>CONTACT US</h4>
      <ul class="contact-list">
        <li itemprop="address" itemscope itemtype="https://schema.org">
          <span class="c-icon" aria-hidden="true">📍</span>
          <span>
            <span itemprop="streetAddress">Metro Pillar No. 202,<br />Gajalakshmi Complex, Shop No. 5,<br />No. 664,
              Tiruvottiyur High Rd,<br />Ajax</span>,
            <span itemprop="addressLocality">Tiruvottiyur</span>,
            <span itemprop="postalCode">Chennai - 600019</span>,<br />
            <span itemprop="addressRegion">Tamil Nadu</span>
          </span>
        </li>
        <li>
              <span class="c-icon" aria-hidden="true">📞</span>
              <span itemprop="telephone">+91 9176620666</span>
            </li>
            <li>
              <span class="c-icon" aria-hidden="true">✉️</span>
              <span itemprop="email">premkumarnov2026@gmail.com</span>
            </li>
        <li>
          <span class="c-icon" aria-hidden="true">🕒</span>
          <time itemprop="openingHours" datetime="Mo-Sa 10:00-13:00,17:00-21:00">
            Mon – Sat:<br />
            10:00 AM – 1:00 PM<br />
            5:00 PM – 9:00 PM<br />
            Sunday: Closed
          </time>
        </li>
      </ul>
    </div>

  </div>

  <div class="footer-bottom-bar">
    <div class="container">
      <div class="footer-bottom-grid">
        <!-- Partition 1: Left -->
        <div class="fb-left">
          &copy; 2026 Prem's Dental Care. All rights reserved.
        </div>

        <!-- Partition 2: Center -->
        <div class="fb-center">
          Tiruvottiyur, Chennai
        </div>

        <!-- Partition 3: Right -->
        <div class="fb-right">
          Developed by <a href="https://vjsai.com" target="_blank" rel="noopener noreferrer"
            class="designer-link">VJS AI Consulting Services</a>
        </div>
      </div>
    </div>
  </div>
</footer>

</body>

</html>



          <?php
exit;
endif;
// =========================================================
// LOGGED-IN CRUD OPERATIONS (INSERT, UPDATE, DELETE)
// =========================================================
$flashMsg   = '';
$flashError = '';

/**
 * Shared validation helper for both INSERT and UPDATE
 */
function validateAppointmentData(array $data): array {
    $errors = [];
    $today  = date('Y-m-d');

    $name      = trim($data['patient_name'] ?? '');
    $phone     = trim($data['patient_phone'] ?? '');
    $email     = trim($data['patient_email'] ?? '');
    $treatment = trim($data['treatment'] ?? '');
    $pdate     = trim($data['preferred_date'] ?? '');
     $tslot     = trim($data['time_slot'] ?? '');

    // 1. Patient Name Validation
    if ($name === '') {
        $errors[] = 'Patient name cannot be left blank.';
    } elseif (strlen($name) < 3) {
        $errors[] = 'Patient name must be at least 3 characters.';
    } elseif (!preg_match('/^[a-zA-Z\s.]+$/', $name)) {
        $errors[] = 'Name can only contain letters, spaces, and dots.';
    }

    // 2. Phone Validation (Indian 10-digit mobile)
    $cleanedPhone = preg_replace('/[\s\-()]/', '', $phone);
    if ($cleanedPhone === '') {
        $errors[] = 'Phone number cannot be left blank.';
    } elseif (!preg_match('/^(\+91|91)?[6-9]\d{9}$/', $cleanedPhone)) {
        $errors[] = 'Enter a valid 10-digit Indian mobile number.';
    }

    // 3. Optional Email Validation
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    // 4. Treatment Validation
    if ($treatment === '' || $treatment === '-- Choose Service --') {
        $errors[] = 'Please select a dental treatment.';
    }

    // 5. Date Validation
    if ($pdate === '') {
        $errors[] = 'Please select a preferred appointment date.';
    } elseif ($pdate < $today) {
        $errors[] = 'Appointment date cannot be in the past.';
    }

    // 6. Time Slot Validation
    if ($tslot === '') {
        $errors[] = 'Please select or enter a preferred time slot.';
    }

    return $errors;
}

// 1. INSERT NEW PATIENT RECORD
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'insert') {
    $errors = validateAppointmentData($_POST);

    if (empty($errors)) {
        $cleanedPhone = preg_replace('/[\s\-()]/', '', trim($_POST['patient_phone']));
        $stmt = $pdo->prepare("
            INSERT INTO appointments 
            (source_page, patient_name, patient_phone, patient_email, treatment, specialist, preferred_date, time_slot, status, message) 
            VALUES ('Admin Panel', :name, :phone, :email, :treatment, :specialist, :pdate, :tslot, :status, :msg)
        ");
        $stmt->execute([
            ':name'       => trim($_POST['patient_name']),
            ':phone'      => $cleanedPhone,
            ':email'      => trim($_POST['patient_email'] ?? ''),
            ':treatment'  => trim($_POST['treatment']),
            ':specialist' => trim($_POST['specialist'] ?? 'Any Available Specialist'),
            ':pdate'      => trim($_POST['preferred_date']),
            ':tslot'      => trim($_POST['time_slot'] ?? ''),
            ':status'     => trim($_POST['status'] ?? 'Pending'),
            ':msg'        => trim($_POST['message'] ?? '')
        ]);
        header('Location: admin.php?msg=inserted');
        exit;
    } else {
        $flashError = implode('<br>', $errors);
    }
}

// 2. UPDATE EXISTING PATIENT RECORD
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update') {
    $errors = validateAppointmentData($_POST);

    if (empty($errors)) {
        $cleanedPhone = preg_replace('/[\s\-()]/', '', trim($_POST['patient_phone']));
        $stmt = $pdo->prepare("
            UPDATE appointments 
            SET patient_name = :name, patient_phone = :phone, patient_email = :email,
                treatment = :treatment, specialist = :specialist, preferred_date = :pdate,
                time_slot = :tslot, status = :status, message = :msg
            WHERE id = :id
        ");
        $stmt->execute([
            ':id'         => (int)$_POST['id'],
            ':name'       => trim($_POST['patient_name']),
            ':phone'      => $cleanedPhone,
            ':email'      => trim($_POST['patient_email'] ?? ''),
            ':treatment'  => trim($_POST['treatment']),
            ':specialist' => trim($_POST['specialist'] ?? 'Any Available Specialist'),
            ':pdate'      => trim($_POST['preferred_date']),
            ':tslot'      => trim($_POST['time_slot'] ?? ''),
            ':status'     => trim($_POST['status'] ?? 'Pending'),
            ':msg'        => trim($_POST['message'] ?? '')
        ]);
        header('Location: admin.php?msg=updated');
        exit;
    } else {
        $flashError = implode('<br>', $errors);
    }
}

// 3. DELETE PATIENT RECORD
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM appointments WHERE id = :id");
    $stmt->execute([':id' => (int)$_GET['delete']]);
    header('Location: admin.php?msg=deleted');
    exit;
}

// 4. SET STATUS MESSAGE
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'inserted') {
        $flashMsg = 'Patient Record Inserted.';
    } elseif ($_GET['msg'] === 'updated') {
        $flashMsg = 'Patient Record Updated.';
    } elseif ($_GET['msg'] === 'deleted') {
        $flashMsg = 'Patient Record Deleted.';
    }
}

// 5. FETCH RECORD FOR EDITING (Fixes Undefined variable $editRecord)
$editRecord = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM appointments WHERE id = :id");
    $stmt->execute([':id' => (int)$_GET['edit']]);
    $editRecord = $stmt->fetch(PDO::FETCH_ASSOC);
}


// Preserve typed form values if validation fails
$formData = [
    'patient_name'   => $flashError ? ($_POST['patient_name'] ?? '') : ($editRecord['patient_name'] ?? ''),
    'patient_phone'  => $flashError ? ($_POST['patient_phone'] ?? '') : ($editRecord['patient_phone'] ?? ''),
    'patient_email'  => $flashError ? ($_POST['patient_email'] ?? '') : ($editRecord['patient_email'] ?? ''),
    'treatment'      => $flashError ? ($_POST['treatment'] ?? '') : ($editRecord['treatment'] ?? ''),
    'specialist'     => $flashError ? ($_POST['specialist'] ?? '') : ($editRecord['specialist'] ?? ''),
    'preferred_date' => $flashError ? ($_POST['preferred_date'] ?? '') : ($editRecord['preferred_date'] ?? date('Y-m-d')),
    'time_slot'      => $flashError ? ($_POST['time_slot'] ?? '') : ($editRecord['time_slot'] ?? ''),
    'status'         => $flashError ? ($_POST['status'] ?? 'Pending') : ($editRecord['status'] ?? 'Pending'),
    'message'        => $flashError ? ($_POST['message'] ?? '') : ($editRecord['message'] ?? ''),
];

// =========================================================
// FILTERING LOGIC (SEARCH, STATUS, TREATMENT, SOURCE, DATE)
// =========================================================
$filterSearch    = trim($_GET['search'] ?? '');
$filterStatus    = trim($_GET['status'] ?? '');
$filterTreatment = trim($_GET['treatment'] ?? '');
$filterSource    = trim($_GET['source'] ?? '');
$filterDate      = trim($_GET['date'] ?? '');

$conditions = [];
$params     = [];

if ($filterSearch !== '') {
    $conditions[] = "(patient_name LIKE :search OR patient_phone LIKE :search OR patient_email LIKE :search)";
    $params[':search'] = '%' . $filterSearch . '%';
}
if ($filterStatus !== '') {
    $conditions[] = "status = :status";
    $params[':status'] = $filterStatus;
}
if ($filterTreatment !== '') {
    $conditions[] = "treatment = :treatment";
    $params[':treatment'] = $filterTreatment;
}
if ($filterSource !== '') {
    $conditions[] = "source_page = :source";
    $params[':source'] = $filterSource;
}
if ($filterDate !== '') {
    $conditions[] = "preferred_date = :pdate";
    $params[':pdate'] = $filterDate;
}

$sql = "SELECT * FROM appointments";
if (!empty($conditions)) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}
$sql .= " ORDER BY id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$records = $stmt->fetchAll(PDO::FETCH_ASSOC);

$treatments = [
    'General Dentistry',
    'Teeth Whitening & Cosmetics',
    'Braces & Aligners',
    'Dental Implants',
    'Root Canal Treatment',
    'Wisdom Tooth Extractions',
    'Laser Dentistry',
    'Pediatric Dentistry',
    'Preventive Dentistry',
    'Bridges & Crowns',
    'Wedding Smile Makeover',
    'Full Mouth Rehabilitation'
];

$docs = [
    'Any Available Specialist',
    'Dr. Prem Kumar (Chief Dental Surgeon)',
    'Dr. Monisha (Implants)'
];

$statuses = ['Pending', 'Confirmed', 'Completed', 'Cancelled'];
$sources  = ['Appointment Page', 'Contact Page', 'Popup Modal', 'Admin Panel'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Appointments — Admin Dashboard</title>
    <link rel="stylesheet" href="admin.css" />
    <script src="admin.js" defer></script>
</head>
<body class="dashboard-body">

<div class="topbar">
    <h2>Prem's Dental Care — Patient Records</h2>
    <a href="admin.php?logout=1">Logout</a>
</div>

<?php if (!empty($flashMsg)): ?>
    <div class="msg"><?= htmlspecialchars($flashMsg) ?></div>
<?php endif; ?>

<?php if (!empty($flashError)): ?>
    <div class="err-banner"><?= $flashError ?></div>
<?php endif; ?>

<div class="card">
    <h3><?= $editRecord ? 'Edit Patient Appointment (#' . $editRecord['id'] . ')' : 'Add New Patient Appointment' ?></h3>
    <form method="POST" id="adminAppointmentForm" novalidate>
        <input type="hidden" name="action" value="<?= $editRecord ? 'update' : 'insert' ?>">
        <?php if ($editRecord): ?>
            <input type="hidden" name="id" value="<?= $editRecord['id'] ?>">
        <?php endif; ?>

        <div class="grid">
         <div>
                <label>Patient Name *</label>
                <input type="text" name="patient_name" placeholder="Enter patient full name" required value="<?= htmlspecialchars($formData['patient_name']) ?>">
            </div>
            <div>
                <label>Phone Number *</label>
                <input type="tel" name="patient_phone" placeholder="e.g., 9876543210" maxlength="10" required value="<?= htmlspecialchars($formData['patient_phone']) ?>">
            </div>
            <div>
                <label>Email</label>
                <input type="email" name="patient_email" placeholder="e.g., patient@example.com" value="<?= htmlspecialchars($formData['patient_email']) ?>">
            </div>

            <div>
                <label>Treatment *</label>
                <select name="treatment">
                    <?php
                    foreach ($treatments as $t) {
                        $sel = ($formData['treatment'] === $t) ? 'selected' : '';
                        echo '<option value="' . htmlspecialchars($t) . '" ' . $sel . '>' . htmlspecialchars($t) . '</option>';
                    }
                    ?>
                </select>
            </div>
            <div>
                <label>Specialist</label>
                <select name="specialist">
                    <?php
                    foreach ($docs as $d) {
                        $sel = ($formData['specialist'] === $d) ? 'selected' : '';
                        echo '<option value="' . htmlspecialchars($d) . '" ' . $sel . '>' . htmlspecialchars($d) . '</option>';
                    }
                    ?>
                </select>
            </div>
            <div>
                <label>Preferred Date *</label>
                <input type="date" name="preferred_date" value="<?= htmlspecialchars($formData['preferred_date']) ?>">
            </div>
            <div>
                <label>Time Slot *</label>
                <select name="time_slot" required>
                    <option value="">-- Select Time Slot --</option>
                    <?php
                    $slots = ['10:00 AM', '11:00 AM', '12:00 PM', '02:00 PM', '04:00 PM', '06:00 PM', '07:30 PM'];
                    foreach ($slots as $slot) {
                        $sel = ($formData['time_slot'] === $slot) ? 'selected' : '';
                        echo '<option value="' . $slot . '" ' . $sel . '>' . $slot . '</option>';
                    }
                    ?>
                </select>
            </div>
            <div>
                <label>Status</label>
                <select name="status">
                    <?php
                    foreach ($statuses as $s) {
                        $sel = ($formData['status'] === $s) ? 'selected' : '';
                        echo '<option value="' . $s . '" ' . $sel . '>' . $s . '</option>';
                    }
                    ?>
                </select>
            </div>
            <div>
                <label>Notes / Message</label>
                <input type="text" name="message" placeholder="Optional notes" value="<?= htmlspecialchars($formData['message']) ?>">
            </div>
        </div>

        <button type="submit"><?= $editRecord ? 'Update Patient Record' : 'Save Patient Record' ?></button>
        <?php if ($editRecord): ?>
            <a href="admin.php" class="btn-cancel">Cancel Edit</a>
        <?php endif; ?>
    </form>
</div>

<div class="card">
    <h3>Patient Appointments (<?= count($records) ?> matching)</h3>

    <form method="GET" class="filter-grid">
        <div>
            <label>Search Name / Phone / Email</label>
            <input type="text" name="search" placeholder="Type name, phone, or email..." value="<?= htmlspecialchars($filterSearch) ?>">
        </div>
        <div>
            <label>Filter by Status</label>
            <select name="status">
                <option value="">All Statuses</option>
                <?php
                foreach ($statuses as $s) {
                    $sel = ($filterStatus === $s) ? 'selected' : '';
                    echo '<option value="' . $s . '" ' . $sel . '>' . $s . '</option>';
                }
                ?>
            </select>
        </div>
        <div>
            <label>Filter by Treatment</label>
            <select name="treatment">
                <option value="">All Treatments</option>
                <?php
                foreach ($treatments as $t) {
                    $sel = ($filterTreatment === $t) ? 'selected' : '';
                    echo '<option value="' . htmlspecialchars($t) . '" ' . $sel . '>' . htmlspecialchars($t) . '</option>';
                }
                ?>
            </select>
        </div>
        <div>
            <label>Filter by Source</label>
            <select name="source">
                <option value="">All Sources</option>
                <?php
                foreach ($sources as $src) {
                    $sel = ($filterSource === $src) ? 'selected' : '';
                    echo '<option value="' . htmlspecialchars($src) . '" ' . $sel . '>' . htmlspecialchars($src) . '</option>';
                }
                ?>
            </select>
        </div>
        <div>
            <label>Filter by Date</label>
            <input type="date" name="date" value="<?= htmlspecialchars($filterDate) ?>">
        </div>
        <div class="filter-actions">
            <button type="submit">Filter</button>
            <a href="admin.php" class="btn-cancel">Reset</a>
        </div>
    </form>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Source</th>
                    <th>Name &amp; Email</th>
                    <th>Phone</th>
                    <th>Treatment</th>
                    <th>Specialist</th>
                    <th>Date &amp; Slot</th>
                    <th>Status</th>
                    <th>Notes</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($records)): ?>
                    <tr>
                        <td colspan="10" style="text-align:center; color:#64748b;">No matching patient records found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($records as $row): ?>
                        <tr>
                            <td><?= $row['id'] ?></td>
                            <td><?= htmlspecialchars($row['source_page']) ?></td>
                            <td>
                                <strong><?= htmlspecialchars($row['patient_name']) ?></strong>
                                <?php if (!empty($row['patient_email'])): ?>
                                    <br><small><?= htmlspecialchars($row['patient_email']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($row['patient_phone']) ?></td>
                            <td><?= htmlspecialchars($row['treatment']) ?></td>
                            <td><?= htmlspecialchars($row['specialist']) ?></td>
                            <td>
                                <?= htmlspecialchars($row['preferred_date']) ?>
                                <?php if (!empty($row['time_slot'])): ?>
                                    <br><small><?= htmlspecialchars($row['time_slot']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge badge-<?= htmlspecialchars($row['status']) ?>">
                                    <?= htmlspecialchars($row['status']) ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($row['message'] ?? '') ?></td>
                            <td style="white-space:nowrap;">
                                <a href="admin.php?edit=<?= $row['id'] ?>" class="btn-edit">Edit</a>
                                <!-- <a href="admin.php?delete=<?= $row['id'] ?>" class="btn-del" onclick="return confirm('Are you sure you want to delete this patient record?');">Delete</a> -->
                            <a href="admin.php?delete=<?= $row['id'] ?>" class="btn-del" onclick="openDeleteModal(event, this.href)">Delete</a>
               
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>



<div id="deleteModal" class="modal-overlay" style="display: none;">
  <div class="modal-box">
    <h3>Confirm Deletion</h3>
    <p>Are you sure you want to delete this patient record?</p>
    <div class="modal-actions">
      <a id="confirmDeleteBtn" href="#" class="btn-modal-ok">OK</a>
      <button type="button" onclick="closeDeleteModal()" class="btn-modal-cancel">Cancel</button>
    </div>
  </div>
</div>







</body>
</html>
