<?php
require_once 'helper/connection.php';
session_start();
$error = '';
if (isset($_POST['submit'])) {
  $username = $_POST['username'];
  $password = $_POST['password'];

  $sql = "SELECT * FROM user WHERE username='$username'";
  $result = mysqli_query($connection, $sql);

  $row = mysqli_fetch_assoc($result);
  if ($row) {
    if (password_verify($password, $row['password'])) {
      $_SESSION['login'] = $row;
      header('Location: index.php');
    } else{
      $error = "Password salah!";
    }
  } else{
    $error = "Username tidak ditemukan!";
  }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, shrink-to-fit=no" name="viewport">
  <title>Login &mdash; Dashboard Penagihan</title>

  <!-- General CSS Files -->
   <link rel="stylesheet" href="assets/css/templatemo-graph-page.css">

  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css" integrity="sha384-ggOyR0iXCbMQv3Xipma34MD+dH/1fQ784/j6cY/iJTQUOhcWr7x9JvoRxT2MZw1T" crossorigin="anonymous">
  <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.7.2/css/all.css" integrity="sha384-fnmOCqbTlWIlj8LyTjo7mOUStjsKC4pOpQbqyi7RrhN7udi9RwhKkMHpvLbHG9Sr" crossorigin="anonymous">

  <!-- CSS Libraries -->
  <link rel="stylesheet" href="assets/modules/bootstrap-social/bootstrap-social.css">

  <!-- Template CSS -->
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/components.min.css">
</head>

<body>
  <div id="app">
  <section class="contact-section" id="contact">
        <div class="dashboard-container">
            <h1 class="section-title">LOGIN</h1>
            <div class="col-24 col-sm-16 offset-sm-4 col-md-12 offset-md-3 col-lg-6 offset-lg-6 col-xl-8 offset-xl-4">
              <div class="contact-grid">
                  <!-- Contact Form -->
                  <div class="contact-form">
                  
                  <?php if ($error): ?>
                  <div class="alert alert-danger py-2"><?= $error ?></div>
                  <?php endif; ?>

                      <form id="contactForm" method="POST" action="" class="needs-validation" novalidate="">
                          <div class="form-group">
                              <div class="d-block">      
                              <label for="username">Username</label>
                              </div>
                              <input type="text" id="username" name="username" tabindex="1" required autofocus>
                            <div class="invalid-feedback">
                              Mohon isi username
                            </div>
                          </div>
                         
                          <div class="form-group">
                            <div class="d-block">      
                              <label for="subject">Password</label>
                            </div>
                              <input type="password" id="password" name="password" tabindex="2" required>
                              <div class="invalid-feedback">
                                Mohon isi password
                              </div>
                          </div>
                          <div class="form-group">
                            <div class="custom-control custom-checkbox">
                              <input type="checkbox" name="remember" class="custom-control-input" tabindex="3" id="remember-me">
                              <label class="custom-control-label" for="remember-me">Ingat Saya</label>
                            </div>
                          </div>
                          <button name="submit" type="submit" class="cta-button" style="width: 100%;">Login</button>
                         
                      </form>
                  </div>
              </div>
            </div>
        </div>
    </section>
    <footer></footer>

  <!-- General JS Scripts -->
  <script src="https://code.jquery.com/jquery-3.3.1.min.js" integrity="sha256-FgpCb/KJQlLNfOu91ta32o/NMZxltwRo8QtmkMRdAu8=" crossorigin="anonymous"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.14.7/umd/popper.min.js" integrity="sha384-UO2eT0CpHqdSJQ6hJty5KVphtPhzWj9WO1clHTMGa3JDZwrnQq4sF86dIHNDz0W1" crossorigin="anonymous"></script>
  <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/js/bootstrap.min.js" integrity="sha384-JjSmVgyd0p3pXB1rRibZUAYoIIy6OrQ6VrjIEaFf/nJGzIxFDsf4x0xIM+B07jRM" crossorigin="anonymous"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.nicescroll/3.7.6/jquery.nicescroll.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.24.0/moment.min.js"></script>
  <script src="assets/js/stisla.js"></script>

  <!-- JS Libraies -->

  <!-- Template JS File -->
  <script src="assets/js/scripts.js"></script>
  <script src="assets/js/custom.js"></script>

  <!-- Page Specific JS File -->
