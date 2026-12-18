<?php
require_once __DIR__ . '/auth_check.php';
require_role(['ADMIN']);
require_once __DIR__ . '/../../config/database.php';

$pageTitle = 'Manajemen Roles | OBE SIAKAD';
$flashSuccess = '';
$flashError   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $roleId      = (int)($_POST['role_id'] ?? 0);
        $roleCode    = strtoupper(trim($_POST['role_code'] ?? ''));
        $roleName    = trim($_POST['role_name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($roleCode === '' || $roleName === '') {
            $flashError = 'Kode role dan nama role wajib diisi.';
        } else {
            try {
                if ($action === 'create') {
                    $stmt = $conn->prepare("INSERT INTO roles (role_code, role_name, description) VALUES (?, ?, ?)");
                    $stmt->bind_param('sss', $roleCode, $roleName, $description);
                    $stmt->execute();
                    $stmt->close();
                    $flashSuccess = 'Role baru berhasil ditambahkan.';
                } else {
                    $stmt = $conn->prepare("UPDATE roles SET role_code = ?, role_name = ?, description = ? WHERE role_id = ?");
                    $stmt->bind_param('sssi', $roleCode, $roleName, $description, $roleId);
                    $stmt->execute();
                    $stmt->close();
                    $flashSuccess = 'Role berhasil diperbarui.';
                }
            } catch (Throwable $e) {
                $flashError = 'Gagal menyimpan role: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'delete') {
        $roleId = (int)($_POST['role_id'] ?? 0);
        try {
            $stmt = $conn->prepare("DELETE FROM roles WHERE role_id = ?");
            $stmt->bind_param('i', $roleId);
            $stmt->execute();
            $stmt->close();
            $flashSuccess = 'Role berhasil dihapus.';
        } catch (Throwable $e) {
            $flashError = 'Role tidak bisa dihapus karena masih digunakan oleh user.';
        }
    }
}

$roles = $conn->query("
    SELECT r.role_id, r.role_code, r.role_name, r.description, COUNT(ur.user_id) AS total_users
    FROM roles r
    LEFT JOIN user_roles ur ON ur.role_id = r.role_id
    GROUP BY r.role_id
    ORDER BY r.role_id ASC
")->fetch_all(MYSQLI_ASSOC);

include __DIR__ . '/../../layouts/header.php';
include __DIR__ . '/../../layouts/sidebar.php';
?>

<div class="content-wrapper">
  <section class="content-header">
    <div class="container-fluid d-flex justify-content-between align-items-center">
      <h1>Manajemen Roles</h1>
      <div>
        <a href="users.php" class="btn btn-outline-secondary mr-1"><i class="fas fa-arrow-left"></i> Kembali ke Users</a>
        <button class="btn btn-primary" data-toggle="modal" data-target="#roleModal" onclick="openCreateRole()">
          <i class="fas fa-plus"></i> Tambah Role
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
                <th>Kode Role</th>
                <th>Nama Role</th>
                <th>Deskripsi</th>
                <th>Jumlah User</th>
                <th width="160">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($roles as $r): ?>
                <tr>
                  <td><?= (int)$r['role_id'] ?></td>
                  <td><span class="badge badge-primary"><?= htmlspecialchars($r['role_code']) ?></span></td>
                  <td><?= htmlspecialchars($r['role_name']) ?></td>
                  <td><?= htmlspecialchars($r['description'] ?? '-') ?></td>
                  <td><?= (int)$r['total_users'] ?></td>
                  <td>
                    <button type="button" class="btn btn-sm btn-info" title="Preview" onclick='openPreviewRole(<?= json_encode($r) ?>)'>
                      <i class="fas fa-eye"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-warning" title="Edit" onclick='openEditRole(<?= json_encode($r) ?>)'>
                      <i class="fas fa-edit"></i>
                    </button>
                    <form method="post" class="d-inline" onsubmit="return confirm('Hapus role ini?')">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="role_id" value="<?= (int)$r['role_id'] ?>">
                      <button type="submit" class="btn btn-sm btn-danger" title="Hapus"><i class="fas fa-trash"></i></button>
                    </form>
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

<!-- Modal Tambah / Edit Role -->
<div class="modal fade" id="roleModal" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <form method="post" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="roleModalTitle">Tambah Role</h5>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="action" id="roleAction" value="create">
        <input type="hidden" name="role_id" id="roleId" value="">
        <div class="form-group">
          <label>Kode Role</label>
          <input type="text" name="role_code" id="roleCode" class="form-control" placeholder="Contoh: KAPRODI" required>
        </div>
        <div class="form-group">
          <label>Nama Role</label>
          <input type="text" name="role_name" id="roleName" class="form-control" placeholder="Contoh: Kepala Program Studi" required>
        </div>
        <div class="form-group">
          <label>Deskripsi</label>
          <textarea name="description" id="roleDesc" class="form-control" rows="3"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Preview Role -->
<div class="modal fade" id="rolePreviewModal" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Detail Role</h5>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>
      <div class="modal-body">
        <table class="table table-bordered table-sm mb-0">
          <tr><th width="130">Kode Role</th><td id="pvRoleCode"></td></tr>
          <tr><th>Nama Role</th><td id="pvRoleName"></td></tr>
          <tr><th>Deskripsi</th><td id="pvRoleDesc"></td></tr>
          <tr><th>Jumlah User</th><td id="pvRoleUsers"></td></tr>
        </table>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<script>
function openCreateRole() {
  document.getElementById('roleModalTitle').textContent = 'Tambah Role';
  document.getElementById('roleAction').value = 'create';
  document.getElementById('roleId').value = '';
  document.getElementById('roleCode').value = '';
  document.getElementById('roleName').value = '';
  document.getElementById('roleDesc').value = '';
}
function openEditRole(r) {
  document.getElementById('roleModalTitle').textContent = 'Edit Role';
  document.getElementById('roleAction').value = 'update';
  document.getElementById('roleId').value = r.role_id;
  document.getElementById('roleCode').value = r.role_code;
  document.getElementById('roleName').value = r.role_name;
  document.getElementById('roleDesc').value = r.description || '';
  $('#roleModal').modal('show');
}
function openPreviewRole(r) {
  document.getElementById('pvRoleCode').textContent = r.role_code;
  document.getElementById('pvRoleName').textContent = r.role_name;
  document.getElementById('pvRoleDesc').textContent = r.description || '-';
  document.getElementById('pvRoleUsers').textContent = r.total_users;
  $('#rolePreviewModal').modal('show');
}
</script>

<?php include __DIR__ . '/../../layouts/footer.php'; ?>