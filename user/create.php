<?php
require_once '../layout/_top.php';
require_once '../helper/connection.php';

// Hanya superadmin yang boleh menambah user
$is_superadmin = isset($_SESSION['login']['role']) && $_SESSION['login']['role'] == 'superadmin';

function h($v) {
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

// Daftar role mengikuti ROLE_HOME di helper/auth.php
$label_role = ['superadmin' => 'Super Admin', 'admin' => 'Admin', 'user' => 'User', 'ekspedisi' => 'Ekspedisi'];
?>


<section class="analytics-section" id="analytics">
    <div class="dashboard-container">
        <br><br>
        <!-- Key Metrics Overview -->
        <div class="metrics-grid">
            <div class="metric-item">
                <div class="metric-value">TAMBAH USER BARU</div>
            </div>
        </div>

        <?php if (!$is_superadmin) : ?>
            <div class="alert alert-danger">Anda tidak memiliki akses untuk menambah user.</div>
            <a href="./index.php" class="btn btn-light">Kembali</a>
        <?php else : ?>

        <!-- Chart Cards -->
        <div class="charts-grid">
            <div class="chart-card">

        <!-- Form -->
        <div class="row">
        <div class="col-12">
        <div class="card" data-bs-theme="dark">
            <div class="card-body bg-dark text-white">
                <form action="./store.php" method="POST">
                    <table cellpadding="8" class="w-100" style="border-collapse: separate; border-spacing: 0 12px;">

                    <tr>
                      <td>Username</td>
                      <td><input class="form-control" type="text" name="username" maxlength="50" required></td>
                    </tr>

                    <tr>
                      <td>Nama User</td>
                      <td><input class="form-control" type="text" name="nama" maxlength="100" required></td>
                    </tr>

                    <tr>
                      <td>Password</td>
                      <td><input class="form-control" type="password" name="password" required></td>
                    </tr>

                    <tr>
                      <td>Role</td>
                      <td>
                        <select class="form-control" name="role" id="role" required>
                          <option value="">--Pilih Role--</option>
                          <?php foreach (array_keys(ROLE_HOME) as $r) : ?>
                            <option value="<?= h($r) ?>"><?= h($label_role[$r] ?? ucfirst($r)) ?></option>
                          <?php endforeach; ?>
                        </select>
                      </td>
                    </tr>

                    <tr>
                        <td></td>
                        <td>
                            <input class="btn btn-primary" type="submit" name="upload" value="Simpan">
                            <a href="./index.php" class="btn btn-light">Kembali</a>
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
