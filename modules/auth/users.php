<?php
require_once __DIR__ . '/auth_check.php';
require_role(['ADMIN']);
require_once __DIR__ . '/../../config/database.php';

$pageTitle = 'Manajemen Users | OBE SIAKAD';
$flashSuccess = '';
$flashError   = '';

// Proses Aksi POST (Create, Update, Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $userId        = (int)($_POST['user_id'] ?? 0);
        $username      = trim($_POST['username'] ?? '');
        $email         = trim($_POST['email'] ?? '');
        $password      = $_POST['password'] ?? '';
        $accountStatus = $_POST['account_status'] ?? 'ACTIVE';
        $linkType      = $_POST['link_type'] ?? 'none'; // none | lecturer | student
        $lecturerId    = ($linkType === 'lecturer' && !empty($_POST['lecturer_id'])) ? (int)$_POST['lecturer_id'] : null;
        $studentId     = ($linkType === 'student' && !empty($_POST['student_id'])) ? (int)$_POST['student_id'] : null;
        $selectedRoles = array_map('intval', $_POST['roles'] ?? []);

        $allowedStatus = ['ACTIVE', 'INACTIVE', 'LOCKED'];
        if (!in_array($accountStatus, $allowedStatus, true)) {
            $accountStatus = 'ACTIVE';
        }

        if ($username === '' || $email === '') {
            $flashError = 'Username dan email wajib diisi.';
        } elseif ($action === 'create' && strlen($password) < 6) {
            $flashError = 'Password minimal 6 karakter.';
        } elseif ($linkType === 'lecturer' && $lecturerId === null) {
            $flashError = 'Pilih data dosen atau ubah relasi ke Tidak Ada.';
        } elseif ($linkType === 'student' && $studentId === null) {
            $flashError = 'Pilih data mahasiswa atau ubah relasi ke Tidak Ada.';
        } else {
            try {
                $conn->begin_transaction();

                if ($action === 'create') {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare(
                        "INSERT INTO app_users (username, email, password_hash, lecturer_id, student_id, account_status)
                         VALUES (?, ?, ?, ?, ?, ?)"
                    );
                    $stmt->bind_param('sssiis', $username, $email, $hash, $lecturerId, $studentId, $accountStatus);
                    $stmt->execute();
                    $userId = $stmt->insert_id;
                    $stmt->close();
                    $flashSuccess = 'User baru berhasil ditambahkan.';
                } else {
                    if ($password !== '') {
                        if (strlen($password) < 6) {
                            throw new RuntimeException('Password baru minimal 6 karakter.');
                        }
                        $hash = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $conn->prepare(
                            "UPDATE app_users
                             SET username = ?, email = ?, password_hash = ?, lecturer_id = ?, student_id = ?, account_status = ?
                             WHERE user_id = ?"
                        );
                        $stmt->bind_param('sssiisi', $username, $email, $hash, $lecturerId, $studentId, $accountStatus, $userId);
                    } else {
                        $stmt = $conn->prepare(
                            "UPDATE app_users
                             SET username = ?, email = ?, lecturer_id = ?, student_id = ?, account_status = ?
                             WHERE user_id = ?"
                        );
                        $stmt->bind_param('ssiisi', $username, $email, $lecturerId, $studentId, $accountStatus, $userId);
                    }
                    $stmt->execute();
                    $stmt->close();
                    $flashSuccess = 'Data user berhasil diperbarui.';
                }

                // Sinkronisasi user_roles
                $delRole = $conn->prepare("DELETE FROM user_roles WHERE user_id = ?");
                $delRole->bind_param('i', $userId);
                $delRole->execute();
                $delRole->close();

                if (!empty($selectedRoles)) {
                    $insRole = $conn->prepare(
                        "INSERT INTO user_roles (user_id, role_id, assigned_by_user_id) VALUES (?, ?, ?)"
                    );
                    $assignedBy = (int)$_SESSION['user_id'];
                    foreach (array_unique($selectedRoles) as $roleId) {
                        $insRole->bind_param('iii', $userId, $roleId, $assignedBy);
                        $insRole->execute();
                    }
                    $insRole->close();
                }

                $conn->commit();
            } catch (Throwable $e) {
                $conn->rollback();
                $flashSuccess = '';
                $flashError = 'Gagal menyimpan user: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'delete') {
        $userId = (int)($_POST['user_id'] ?? 0);
        if ($userId === (int)$_SESSION['user_id']) {
            $flashError = 'Anda tidak bisa menghapus akun yang sedang digunakan.';
        } else {
            $stmt = $conn->prepare("DELETE FROM app_users WHERE user_id = ?");
            $stmt->bind_param('i', $userId);
            if ($stmt->execute()) {
                $flashSuccess = 'User berhasil dihapus.';
            } else {
                $flashError = 'Gagal menghapus user: ' . $stmt->error;
            }
            $stmt->close();
        }
    }
}

// Ambil master data untuk dropdown/checkbox
$rolesList = $conn->query("SELECT role_id, role_code, role_name FROM roles ORDER BY role_code")->fetch_all(MYSQLI_ASSOC);
$lecturersList = $conn->query("SELECT lecturer_id, employee_no, full_name FROM lecturers ORDER BY full_name")->fetch_all(MYSQLI_ASSOC);
$studentsList  = $conn->query("SELECT student_id, student_no, full_name FROM students ORDER BY full_name")->fetch_all(MYSQLI_ASSOC);

// Ambil daftar user beserta role-nya
$usersSql = "
    SELECT u.user_id, u.username, u.email, u.lecturer_id, u.student_id, u.account_status,
           u.last_login_at, u.created_at,
           l.full_name AS lecturer_name, s.full_name AS student_name,
           GROUP_CONCAT(r.role_code ORDER BY r.role_code SEPARATOR ', ') AS role_codes,
           GROUP_CONCAT(r.role_id) AS role_ids
    FROM app_users u
    LEFT JOIN lecturers l ON l.lecturer_id = u.lecturer_id
    LEFT JOIN students s ON s.student_id = u.student_id
    LEFT JOIN user_roles ur ON ur.user_id = u.user_id
    LEFT JOIN roles r ON r.role_id = ur.role_id
    GROUP BY u.user_id
    ORDER BY u.user_id ASC
";
$users = $conn->query($usersSql)->fetch_all(MYSQLI_ASSOC);

include __DIR__ . '/../../layouts/header.php';
include __DIR__ . '/../../layouts/sidebar.php';
?>

<div class="content-wrapper">
  <section class="content-header">
    <div class="container-fluid d-flex justify-content-between align-items-center">
      <h1>Manajemen Users</h1>
      <div>
        <a href="roles.php" class="btn btn-outline-primary mr-1"><i class="fas fa-user-tag"></i> Kelola Roles</a>
        <button class="btn btn-primary" data-toggle="modal" data-target="#userModal" onclick="openCreateModal()">
          <i class="fas fa-plus"></i> Tambah User
        </button>
      </div>
    </div>
  </section>

  <section class="content">
    <div class="container-fluid">
      <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show">
          <?= htmlspecialchars($flashSuccess) ?>
          <button type="button" class="close" data-dismiss="alert">&times;</button>
        </div>
      <?php endif; ?>
      <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show">
          <?= htmlspecialchars($flashError) ?>
          <button type="button" class="close" data-dismiss="alert">&times;</button>
        </div>
      <?php endif; ?>

      <div class="card">
        <div class="card-body table-responsive p-0">
          <table class="table table-hover table-striped mb-0">
            <thead>
              <tr>
                <th>ID</th>
                <th>Username</th>
                <th>Email</th>
                <th>Roles</th>
                <th>Relasi Profil</th>
                <th>Status</th>
                <th>Login Terakhir</th>
                <th width="160">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($users as $u): ?>
                <tr>
                  <td><?= (int)$u['user_id'] ?></td>
                  <td><strong><?= htmlspecialchars($u['username']) ?></strong></td>
                  <td><?= htmlspecialchars($u['email']) ?></td>
                  <td><?= htmlspecialchars($u['role_codes'] ?? '-') ?></td>
                  <td>
                    <?php if ($u['lecturer_name']): ?>
                      <span class="badge badge-info">Dosen</span> <?= htmlspecialchars($u['lecturer_name']) ?>
                    <?php elseif ($u['student_name']): ?>
                      <span class="badge badge-success">Mahasiswa</span> <?= htmlspecialchars($u['student_name']) ?>
                    <?php else: ?>
                      <span class="text-muted">-</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php
                      $badge = $u['account_status'] === 'ACTIVE' ? 'success' : ($u['account_status'] === 'LOCKED' ? 'danger' : 'secondary');
                    ?>
                    <span class="badge badge-<?= $badge ?>"><?= htmlspecialchars($u['account_status']) ?></span>
                  </td>
                  <td><?= htmlspecialchars($u['last_login_at'] ?? 'Belum pernah') ?></td>
                  <td>
                    <button type="button" class="btn btn-sm btn-info" title="Preview" onclick='openPreviewModal(<?= json_encode($u) ?>)'>
                      <i class="fas fa-eye"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-warning" title="Edit" onclick='openEditModal(<?= json_encode($u) ?>)'>
                      <i class="fas fa-edit"></i>
                    </button>
                    <?php if ((int)$u['user_id'] !== (int)$_SESSION['user_id']): ?>
                      <form method="post" class="d-inline" onsubmit="return confirm('Hapus user ini?')">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                        <button type="submit" class="btn btn-sm btn-danger" title="Hapus"><i class="fas fa-trash"></i></button>
                      </form>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </section>
</div>

<!-- Modal Tambah / Edit User -->
<div class="modal fade" id="userModal" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-lg" role="document">
    <form method="post" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="userModalTitle">Tambah User</h5>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="action" id="formAction" value="create">
        <input type="hidden" name="user_id" id="formUserId" value="">

        <div class="form-row">
          <div class="form-group col-md-6">
            <label>Username</label>
            <input type="text" name="username" id="formUsername" class="form-control" required>
          </div>
          <div class="form-group col-md-6">
            <label>Email</label>
            <input type="email" name="email" id="formEmail" class="form-control" required>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group col-md-6">
            <label>Password <small class="text-muted" id="pwdHint">(wajib, min. 6 karakter)</small></label>
            <input type="password" name="password" id="formPassword" class="form-control">
          </div>
          <div class="form-group col-md-6">
            <label>Status Akun</label>
            <select name="account_status" id="formStatus" class="form-control">
              <option value="ACTIVE">ACTIVE</option>
              <option value="INACTIVE">INACTIVE</option>
              <option value="LOCKED">LOCKED</option>
            </select>
          </div>
        </div>

        <div class="form-group">
          <label>Roles</label><br>
          <?php foreach ($rolesList as $r): ?>
            <div class="custom-control custom-checkbox custom-control-inline">
              <input type="checkbox" class="custom-control-input role-checkbox" name="roles[]" value="<?= (int)$r['role_id'] ?>" id="role_<?= (int)$r['role_id'] ?>">
              <label class="custom-control-label" for="role_<?= (int)$r['role_id'] ?>">
                <?= htmlspecialchars($r['role_code']) ?> (<?= htmlspecialchars($r['role_name']) ?>)
              </label>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="form-row">
          <div class="form-group col-md-4">
            <label>Hubungkan ke Profil</label>
            <select name="link_type" id="formLinkType" class="form-control" onchange="toggleLinkSelect()">
              <option value="none">Tidak Ada</option>
              <option value="lecturer">Dosen</option>
              <option value="student">Mahasiswa</option>
            </select>
          </div>
          <div class="form-group col-md-8" id="lecturerSelectWrap" style="display:none;">
            <label>Pilih Dosen</label>
            <select name="lecturer_id" id="formLecturerId" class="form-control">
              <option value="">-- Pilih Dosen --</option>
              <?php foreach ($lecturersList as $l): ?>
                <option value="<?= (int)$l['lecturer_id'] ?>">
                  <?= htmlspecialchars($l['employee_no'] . ' - ' . $l['full_name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group col-md-8" id="studentSelectWrap" style="display:none;">
            <label>Pilih Mahasiswa</label>
            <select name="student_id" id="formStudentId" class="form-control">
              <option value="">-- Pilih Mahasiswa --</option>
              <?php foreach ($studentsList as $s): ?>
                <option value="<?= (int)$s['student_id'] ?>">
                  <?= htmlspecialchars($s['student_no'] . ' - ' . $s['full_name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Preview User -->
<div class="modal fade" id="previewModal" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Detail User</h5>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>
      <div class="modal-body">
        <table class="table table-bordered table-sm mb-0">
          <tr><th width="140">Username</th><td id="pvUsername"></td></tr>
          <tr><th>Email</th><td id="pvEmail"></td></tr>
          <tr><th>Status</th><td id="pvStatus"></td></tr>
          <tr><th>Roles</th><td id="pvRoles"></td></tr>
          <tr><th>Profil Terkait</th><td id="pvProfile"></td></tr>
          <tr><th>Login Terakhir</th><td id="pvLastLogin"></td></tr>
          <tr><th>Dibuat Pada</th><td id="pvCreatedAt"></td></tr>
        </table>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<script>
function toggleLinkSelect() {
  const type = document.getElementById('formLinkType').value;
  document.getElementById('lecturerSelectWrap').style.display = (type === 'lecturer') ? 'block' : 'none';
  document.getElementById('studentSelectWrap').style.display  = (type === 'student')  ? 'block' : 'none';
}

function openCreateModal() {
  document.getElementById('userModalTitle').textContent = 'Tambah User';
  document.getElementById('formAction').value = 'create';
  document.getElementById('formUserId').value = '';
  document.getElementById('formUsername').value = '';
  document.getElementById('formEmail').value = '';
  document.getElementById('formPassword').value = '';
  document.getElementById('formPassword').required = true;
  document.getElementById('pwdHint').textContent = '(wajib, min. 6 karakter)';
  document.getElementById('formStatus').value = 'ACTIVE';
  document.getElementById('formLinkType').value = 'none';
  document.getElementById('formLecturerId').value = '';
  document.getElementById('formStudentId').value = '';
  document.querySelectorAll('.role-checkbox').forEach(cb => cb.checked = false);
  toggleLinkSelect();
}

function openEditModal(u) {
  document.getElementById('userModalTitle').textContent = 'Edit User';
  document.getElementById('formAction').value = 'update';
  document.getElementById('formUserId').value = u.user_id;
  document.getElementById('formUsername').value = u.username;
  document.getElementById('formEmail').value = u.email;
  document.getElementById('formPassword').value = '';
  document.getElementById('formPassword').required = false;
  document.getElementById('pwdHint').textContent = '(kosongkan jika tidak diubah)';
  document.getElementById('formStatus').value = u.account_status;

  if (u.lecturer_id) {
    document.getElementById('formLinkType').value = 'lecturer';
    document.getElementById('formLecturerId').value = u.lecturer_id;
  } else if (u.student_id) {
    document.getElementById('formLinkType').value = 'student';
    document.getElementById('formStudentId').value = u.student_id;
  } else {
    document.getElementById('formLinkType').value = 'none';
    document.getElementById('formLecturerId').value = '';
    document.getElementById('formStudentId').value = '';
  }
  toggleLinkSelect();

  const ids = u.role_ids ? String(u.role_ids).split(',') : [];
  document.querySelectorAll('.role-checkbox').forEach(cb => {
    cb.checked = ids.includes(String(cb.value));
  });

  $('#userModal').modal('show');
}

function openPreviewModal(u) {
  document.getElementById('pvUsername').textContent = u.username;
  document.getElementById('pvEmail').textContent = u.email;
  document.getElementById('pvStatus').textContent = u.account_status;
  document.getElementById('pvRoles').textContent = u.role_codes || '-';
  document.getElementById('pvProfile').textContent = u.lecturer_name ? 'Dosen: ' + u.lecturer_name : (u.student_name ? 'Mahasiswa: ' + u.student_name : '-');
  document.getElementById('pvLastLogin').textContent = u.last_login_at || 'Belum pernah';
  document.getElementById('pvCreatedAt').textContent = u.created_at;
  $('#previewModal').modal('show');
}
</script>

<?php include __DIR__ . '/../../layouts/footer.php'; ?>