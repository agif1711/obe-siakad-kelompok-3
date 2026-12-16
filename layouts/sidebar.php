<!-- Main Sidebar Container -->
  <aside class="main-sidebar sidebar-dark-primary elevation-4">
    <a href="<?= BASE_URL ?>/index.php" class="brand-link">
      <span class="brand-text font-weight-light ml-3"><b>OBE</b> SIAKAD</span>
    </a>

    <div class="sidebar">
      <nav class="mt-2">
        <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu">
          
          <li class="nav-item">
            <a href="<?= BASE_URL ?>/index.php" class="nav-link">
              <i class="nav-icon fas fa-tachometer-alt"></i>
              <p>Dashboard</p>
            </a>
          </li>

          <!-- Modul Orang 2 -->
          <li class="nav-header">MASTER DATA</li>
          <li class="nav-item">
            <a href="<?= BASE_URL ?>/modules/master/lecturers.php" class="nav-link">
              <i class="nav-icon fas fa-chalkboard-teacher"></i>
              <p>Data Dosen</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="<?= BASE_URL ?>/modules/master/students.php" class="nav-link">
              <i class="nav-icon fas fa-user-graduate"></i>
              <p>Data Mahasiswa</p>
            </a>
          </li>

          <!-- Modul Orang 3 -->
          <li class="nav-header">KURIKULUM OBE</li>
          <li class="nav-item">
            <a href="<?= BASE_URL ?>/modules/obe/cpmk.php" class="nav-link">
              <i class="nav-icon fas fa-list-ol"></i>
              <p>CPMK &amp; Sub-CPMK</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="<?= BASE_URL ?>/modules/obe/mapping.php" class="nav-link">
              <i class="nav-icon fas fa-project-diagram"></i>
              <p>Indikator &amp; Mapping CPL</p>
            </a>
          </li>

          <!-- Modul Orang 4 -->
          <li class="nav-header">PEMBELAJARAN</li>
          <li class="nav-item">
            <a href="<?= BASE_URL ?>/modules/rps/index.php" class="nav-link">
              <i class="nav-icon fas fa-file-alt"></i>
              <p>Dokumen RPS</p>
            </a>
          </li>

          <!-- Modul Orang 1 -->
          <li class="nav-header">PENGATURAN</li>
          <li class="nav-item">
            <a href="<?= BASE_URL ?>/modules/auth/users.php" class="nav-link">
              <i class="nav-icon fas fa-users-cog"></i>
              <p>Users &amp; Roles</p>
            </a>
          </li>

        </ul>
      </nav>
    </div>
  </aside>