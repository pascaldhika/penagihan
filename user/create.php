<?php
require_once '../layout/_top.php';
require_once '../helper/connection.php';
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

        <!-- Chart Cards -->
        <div class="charts-grid">
            <div class="chart-card">
                
            
        <!-- Table sisfo -->
        <div class="row">
        <div class="col-12">
        <div class="card" data-bs-theme="dark">
            <div class="card-body bg-dark text-white">
                <form action="./store.php" method="POST" enctype="multipart/form-data">
                    <table cellpadding="8" class="w-100" style="border-collapse: separate; border-spacing: 0 12px;">

                    <tr>
                      <td>Username</td>
                      <td><input class="form-control" type="text" name="username" required></td>
                    </tr>

                    <tr>
                      <td>Nama User</td>
                      <td><input class="form-control" type="text" name="nama" required></td>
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
                          <option value="admin">Admin</option>
                          <option value="user">User</option>
                        </select>
                      </td>
                    </tr>  

                    <tr>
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
    <br>
    <br>
    <br>
    <br>
    <br>
</section>

<?php
require_once '../layout/_bottom.php';
?>