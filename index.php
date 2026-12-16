<?php
$pageTitle = 'Dashboard | OBE SIAKAD';
include 'layouts/header.php';
include 'layouts/sidebar.php';
?>

<div class="content-wrapper">
  <section class="content-header">
    <div class="container-fluid">
      <h1>Dashboard OBE SIAKAD</h1>
    </div>
  </section>

  <section class="content">
    <div class="container-fluid">
      <div class="row">
        <div class="col-lg-3 col-6">
          <div class="small-box bg-info">
            <div class="inner"><h3>0</h3><p>Dosen Aktif</p></div>
            <div class="icon"><i class="fas fa-chalkboard-teacher"></i></div>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box bg-success">
            <div class="inner"><h3>0</h3><p>Mahasiswa Aktif</p></div>
            <div class="icon"><i class="fas fa-user-graduate"></i></div>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box bg-warning">
            <div class="inner"><h3>0</h3><p>CPMK Terdaftar</p></div>
            <div class="icon"><i class="fas fa-list-ol"></i></div>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box bg-danger">
            <div class="inner"><h3>0</h3><p>Dokumen RPS</p></div>
            <div class="icon"><i class="fas fa-file-alt"></i></div>
          </div>
        </div>
      </div>
    </div>
  </section>
</div>

<?php include 'layouts/footer.php'; ?>