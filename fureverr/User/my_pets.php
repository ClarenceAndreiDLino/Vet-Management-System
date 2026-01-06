<?php
session_start();
if (!isset($_SESSION['display_name'])) { header('Location: ../Register/index.php'); exit(); }
$role = $_SESSION['role'] ?? 'User';
if ($role !== 'User') { header('Location: ../Register/dashboard.php'); exit(); }

$displayName = $_SESSION['display_name'];

require_once '../Register/config.php';
$db = getDatabaseConnection();

if ($db && !$db->connect_error) {
    $db->query("CREATE TABLE IF NOT EXISTS pet (
        PetID INT AUTO_INCREMENT PRIMARY KEY,
        Name VARCHAR(80) NOT NULL,
        Species VARCHAR(40) NOT NULL,
        Age VARCHAR(20) NOT NULL,
        Gender VARCHAR(10) NOT NULL,
        OwnerName VARCHAR(80) NULL,
        INDEX idx_pet_owner (OwnerName)
    )");
    // Ensure OwnerName column exists for older databases
    $colCheck = $db->query("SHOW COLUMNS FROM pet LIKE 'OwnerName'");
    if ($colCheck && $colCheck->num_rows === 0) {
        $db->query("ALTER TABLE pet ADD COLUMN OwnerName VARCHAR(80) NULL");
        $db->query("CREATE INDEX idx_pet_owner ON pet (OwnerName)");
    }
}

$message = '';
if (isset($_GET['status'])) {
    
    if ($_GET['status'] === 'bad') { $message = 'Please complete all required fields.'; }
    
}

// Handle delete
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id']) && !$db->connect_error) {
    $id = (int)$_GET['id'];
    $stmt = $db->prepare("DELETE FROM pet WHERE PetID=? AND OwnerName=?");
    if ($stmt) { $stmt->bind_param('is', $id, $displayName); $stmt->execute(); $stmt->close(); }
    header('Location: my_pets.php?status=deleted'); exit();
}

// Handle create
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$db->connect_error) {
    $name = trim($_POST['name'] ?? '');
    $species = trim($_POST['species'] ?? '');
    $age = trim($_POST['age'] ?? '');
    $gender = trim($_POST['gender'] ?? '');
    if ($name !== '' && $species !== '' && $age !== '' && $gender !== '') {
        $ins = $db->prepare("INSERT INTO pet (Name, Species, Age, Gender, OwnerName) VALUES (?,?,?,?,?)");
        if ($ins) { $ins->bind_param('sssss', $name, $species, $age, $gender, $displayName); $ins->execute(); $ins->close(); }
        header('Location: my_pets.php?status=ok'); exit();
    } else { header('Location: my_pets.php?status=bad'); exit(); }
}

// Load pets for this owner
$pets = [];
if ($db && !$db->connect_error) {
    $stmt = $db->prepare("SELECT * FROM pet WHERE OwnerName = ? ORDER BY PetID DESC");
    if ($stmt) { $stmt->bind_param('s', $displayName); $stmt->execute(); $res = $stmt->get_result(); while ($r = $res->fetch_assoc()) { $pets[] = $r; } $stmt->close(); }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Pets - Furever Care</title>
    <link rel="stylesheet" href="../styles.css">
    <style>
        /* Base tokens and shared components to mirror superadmin/dashboard */
        :root { --primary-color:#2e5f3e; --primary-dark:#1f4d32; --primary-light:#e6f3ec; --secondary-color:#10B981; --secondary-light:#D1FAE5; --text-primary:#111827; --text-secondary:#4B5563; --bg-primary:#FFFFFF; --bg-secondary:#F9FAFB; --border-color:#E5E7EB; }
        .btn { padding: 12px 20px; border-radius: 8px; font-weight: 600; text-decoration: none; display: inline-block; transition: all .25s ease-in-out; border: none; cursor: pointer; }
        .btn-primary { background: linear-gradient(135deg, var(--primary-color), var(--primary-dark)); color: #fff; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(31,77,50,.25); }
        .btn-outline { background: transparent; color: var(--primary-color); border: 2px solid var(--primary-color); }
        .btn-outline:hover { background: var(--primary-color); color: #fff; }
        .btn-sm { padding: 8px 16px; font-size: 13px; }
        .btn-pill { border-radius: 25px; }
        .btn-auto { width: auto; }
        .badge { display:inline-block; padding:6px 10px; border-radius:999px; font-size:12px; font-weight:600; }
        .badge.user { background: var(--primary-light); color: var(--primary-color); }
        .toolbar { display:flex; gap:8px; justify-content:flex-end; align-items:center; }
        .dash-content{ background: var(--bg-secondary); padding:24px; }
        .page-head{background:#f3fbf6;border-radius:12px;padding:16px 20px;display:flex;justify-content:space-between;align-items:center;box-shadow:0 6px 24px rgba(0,0,0,0.06)}
        .search-box{display:flex;gap:10px;align-items:center}
        .search-box input{border:1px solid #ced4da;border-radius:10px;padding:10px 12px;width:280px;height:42px}
        .pet-form{background:#fff;border:1px solid #e2ece5;border-radius:12px;padding:16px;margin:14px 0;box-shadow:0 6px 24px rgba(0,0,0,0.06)}
        .pet-form .row{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px}
        .table-wrap{margin-top:18px;border-radius:12px;overflow:hidden;box-shadow:0 6px 24px rgba(0,0,0,0.06)}
        .table th{background:#f8f9fa;font-weight:600;color:#1f3626}
        .pill{display:inline-block;padding:6px 12px;border-radius:999px;font-size:12px;font-weight:700;background:#eaf5ef;color:#1f3626}
        .empty-state{display:flex;flex-direction:column;align-items:center;gap:8px;padding:40px 16px;color:#6b7a71}
        .empty-state .emoji{font-size:40px}
        .actions-group .btn{min-width:auto;padding:8px 12px}
        @media (max-width:640px){.search-box input{width:200px}}
        /* Sidebar styles (consistent with dashboard/superadmin) */
        .dash-sidebar { background: var(--bg-primary); border-radius: 12px; border: 1px solid #E5E7EB; padding: 20px; }
        .dash-side-title { font-weight: 700; color: #111827; margin-bottom: 16px; font-size: 1.2rem; }
        .dash-link { display: block; padding: 12px 16px; color: #111827; text-decoration: none; border-radius: 8px; transition: all 0.25s ease-in-out; margin-bottom: 6px; font-weight: 500; position: relative; }
        .dash-link:hover { background: #F9FAFB; transform: translateX(2px); }
        .dash-link.active { background: #D1FAE5; color: #10B981; font-weight: 600; box-shadow: 0 1px 2px rgba(0,0,0,0.05); border-left: 4px solid #10B981; }
        .dash-link.active::before { content:''; position:absolute; left:0; top:0; height:100%; width:4px; background:#10B981; border-radius:0 6px 6px 0; }
    </style>
</head>
<body>
    <div class="container dash-shell" style="max-width: 1600px; width: 95vw;">
        <div class="dash-topbar">
            <a href="../Register/landing.html" class="dash-brand"><img src="../images/furever-logo-new.svg" alt="Furever Care" style="height:28px; width:auto;" /></a>
            <div class="toolbar">
                <span class="badge <?php echo strtolower($role); ?>"><?php echo htmlspecialchars($role); ?></span>
                <a class="btn btn-auto btn-outline btn-pill" href="../Register/logout.php">Logout</a>
            </div>
        </div>

        <div class="dash-grid">
            <aside class="dash-sidebar">
                <div class="dash-side-title">Vet Dashboard</div>
                <a class="dash-link<?php echo basename($_SERVER['PHP_SELF']) === 'patients_dashboard.php' ? ' active' : ''; ?>" href="patients_dashboard.php">Dashboard</a>
                <a class="dash-link<?php echo basename($_SERVER['PHP_SELF']) === 'my_pets.php' ? ' active' : ''; ?>" href="my_pets.php">My Pets</a>
                <a class="dash-link<?php echo basename($_SERVER['PHP_SELF']) === 'client_appointments.php' ? ' active' : ''; ?>" href="client_appointments.php">Book Appointment</a>
                <a class="dash-link" href="../Register/logout.php">Logout</a>
                <div class="side-profile">
                    <div class="avatar"><?php echo strtoupper(substr($displayName,0,1)); ?></div>
                    <div class="name"><?php echo htmlspecialchars($displayName); ?></div>
                    <div class="role"><?php echo htmlspecialchars($role); ?></div>
                </div>
            </aside>

            <main class="dash-content">
                <div class="page-head">
                    <div>
                        <div style="font-size:18px; font-weight:800; color:#1f3626;">My Pets</div>
                    </div>
                    <div class="search-box">
                        <a href="#" class="btn btn-primary btn-pill btn-auto" onclick="togglePetForm(); return false;">+ Register New Pet</a>
                    </div>
                </div>

                <?php if ($message): ?>
                    <div class="section-text" style="margin:12px 0; color:#1f3626;">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <form id="petForm" method="post" class="pet-form" style="display:none;">
                    <div class="row">
                        <div>
                            <label class="form-label">Pet Name</label>
                            <input class="form-input" name="name" placeholder="e.g., Buddy" required />
                        </div>
                        <div>
                            <label class="form-label">Species</label>
                            <input class="form-input" name="species" placeholder="Dog/Cat/etc" required />
                        </div>
                        <div>
                            <label class="form-label">Age</label>
                            <input class="form-input" name="age" placeholder="e.g., 3" required />
                        </div>
                        <div>
                            <label class="form-label">Gender</label>
                            <select class="form-input" name="gender" required>
                                <option value="">Select</option>
                                <option>Male</option>
                                <option>Female</option>
                            </select>
                        </div>
                    </div>
                    <div style="margin-top:20px; display: flex; gap: 12px;">
                        <button class="btn btn-primary btn-pill" type="submit">Save Pet</button>
                        <button type="button" class="btn btn-outline btn-pill" onclick="togglePetForm()">Cancel</button>
                    </div>
                </form>

                <?php if (empty($pets)): ?>
                    <div class="empty-state">
                        <div class="emoji">🐾</div>
                        <div style="font-weight:700; color:#1f3626;">No pets yet</div>
                        <div style="font-size:13px">Register your first pet to get started.</div>
                    </div>
                <?php else: ?>
                    <div class="table-wrap" id="pets">
                        <table class="table">
                            <thead>
                                <tr><th>Pet Name</th><th>Species</th><th>Age</th><th>Gender</th><th>Actions</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pets as $p): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($p['Name']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($p['Species']); ?></td>
                                        <td><?php echo htmlspecialchars($p['Age']); ?></td>
                                        <td><?php echo htmlspecialchars($p['Gender']); ?></td>
                                        <td class="actions-group">
                                            <a class="btn btn-delete btn-sm btn-pill" href="#" onclick="confirmDelete(<?php echo $p['PetID']; ?>, '<?php echo addslashes(htmlspecialchars($p['Name'])); ?>'); return false;">Delete</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <script>
        function togglePetForm(){
            var f = document.getElementById('petForm');
            f.style.display = (f.style.display==='none' || f.style.display==='') ? 'block' : 'none';
        }
        
        function confirmDelete(id, name){
            if (confirm('Delete ' + name + '?')) { window.location.href = 'my_pets.php?action=delete&id=' + id; }
        }
    </script>
</body>
</html>


