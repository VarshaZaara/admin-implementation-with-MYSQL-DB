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
            $mail->Host       = 'https://gmail.com';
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

            $mail->isHTML(true);
            $mail->Subject = "Prem's Dental Care — Admin Account Recovery";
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
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Access — Prem's Dental Care</title>
    <link rel="stylesheet" href="admin.css" />
</head>
<body class="auth-body">
    <div class="login-box">
        <?php if ($viewMode === 'forgot'): ?>
            <h2>Recover Admin Account</h2>
            <?php if ($authError): ?><p class="err"><?= htmlspecialchars($authError) ?></p><?php endif; ?>
            <?php if ($authMsg): ?><div class="ok-msg"><?= $authMsg ?></div><?php endif; ?>
            <form method="POST">
                <input type="hidden" name="action" value="forgot">
                <input type="email" name="email" placeholder="Enter registered clinic email" required>
                <button type="submit">Send Recovery Link</button>
            </form>
            <div class="auth-links"><a href="admin.php">← Back to Login</a></div>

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
                <form method="POST">
                    <input type="hidden" name="action" value="reset_password">
                    <input type="hidden" name="token" value="<?= $tokenParam ?>">
                    <input type="text" name="new_username" value="<?= htmlspecialchars($resetUser['username']) ?>" placeholder="New Username" required>
                    <input type="password" name="new_password" placeholder="New Password (min 8 chars)" required>
                    <button type="submit">Update Username &amp; Password</button>
                </form>
            <?php else: ?>
                <p class="err">Invalid or expired reset link.</p>
            <?php endif; ?>
            <div class="auth-links"><a href="admin.php">← Back to Login</a></div>

        <?php else: ?>
            <h2>Prem's Dental Admin</h2>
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
        $flashMsg = 'New patient appointment added successfully.';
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
        $flashMsg = 'Patient record updated successfully.';
    } else {
        $flashError = implode('<br>', $errors);
    }
}

// 3. DELETE PATIENT RECORD
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM appointments WHERE id = :id");
    $stmt->execute([':id' => (int)$_GET['delete']]);
    header('Location: admin.php?deleted=1');
    exit;
}
if (isset($_GET['deleted'])) {
    $flashMsg = 'Patient record deleted.';
}

// Fetch record for editing if ?edit=ID is clicked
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
                <input type="text" name="patient_name" required value="<?= htmlspecialchars($formData['patient_name']) ?>">
            </div>
            <div>
                <label>Phone Number *</label>
                <input type="text" name="patient_phone" required value="<?= htmlspecialchars($formData['patient_phone']) ?>">
            </div>
            <div>
                <label>Email</label>
                <input type="email" name="patient_email" value="<?= htmlspecialchars($formData['patient_email']) ?>">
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
                                <a href="admin.php?delete=<?= $row['id'] ?>" class="btn-del" onclick="return confirm('Are you sure you want to delete this patient record?');">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>
