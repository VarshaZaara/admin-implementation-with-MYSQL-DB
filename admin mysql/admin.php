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
    if (trim($_POST['username'] ?? '') === ADMIN_USER && trim($_POST['password'] ?? '') === ADMIN_PASS) {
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
    <title>Patient Appointments — Admin Dashboard</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f8fafc; margin: 0; padding: 20px; color: #1e293b; }
        .topbar { display: flex; justify-content: space-between; align-items: center; background: #0f766e; color: #fff; padding: 15px 25px; border-radius: 8px; }
        .topbar a { color: #fff; text-decoration: none; background: #dc2626; padding: 8px 14px; border-radius: 5px; font-size: 14px; }
        .card { background: #fff; padding: 20px; border-radius: 8px; margin-top: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); overflow-x: auto; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; margin-bottom: 14px; }
        .filter-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 10px; align-items: end; background: #f1f5f9; padding: 15px; border-radius: 6px; margin-bottom: 15px; }
        label { display: block; font-size: 13px; font-weight: bold; margin-bottom: 4px; color: #334155; }
        input, select { width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 5px; box-sizing: border-box; }
        button { background: #0f766e; color: #fff; border: none; padding: 10px 18px; border-radius: 5px; cursor: pointer; font-weight: bold; }
        button:hover { background: #115e59; }
        .btn-cancel { background: #64748b; color: #fff; padding: 9px 14px; text-decoration: none; border-radius: 5px; font-size: 13px; display: inline-block; text-align: center; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 14px; }
        th, td { border: 1px solid #e2e8f0; padding: 10px; text-align: left; }
        th { background: #f1f5f9; }
        .btn-edit { background: #0284c7; color: #fff; padding: 5px 10px; text-decoration: none; border-radius: 4px; font-size: 12px; display: inline-block; }
        .btn-del { background: #dc2626; color: #fff; padding: 5px 10px; text-decoration: none; border-radius: 4px; font-size: 12px; display: inline-block; }
        .msg { background: #ccfbf1; color: #0f766e; padding: 10px 15px; border-radius: 6px; margin-top: 15px; font-weight: bold; }
        .badge { padding: 3px 8px; border-radius: 12px; font-size: 12px; font-weight: bold; display: inline-block; }
        .badge-Pending { background: #fef3c7; color: #b45309; }
        .badge-Confirmed { background: #dcfce7; color: #15803d; }
        .badge-Completed { background: #dbeafe; color: #1d4ed8; }
        .badge-Cancelled { background: #fee2e2; color: #b91c1c; }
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
                    foreach ($treatments as $t) {
                        $sel = (($editRecord['treatment'] ?? '') === $t) ? 'selected' : '';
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

<!-- FILTER BAR + PATIENT APPOINTMENTS TABLE -->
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
        <div style="display:flex; gap:8px;">
            <button type="submit">Filter</button>
            <a href="admin.php" class="btn-cancel">Reset</a>
        </div>
    </form>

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
