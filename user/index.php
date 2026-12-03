<?php
require_once '../layout/_top.php';
require_once '../helper/connection.php';

$result = mysqli_query($connection, "SELECT * FROM user");
?>

<section class="analytics-section" id="analytics">
    <div class="dashboard-container">
    <br><br>

          <div class="metrics-grid">
            <div class="">  
                <div class="metric-value">LIST USER</div>
            </div>
            <div class="">  
            </div>
            <div class="">  
            </div>
            <div class="">  
            </div><div class="">  
            </div>
            
            <div class="metric-item">

                <a href="./create.php">
                    <div class="metric-value">Tambah User</div>
                </a>
            </div>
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
                  
                  <th style="width: 150">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php
                $no_urut = 1;
                while ($data = mysqli_fetch_array($result)) :
                ?>

                  <tr>
                    <td><?= $no_urut ?></td>
                    <td><?= $data['id'] ?></td>
                    <td><?= $data['username'] ?></td>
                    <td><?= $data['nama'] ?></td>
                    <td><?= $data['role'] ?></td>
                    
                    <td>
                      <a class="btn btn-sm btn-info" href="edit.php?id=<?= $data['id'] ?>">
                        <i class="fas fa-edit fa-fw"></i>
                      </a>
                      <a class="btn btn-sm btn-danger mb-md-0 mb-1" href="delete.php?id=<?= $data['id'] ?>"
                       onclick="return confirm('Hapus data ini?')">
                        <i class="fas fa-trash fa-fw"></i>
                      </a>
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
        message: `<?= $_SESSION['info']['message'] ?>`,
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
        message: `<?= $_SESSION['info']['message'] ?>`,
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