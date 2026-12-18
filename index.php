<?php
require_once __DIR__ . '/modules/auth/auth_check.php';
require_once __DIR__ . '/config/database.php';

$pageTitle = 'Dashboard | OBE SIAKAD';

function count_rows(mysqli $conn, string $sql): int
{
    $res = $conn->query($sql);
    if (!$res) {
        return 0;
    }
    $row = $res->fetch_row();
    return (int)($row[0] ?? 0);
}

$totalDosen     = count_rows($conn, "SELECT COUNT(*) FROM lecturers WHERE employment_status = 'ACTIVE'");
$totalMahasiswa = count_rows($conn, "SELECT COUNT(*) FROM students WHERE student_status = 'ACTIVE'");
$totalCpmk      = count_rows($conn, "SELECT COUNT(*) FROM cpmk");
$totalRps       = count_rows($conn, "SELECT COUNT(*) FROM rps_documents");

include __DIR__ . '/layouts/header.php';
include __DIR__ . '/layouts/sidebar.php';
?>

<div class="content-wrapper">
  <section class="content-header">
    <div class="container-fluid">
      <h1>Dashboard OBE SIAKAD</h1>
      <small class="text-muted">
        Selamat datang, <strong><?= htmlspecialchars($_SESSION['username']) ?></strong>
        (<?= htmlspecialchars(implode(', ', $_SESSION['role_names'] ?? ['Tanpa Role'])) ?>)
      </small>
    </div>
  </section>

  <section class="content">
    <div class="container-fluid">
      <div class="row">
        <div class="col-lg-3 col-6">
          <div class="small-box bg-info">
            <div class="inner"><h3><?= $totalDosen ?></h3><p>Dosen Aktif</p></div>
            <div class="icon"><i class="fas fa-chalkboard-teacher"></i></div>
            <a href="<?= BASE_URL ?>/modules/master/lecturers.php" class="small-box-footer">Lihat Detail <i class="fas fa-arrow-circle-right"></i></a>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box bg-success">
            <div class="inner"><h3><?= $totalMahasiswa ?></h3><p>Mahasiswa Aktif</p></div>
            <div class="icon"><i class="fas fa-user-graduate"></i></div>
            <a href="<?= BASE_URL ?>/modules/master/students.php" class="small-box-footer">Lihat Detail <i class="fas fa-arrow-circle-right"></i></a>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box bg-warning">
            <div class="inner"><h3><?= $totalCpmk ?></h3><p>CPMK Terdaftar</p></div>
            <div class="icon"><i class="fas fa-list-ol"></i></div>
            <a href="<?= BASE_URL ?>/modules/obe/cpmk.php" class="small-box-footer">Lihat Detail <i class="fas fa-arrow-circle-right"></i></a>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box bg-danger">
            <div class="inner"><h3><?= $totalRps ?></h3><p>Dokumen RPS</p></div>
            <div class="icon"><i class="fas fa-file-alt"></i></div>
            <a href="<?= BASE_URL ?>/modules/rps/index.php" class="small-box-footer">Lihat Detail <i class="fas fa-arrow-circle-right"></i></a>
          </div>
        </div>
      </div>
    </div>
  </section>
</div>

<?php include __DIR__ . '/layouts/footer.php'; ?>