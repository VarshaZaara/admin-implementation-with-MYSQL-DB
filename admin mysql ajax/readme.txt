$mail->Password   = 'jepf jhhm hhzr iwfe'; // <-- Paste your real 16-char Gmail App Password here

admin
premkumar

http://localhost:8000/appointment.html
http://localhost:8000/Server/admin.php
http://localhost:8000/contact.html











recoverymail change in database

CHECK MYSQL80 SERVER IS RUNNING OR NOT IN SERVICES


How to Run Your Website Right Now (Without XAMPP)


Step 1: Enable pdo_mysql in php.ini (One-Time Check)

1. In your Command Prompt, run:cmd
php --ini
Use code with caution.
Look at the Loaded Configuration File path (for example, C:\php\php.ini).
2. Open that php.ini file in Notepad, press Ctrl + F, search for pdo_mysql, and make sure there is no semicolon (;) in front of it:ini
extension=pdo_mysql
Use code with caution.
(If you edit it, save the file.)

Step 2: Create the Database in MySQL

Open MySQL Workbench or MySQL Command Line Client, log in with your MySQL password, and run:
sql
CREATE DATABASE IF NOT EXISTS prems_dental_db;
USE prems_dental_db;

CREATE TABLE IF NOT EXISTS appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    source_page VARCHAR(50) DEFAULT 'Appointment Page',
    patient_name VARCHAR(100) NOT NULL,
    patient_phone VARCHAR(20) NOT NULL,
    patient_email VARCHAR(100) DEFAULT NULL,
    treatment VARCHAR(100) NOT NULL,
    specialist VARCHAR(100) DEFAULT 'Any Available Specialist',
    preferred_date DATE DEFAULT NULL,
    time_slot VARCHAR(30) DEFAULT NULL,
    message TEXT DEFAULT NULL,
    status VARCHAR(30) DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


Step 3: Set Your MySQL Password in db.php

Make sure db.php inside your project folder has your MySQL username and password:
php
<?php
$host     = 'localhost';
$dbname   = 'prems_dental_db';
$username = 'root';
$password = 'varsha'; // Put your MySQL password here

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>
Use code with caution.

Step 4: Start the Built-In PHP Server in Your Project Folder

1. In Command Prompt, navigate to your website folder (cd path\to\your\project-folder) and run:cmd
php -S localhost:8000
Use code with caution.
2. Keep that Command Prompt window open and visit in your browser:
	• Appointment Page: http://localhost:8000/appointment.html
	• Admin Dashboard: http://localhost:8000/admin.php
If you run into any error when starting php -S localhost:8000 or opening admin.php, let me know:
• Whether you already have MySQL installed on your computer
• Any error message shown in Command Prompt or the browser
I can help you fix it immediately.
Your php.ini is already configured properly—extension=pdo_mysql is active without a semicolon at the bottom of the file. You can close Notepad without changing anything.

Ready to Run Your Local Server Now

1. Verify MySQL is running: Open MySQL Workbench (or Windows Services -> MySQL80) and confirm your database prems_dental_db and table appointments are created.
2. Start PHP in your project folder: Open Command Prompt inside your project folder and run:cmd
php -S localhost:8000

PS C:\VARSHINI\admin mysql> php -l admin.php
No syntax errors detected in admin.php


3. Open in your browser:
	• Appointment Form: http://localhost:8000/appointment.html
	• Admin Dashboard: http://localhost:8000/admin.php
















































Step 1: Create the MySQL Database & User in GoDaddy cPanel

1. Log in to your GoDaddy Account -> My Products -> Web Hosting -> click Manage -> cPanel Admin.
2. Under the Databases section, click MySQL® Database Wizard.
3. Create a Database: Enter a name like dental (cPanel prefixes it automatically, e.g., cpaneluser_dental) -> click Next Step.
4. Create Database User: Enter a username (e.g., dentaladmin) and a strong password -> click Create User. (Save the full database name, full username, and password!)
5. Add User to Database: Check ALL PRIVILEGES -> click Make Changes -> Next Step.



Step 2: Create the appointments Table in phpMyAdmin

1. Go back to the cPanel home screen -> under Databases, click phpMyAdmin.
2. On the left sidebar, click your new database (cpaneluser_dental).
3. Click the SQL tab at the top, paste this query, and click Go:
sql
CREATE TABLE IF NOT EXISTS appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    source_page VARCHAR(50) DEFAULT 'Appointment Page',
    patient_name VARCHAR(100) NOT NULL,
    patient_phone VARCHAR(20) NOT NULL,
    patient_email VARCHAR(100) DEFAULT NULL,
    treatment VARCHAR(100) NOT NULL,
    specialist VARCHAR(100) DEFAULT 'Any Available Specialist',
    preferred_date DATE DEFAULT NULL,
    time_slot VARCHAR(30) DEFAULT NULL,
    message TEXT DEFAULT NULL,
    status VARCHAR(30) DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);






Step 3: Update db.php with Your GoDaddy Credentials

On GoDaddy cPanel, the database host is localhost. Update your db.php file with the exact names you created in Step 1:
php
<?php
// db.php
$host     = 'localhost';
$dbname   = 'cpaneluser_dental';      // Replace with your full cPanel DB name
$username = 'cpaneluser_dentaladmin'; // Replace with your full cPanel DB username
$password = 'YOUR_DB_PASSWORD';       // Replace with your DB user password

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>



Step 4: Upload Your Website & PHP Files to public_html

1. In cPanel, under Files, open File Manager.
2. Open the public_html folder on the left sidebar (remove any default comingsoon.html or placeholder file).
3. Click Upload and upload all your files directly into public_html:
	• index.html, appointment.html, contact.html, and all other HTML/CSS/JS/image folders
	• db.php
	• save_appointment.php
	• admin.php




Step 5: Verify Everything Works

1. Test Booking Flow: Visit https://yourdomain.com, submit a test appointment, and verify it saves into MySQL first and then opens WhatsApp (+91 9176620666).
2. Test Admin Panel: Visit https://yourdomain.com, log in (admin / PremDental@2026), and test Insert, Edit, and Delete.
3. Verify SEO Crawling: Upload a robots.txt file to public_html blocking /admin.php so Google and AI crawlers index your clinic pages without indexing your admin login:text
User-agent: *
Allow: /
Disallow: /admin.php



Here is both the updated Popup Modal JavaScript (#whatsappModalForm) so it saves to MySQL first before opening WhatsApp, and a ready-to-upload sitemap.xml + robots.txt for Google Search Console.

1. Updated Popup Modal Form JS (#whatsappModalForm)

In your appointment JavaScript file, replace the modalForm.addEventListener('submit', ...) block with this async version so popup bookings also save to save_appointment.php first:
javascript
modalForm.addEventListener('submit', async (e) => {
  e.preventDefault();
  e.stopImmediatePropagation();

  const name = mNameInput ? mNameInput.value.trim() : '';
  const phone = mPhoneInput ? mPhoneInput.value.trim() : '';
  const service = mServiceSelect ? mServiceSelect.value.trim() : '';
  const date = modalDateInput ? modalDateInput.value : today;

  const errors = {
    mNameError: validateName(name),
    mPhoneError: validatePhone(phone),
    mServiceError: validateService(service),
    mDateError: validateDate(date)
  };

  setFieldError(mNameInput, 'mNameError', errors.mNameError);
  setFieldError(mPhoneInput, 'mPhoneError', errors.mPhoneError);
  setFieldError(mServiceSelect, 'mServiceError', errors.mServiceError);
  setFieldError(modalDateInput, 'mDateError', errors.mDateError);

  if (Object.values(errors).some((msg) => msg !== '')) {
    const firstInvalid = modalForm.querySelector('.is-invalid');
    if (firstInvalid) firstInvalid.focus();
    return false;
  }

  // 1. FIRST: Save to MySQL Database
  try {
    const dbResponse = await fetch('save_appointment.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        source_page: 'Popup Modal',
        patient_name: name,
        patient_phone: phone,
        treatment: service,
        preferred_date: date
      })
    });

    if (!dbResponse.ok) throw new Error('Database save failed');

    // 2. SECOND: Open WhatsApp after MySQL save succeeds
    const msg =
      `Hello *Prem's Dental Care*, I would like to book an appointment:\n\n` +
      `👤 *Name:* ${name}\n` +
      `📞 *Phone:* ${phone}\n` +
      `🦷 *Service:* ${service}\n` +
      `📅 *Preferred Date:* ${date}`;

    const modalWhatsappURL = `${WA_BASE_URL}?text=${encodeURIComponent(msg)}`;

    window.open(modalWhatsappURL, '_blank', 'noopener,noreferrer');
    if (modal) modal.classList.add('hidden');
    modalForm.reset();
    if (modalDateInput) modalDateInput.value = today;
    return true;
  } catch (err) {
    alert('Could not save appointment to the server. Please try again or call +91 9176620666.');
    return false;
  }
});
Use code with caution.

2. Ready-to-Upload sitemap.xml

Save this as sitemap.xml inside your public_html folder. Replace https://yourdomain.com with your actual GoDaddy domain name, and adjust the .html filenames if any of yours have slightly different names:
xml
<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://sitemaps.org">
  <url>
    <loc>https://yourdomain.com</loc>
    <lastmod>2026-12-18</lastmod>
    <changefreq>weekly</changefreq>
    <priority>1.0</priority>
  </url>
  <url>
    <loc>https://yourdomain.com</loc>
    <lastmod>2026-12-18</lastmod>
    <changefreq>monthly</changefreq>
    <priority>0.8</priority>
  </url>
  <url>
    <loc>https://yourdomain.com</loc>
    <lastmod>2026-12-18</lastmod>
    <changefreq>weekly</changefreq>
    <priority>0.9</priority>
  </url>
  <url>
    <loc>https://yourdomain.com</loc>
    <lastmod>2026-12-18</lastmod>
    <changefreq>weekly</changefreq>
    <priority>0.9</priority>
  </url>
  <url>
    <loc>https://yourdomain.com</loc>
    <lastmod>2026-12-18</lastmod>
    <changefreq>monthly</changefreq>
    <priority>0.8</priority>
  </url>
</urlset>
Use code with caution.

3. Ready-to-Upload robots.txt

Save this as robots.txt inside public_html (replace https://yourdomain.com with your domain):
text
User-agent: *
Allow: /
Disallow: /admin.php
Disallow: /db.php
Disallow: /save_appointment.php

Sitemap: https://yourdomain.com/sitemap.xml
Use code with caution.

Next Step for Google Ranking

Once uploaded to GoDaddy public_html:
1. Open Google Search Console and add your domain.
2. Go to Sitemaps on the left menu, enter sitemap.xml, and click Submit.
If you'd like me to customize the sitemap.xml further, share:
• Your exact domain name
• The exact list of HTML page filenames in your project folder
I can generate the exact file ready to upload without needing any edits.































Quick Local Setup Checklist


1. Start Local MySQL & Apache (XAMPP)

C:\Users\varsh\scoop\apps\php\current\cli
extension_dir = "C:\Users\varsh\scoop\apps\php\current\ext"
extension=openssl
extension=curl
extension=pdo_mysql



C:\xampp\htdocs\premsdental\
Use code with caution.
Make sure these files sit together inside premsdental:
• index.html, appointment.html, contact.html, CSS/JS/images
• db.php
• save_appointment.php
• admin.php

3. Create the Database Locally

1. Open http://localhost/phpmyadmin in your browser.
2. Click the SQL tab, paste the CREATE DATABASE + CREATE TABLE query below, and click Go:
sql
CREATE DATABASE IF NOT EXISTS prems_dental_db;
USE prems_dental_db;

CREATE TABLE IF NOT EXISTS appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    source_page VARCHAR(50) DEFAULT 'Appointment Page',
    patient_name VARCHAR(100) NOT NULL,
    patient_phone VARCHAR(20) NOT NULL,
    patient_email VARCHAR(100) DEFAULT NULL,
    treatment VARCHAR(100) NOT NULL,
    specialist VARCHAR(100) DEFAULT 'Any Available Specialist',
    preferred_date DATE DEFAULT NULL,
    time_slot VARCHAR(30) DEFAULT NULL,
    message TEXT DEFAULT NULL,
    status VARCHAR(30) DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
Use code with caution.

4. Set Local Credentials in db.php

php
<?php
$host     = 'localhost';
$dbname   = 'prems_dental_db';
$username = 'root';
$password = ''; // Leave blank for default XAMPP, or enter your MySQL 8.0 root password

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>
Use code with caution.

5. Test Both Pages in Your Browser

• Patient Booking Test: http://localhost/premsdental/appointment.html -> Fill the form and click Book -> Verify it saves in MySQL first and opens WhatsApp.
• Admin Dashboard Test: http://localhost/premsdental/admin.php -> Log in with admin / PremDental@2026 -> Verify the new row appears, and test Insert, Edit, and Delete.
If you run into any error while testing locally, let me know:
• Whether you are using XAMPP, WAMP, or standalone MySQL 8.0 + PHP
• Any error message shown in the browser or browser console (F12)



































CREATE DATABASE IF NOT EXISTS prems_dental_db;
use prems_dental_db;


CREATE TABLE IF NOT EXISTS appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    source_page VARCHAR(50) DEFAULT 'Appointment Page',
    patient_name VARCHAR(100) NOT NULL,
    patient_phone VARCHAR(20) NOT NULL,
    patient_email VARCHAR(100) DEFAULT NULL,
    treatment VARCHAR(100) NOT NULL,
    specialist VARCHAR(100) DEFAULT 'Any Available Specialist',
    preferred_date DATE DEFAULT NULL,
    time_slot VARCHAR(30) DEFAULT NULL,
    message TEXT DEFAULT NULL,
    status VARCHAR(30) DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

Default login credentials (change them at the top of the file)
• Username: admin
• Password: PremDental@2026
























<?php
// admin.php
session_start();
require 'db.php';

// --- ADMIN CREDENTIALS (Change these!) ---
define('ADMIN_USER', 'admin');
define('ADMIN_PASS', 'PremDental@2026');

// Handle Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin.php');
    exit;
}

// Handle Login
$loginError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'login') {
    if ($_POST['username'] === ADMIN_USER && $_POST['password'] === ADMIN_PASS) {
        $_SESSION['admin_logged_in'] = true;
        header('Location: admin.php');
        exit;
    } else {
        $loginError = 'Invalid username or password.';
    }
}

// Show Login Screen if Not Logged In
if (empty($_SESSION['admin_logged_in'])):
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Login — Prem's Dental Care</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f0fdfa; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .login-box { background: #fff; padding: 30px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); width: 340px; }
        h2 { color: #0f766e; margin-top: 0; text-align: center; }
        input { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-box; }
        button { width: 100%; padding: 10px; background: #0f766e; color: #fff; border: none; border-radius: 6px; font-weight: bold; cursor: pointer; }
        button:hover { background: #115e59; }
        .err { color: #dc2626; font-size: 14px; text-align: center; }
    </style>
</head>
<body>
    <div class="login-box">
        <h2>Prem's Dental Admin</h2>
        <?php if ($loginError): ?><p class="err"><?= htmlspecialchars($loginError) ?></p><?php endif; ?>
        <form method="POST">
            <input type="hidden" name="action" value="login">
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit">Login</button>
        </form>
    </div>
</body>
</html>
<?php
exit;
endif;

// =========================================================
// LOGGED-IN CRUD OPERATIONS (INSERT, UPDATE, DELETE)
// =========================================================
$flashMsg = '';

// 1. INSERT NEW PATIENT RECORD
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'insert') {
    $stmt = $pdo->prepare("
        INSERT INTO appointments (source_page, patient_name, patient_phone, patient_email, treatment, specialist, preferred_date, time_slot, status, message)
        VALUES ('Admin Panel', :name, :phone, :email, :treatment, :specialist, :pdate, :tslot, :status, :msg)
    ");
    $stmt->execute([
        ':name'       => trim($_POST['patient_name']),
        ':phone'      => trim($_POST['patient_phone']),
        ':email'      => trim($_POST['patient_email'] ?? ''),
        ':treatment'  => trim($_POST['treatment']),
        ':specialist' => trim($_POST['specialist']),
        ':pdate'      => $_POST['preferred_date'] ?: date('Y-m-d'),
        ':tslot'      => trim($_POST['time_slot'] ?? ''),
        ':status'     => trim($_POST['status'] ?? 'Confirmed'),
        ':msg'        => trim($_POST['message'] ?? '')
    ]);
    $flashMsg = 'New patient appointment added successfully.';
}

// 2. UPDATE EXISTING PATIENT RECORD
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update') {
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
        ':phone'      => trim($_POST['patient_phone']),
        ':email'      => trim($_POST['patient_email'] ?? ''),
        ':treatment'  => trim($_POST['treatment']),
        ':specialist' => trim($_POST['specialist']),
        ':pdate'      => $_POST['preferred_date'],
        ':tslot'      => trim($_POST['time_slot'] ?? ''),
        ':status'     => trim($_POST['status']),
        ':msg'        => trim($_POST['message'] ?? '')
    ]);
    $flashMsg = 'Patient record updated successfully.';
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

// Fetch all records
$records = $pdo->query("SELECT * FROM appointments ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Patient Appointments — Admin Dashboard</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f8fafc; margin: 0; padding: 20px; color: #1e293b; }
        .topbar { display: flex; justify-content: space-between; align-items: center; background: #0f766e; color: #fff; padding: 15px 25px; border-radius: 8px; }
        .topbar a { color: #fff; text-decoration: none; background: #dc2626; padding: 8px 14px; border-radius: 5px; font-size: 14px; }
        .card { background: #fff; padding: 20px; border-radius: 8px; margin-top: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); overflow-x: auto; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; margin-bottom: 14px; }
        label { display: block; font-size: 13px; font-weight: bold; margin-bottom: 4px; color: #334155; }
        input, select { width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 5px; box-sizing: border-box; }
        button { background: #0f766e; color: #fff; border: none; padding: 10px 18px; border-radius: 5px; cursor: pointer; font-weight: bold; }
        button:hover { background: #115e59; }
        .btn-cancel { background: #64748b; color: #fff; padding: 10px 14px; text-decoration: none; border-radius: 5px; font-size: 14px; margin-left: 8px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; font-size: 14px; }
        th, td { border: 1px solid #e2e8f0; padding: 10px; text-align: left; }
        th { background: #f1f5f9; }
        .btn-edit { background: #0284c7; color: #fff; padding: 5px 10px; text-decoration: none; border-radius: 4px; font-size: 12px; display: inline-block; }
        .btn-del { background: #dc2626; color: #fff; padding: 5px 10px; text-decoration: none; border-radius: 4px; font-size: 12px; display: inline-block; }
        .msg { background: #ccfbf1; color: #0f766e; padding: 10px 15px; border-radius: 6px; margin-top: 15px; font-weight: bold; }
    </style>
</head>
<body>

<div class="topbar">
    <h2 style="margin:0;">Prem's Dental Care — Patient Records</h2>
    <a href="admin.php?logout=1">Logout</a>
</div>

<?php if ($flashMsg): ?>
    <div class="msg"><?= htmlspecialchars($flashMsg) ?></div>
<?php endif; ?>

<!-- INSERT / UPDATE FORM -->
<div class="card">
    <h3><?= $editRecord ? 'Edit Patient Appointment (#' . $editRecord['id'] . ')' : 'Add New Patient Appointment' ?></h3>
    <form method="POST">
        <input type="hidden" name="action" value="<?= $editRecord ? 'update' : 'insert' ?>">
        <?php if ($editRecord): ?>
            <input type="hidden" name="id" value="<?= $editRecord['id'] ?>">
        <?php endif; ?>

        <div class="grid">
            <div>
                <label>Patient Name *</label>
                <input type="text" name="patient_name" required value="<?= htmlspecialchars($editRecord['patient_name'] ?? '') ?>">
            </div>
            <div>
                <label>Phone Number *</label>
                <input type="text" name="patient_phone" required value="<?= htmlspecialchars($editRecord['patient_phone'] ?? '') ?>">
            </div>
            <div>
                <label>Email</label>
                <input type="email" name="patient_email" value="<?= htmlspecialchars($editRecord['patient_email'] ?? '') ?>">
            </div>
            <div>
                <label>Treatment *</label>
                <select name="treatment">
                    <?php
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
                    foreach ($treatments as $t) {
                        $sel = (($editRecord['treatment'] ?? '') === $t) ? 'selected' : '';
                        echo "<option value=\"" . htmlspecialchars($t) . "\" $sel>" . htmlspecialchars($t) . "</option>";
                    }
                    ?>
                </select>
            </div>
            <div>
                <label>Specialist</label>
                <select name="specialist">
                    <?php
                    $docs = [
                        'Any Available Specialist',
'Dr. Prem Kumar (Chief Dental Surgeon)',
'Dr. Monisha (Implants)'
];

foreach ($docs as $d) {
    $sel = (($editRecord['specialist'] ?? '') === $d) ? 'selected' : '';
    echo '<option value="' . htmlspecialchars($d) . '" ' . $sel . '>' . htmlspecialchars($d) . '</option>';
}
?>

                </select>
            </div>
            <div>
                <label>Preferred Date</label>
                <input type="date" name="preferred_date" value="<?= htmlspecialchars($editRecord['preferred_date'] ?? date('Y-m-d')) ?>">
            </div>
            <div>
                <label>Time Slot</label>
                <input type="text" name="time_slot" placeholder="e.g., 10:00 AM" value="<?= htmlspecialchars($editRecord['time_slot'] ?? '') ?>">
            </div>
            <div>
                <label>Status</label>
                <select name="status">
                    <?php
                    $statuses = ['Pending', 'Confirmed', 'Completed', 'Cancelled'];
                    foreach ($statuses as $s) {
                        $sel = (($editRecord['status'] ?? 'Pending') === $s) ? 'selected' : '';
                        echo '<option value="' . $s . '" ' . $sel . '>' . $s . '</option>';
                    }
                    ?>
                </select>
            </div>
            <div>
                <label>Notes / Message</label>
                <input type="text" name="message" placeholder="Optional notes" value="<?= htmlspecialchars($editRecord['message'] ?? '') ?>">
            </div>
        </div>

        <button type="submit"><?= $editRecord ? 'Update Patient Record' : 'Save Patient Record' ?></button>
        <?php if ($editRecord): ?>
            <a href="admin.php" class="btn-cancel">Cancel Edit</a>
        <?php endif; ?>
    </form>
</div>

<div class="card">
    <h3>All Patient Appointments (<?= count($records) ?>)</h3>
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
                    <td colspan="10" style="text-align:center; color:#64748b;">No patient records found yet.</td>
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
                        <td><strong><?= htmlspecialchars($row['status']) ?></strong></td>
                        <td><?= htmlspecialchars($row['message'] ?? '') ?></td>
                        <td>
                            <a href="admin.php?edit=<?= $row['id'] ?>" class="btn-edit">Edit</a>
                            <a href="admin.php?delete=<?= $row['id'] ?>" class="btn-del" onclick="return confirm('Delete this patient record?');">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

</body>
</html>

