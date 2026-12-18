<?php
require_once '../layout/_top.php';
require_once '../helper/connection.php';

$is_superadmin  = isset($_SESSION['login']['role']) && $_SESSION['login']['role'] == 'superadmin';
$username_login = $_SESSION['login']['username'] ?? '';

function h($v) {
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

// Daftar role mengikuti ROLE_HOME di helper/auth.php
$label_role = ['superadmin' => 'Super Admin', 'admin' => 'Admin', 'user' => 'User', 'ekspedisi' => 'Ekspedisi'];

// Superadmin boleh membuka semua user; user lain hanya akunnya sendiri
$id  = (int) ($_GET['id'] ?? 0);
$sql = "SELECT * FROM user WHERE id = ?" . ($is_superadmin ? "" : " AND username = ?");
$stmt = mysqli_prepare($connection, $sql);
if ($is_superadmin) {
    mysqli_stmt_bind_param($stmt, 'i', $id);
} else {
    mysqli_stmt_bind_param($stmt, 'is', $id, $username_login);
}
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
?>

<section class="analytics-section" id="analytics">
    <div class="dashboard-container">
        <br><br>
        <!-- Key Metrics Overview -->
        <div class="metrics-grid">
            <div class="metric-item">
                <div class="metric-value">EDIT USER</div>
            </div>
        </div>

        <?php if (!$row) : ?>
            <div class="alert alert-danger">Data tidak ditemukan atau Anda tidak berhak mengaksesnya.</div>
            <a href="./index.php" class="btn btn-light">Kembali</a>
        <?php else :
            // Role hanya bisa diubah superadmin, dan tidak untuk akunnya sendiri (mencegah terkunci)
            $akun_sendiri = ($row['username'] === $username_login);
            $role_dikunci = (!$is_superadmin || $akun_sendiri);
        ?>

        <!-- Chart Cards -->
        <div class="charts-grid">
            <div class="chart-card">

  <div class="row">
    <div class="col-12">
      <div class="card" data-bs-theme="dark">
          <div class="card-body bg-dark text-white">

          <!-- Form -->
          <form action="./update.php" method="post">
              <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
              <table cellpadding="8" class="w-100" style="border-collapse: separate; border-spacing: 0 12px;">

                <tr>
                  <td>Username</td>
                  <td><input class="form-control" type="text" value="<?= h($row['username']) ?>" disabled></td>
                </tr>

                <tr>
                  <td>Nama User</td>
                  <td><input class="form-control" type="text" name="nama" maxlength="100" required value="<?= h($row['nama']) ?>"></td>
                </tr>

                <tr>
                  <td>Password (kosongkan jika tidak diubah)</td>
                  <td><input class="form-control" type="password" name="password" autocomplete="new-password"></td>
                </tr>

                <tr>
                  <td>Role</td>
                  <td>
                    <select class="form-control" name="role" id="role" required <?= $role_dikunci ? 'disabled' : '' ?>>
                      <?php
                      $daftar_role = array_keys(ROLE_HOME);
                      // Role yang tidak ada di daftar tetap ditampilkan agar tidak berubah tanpa sengaja
                      if (!in_array($row['role'], $daftar_role, true)) { $daftar_role[] = $row['role']; }
                      foreach ($daftar_role as $r) : ?>
                        <option value="<?= h($r) ?>" <?= $row['role'] === $r ? 'selected' : '' ?>><?= h($label_role[$r] ?? ucfirst($r)) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <?php if ($role_dikunci) : ?>
                      <div class="text-white-50 mt-1" style="font-size: 12px;">
                        <?= $akun_sendiri ? 'Role akun sendiri tidak dapat diubah.' : 'Role hanya dapat diubah oleh superadmin.' ?>
                      </div>
                    <?php endif; ?>
                  </td>
                </tr>

                <tr>
                  <td></td>
                  <td>
                    <input class="btn btn-primary d-inline" type="submit" name="proses" value="Ubah">
                    <a href="./index.php" class="btn btn-danger ml-1">Batal</a>
                  </td>
                </tr>
              </table>
          </form>
        </div>
      </div>
    </div>
  </div>

            </div>
        </div>

        <?php endif; ?>
    </div>
<br>
    <br>
    <br>
    <br>
    <br>
</section>

<?php
require_once '../layout/_bottom.php';
?>
