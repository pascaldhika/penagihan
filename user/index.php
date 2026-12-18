<?php
require_once '../layout/_top.php';
require_once '../helper/connection.php';

$is_superadmin  = isset($_SESSION['login']['role']) && $_SESSION['login']['role'] == 'superadmin';
$username_login = $_SESSION['login']['username'] ?? '';

function h($v) {
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

$label_role = ['superadmin' => 'Super Admin', 'admin' => 'Admin', 'user' => 'User'];

// Superadmin melihat semua user; user lain hanya melihat akunnya sendiri (Profil Saya)
if ($is_superadmin) {
    $result = mysqli_query($connection, "SELECT * FROM user ORDER BY id");
} else {
    $stmt = mysqli_prepare($connection, "SELECT * FROM user WHERE username = ?");
    mysqli_stmt_bind_param($stmt, 's', $username_login);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
}
?>

<section class="analytics-section" id="analytics">
    <div class="dashboard-container">
    <br><br>

          <div class="metrics-grid">
            <div class="">
                <div class="metric-value"><?= $is_superadmin ? 'LIST USER' : 'PROFIL SAYA' ?></div>
            </div>
            <div class="">
            </div>
            <div class="">
            </div>
            <div class="">
            </div>
            <div class="">
            </div>

            <?php if ($is_superadmin) : ?>
            <div class="metric-item">

                <a href="./create.php">
                    <div class="metric-value">Tambah User</div>
                </a>
            </div>
            <?php endif; ?>
          </div>


        <div class="charts-grid">
            <div class="chart-card">

  <div class="row">
    <div class="col-12">
      <div class="card" data-bs-theme="dark">
            <div class="card-body bg-dark text-white">
            <div class="table-responsive  bg-dark">
                <table class="table table-dark table-striped table-hover" id="table-1">
              <thead>
                <tr>
                  <th>No</th>
                  <th>ID</th>
                  <th>Username</th>
                  <th>Nama User</th>
                  <th>Role</th>

                  <th style="width: 150px">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php
                $no_urut = 1;
                while ($data = mysqli_fetch_array($result)) :
                    $akun_sendiri = ($data['username'] === $username_login);
                ?>

                  <tr>
                    <td><?= $no_urut ?></td>
                    <td><?= (int) $data['id'] ?></td>
                    <td><?= h($data['username']) ?></td>
                    <td><?= h($data['nama']) ?></td>
                    <td><?= h($label_role[$data['role']] ?? $data['role']) ?></td>

                    <td>
                      <a class="btn btn-sm btn-info" href="edit.php?id=<?= (int) $data['id'] ?>">
                        <i class="fas fa-edit fa-fw"></i>
                      </a>
                      <?php if ($is_superadmin && !$akun_sendiri) : ?>
                      <a class="btn btn-sm btn-danger mb-md-0 mb-1" href="delete.php?id=<?= (int) $data['id'] ?>"
                       onclick="return confirm('Hapus user ini?')">
                        <i class="fas fa-trash fa-fw"></i>
                      </a>
                      <?php endif; ?>
                    </td>
                  </tr>

                <?php
                $no_urut++;
                endwhile;
                ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

            </div>
        </div>
  <br>
    <br>
    <br>
    <br>
    <br>
    <br>
    <br>
    <br>
    </div>
</section>

<?php
require_once '../layout/_bottom.php';
?>
<!-- Page Specific JS File -->
<?php
if (isset($_SESSION['info'])) :
  if ($_SESSION['info']['status'] == 'success') {
?>
    <script>
      iziToast.success({
        title: 'Sukses',
        message: <?= json_encode($_SESSION['info']['message']) ?>,
        position: 'topCenter',
        timeout: 5000
      });
    </script>
  <?php
  } else {
  ?>
    <script>
      iziToast.error({
        title: 'Gagal',
        message: <?= json_encode($_SESSION['info']['message']) ?>,
        timeout: 5000,
        position: 'topCenter'
      });
    </script>
<?php
  }

  unset($_SESSION['info']);
  $_SESSION['info'] = null;
endif;
?>
