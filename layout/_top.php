<?php
require_once '../helper/auth.php';
isLogin();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard</title>
    <link rel="stylesheet" href="../assets/css/templatemo-graph-page.css">

    <meta charset="UTF-8">
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, shrink-to-fit=no" name="viewport">
  


  <!-- General CSS Files -->
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css" integrity="sha384-ggOyR0iXCbMQv3Xipma34MD+dH/1fQ784/j6cY/iJTQUOhcWr7x9JvoRxT2MZw1T" crossorigin="anonymous">
  <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.7.2/css/all.css" integrity="sha384-fnmOCqbTlWIlj8LyTjo7mOUStjsKC4pOpQbqyi7RrhN7udi9RwhKkMHpvLbHG9Sr" crossorigin="anonymous">

  <!-- CSS Libraries -->
  <link rel="stylesheet" href="../assets/modules/jqvmap/dist/jqvmap.min.css">
  <link rel="stylesheet" href="../assets/modules/summernote/summernote-bs4.css">
  <link rel="stylesheet" href="../assets/modules/owlcarousel2/dist/assets/owl.carousel.min.css">
  <link rel="stylesheet" href="../assets/modules/owlcarousel2/dist/assets/owl.theme.default.min.css">
  <link rel="stylesheet" href="../assets/modules/datatables/datatables.min.css">
  <link rel="stylesheet" href="../assets/modules/datatables/DataTables-1.10.16/css/dataTables.bootstrap4.min.css">
  <link rel="stylesheet" href="../assets/modules/datatables/Select-1.2.4/css/select.bootstrap4.min.css">
  <link rel="stylesheet" href="../assets/modules/izitoast/css/iziToast.min.css">

  <!-- Template CSS -->
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="../assets/css/components.min.css">

  <!-- Navbar untuk layar HP: logo dan nama user sejajar satu baris -->
  <style>
  @media (max-width: 768px) {
      #navbar {
          padding: 12px 16px;
      }
      #navbar .nav-container {
          display: flex;
          align-items: center;
          justify-content: space-between;
          flex-wrap: nowrap;
          gap: 8px;
      }
      #navbar .logo {
          flex-shrink: 0;
          gap: 10px;
      }
      #navbar .logo-icon {
          width: 36px;
          height: 36px;
      }
      #navbar .logo-text {
          font-size: 17px;
      }
      #navbar .navbar-right {
          flex-direction: row;
          align-items: center;
          margin: 0;
          min-width: 0;
      }
      #navbar .navbar-right > li {
          min-width: 0;
      }
      /* Nama dan tanda panah dropdown dalam satu baris */
      #navbar .nav-link-user {
          display: flex;
          align-items: center;
          gap: 4px;
          padding: 0;
          min-width: 0;
      }
      #navbar .nav-link-user > div {
          min-width: 0;
          max-width: 130px;
          overflow: hidden;
          text-overflow: ellipsis;
          white-space: nowrap;
          font-size: 13px;
      }
      #navbar .nav-link-user::after {
          flex-shrink: 0;
          margin-left: 0;
      }
  }
  </style>

<!-- 

TemplateMo 602 Graph Page

https://templatemo.com/tm-602-graph-page

-->
</head>
<body>
    
    <!-- Navigation -->
    <nav id="navbar">
        <div class="nav-container">
            <a href="../index.php" class="logo">
                <div class="logo-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M3 13h2v8H3zm4-8h2v13H7zm4-2h2v15h-2zm4 4h2v11h-2zm4-2h2v13h-2z"/>
                    </svg>
                </div>
                <span class="logo-text">PENAGIHAN</span>
            </a>
            <!-- <ul class="nav-links">
                <li><a href="../index.php">Dashboard</a></li>
                <li></li>
                <li></li>
                <li></li>
            </ul> -->
            
            <ul class="navbar-nav navbar-right">
            <li class="dropdown">
                <a href="#" data-toggle="dropdown" class="nav-link dropdown-toggle nav-link-lg nav-link-user">
                    <div class="d-sm-none d-lg-inline-block">Hi, <?= $_SESSION['login']['nama'] ?>
                        
                    </div>
                </a>
                
                <div class="dropdown-menu dropdown-menu-right">
                    <a href="../user/index.php" class="dropdown-item has-icon">
                        <i class="fas fa-user"></i> Profil Saya
                    </a>

                    <div class="dropdown-divider"></div>

                    <a href="../logout.php" class="dropdown-item has-icon text-danger">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </li>
        </ul>
           
        </div>
        <ul class="nav-links-mobile" id="navLinksMobile">
            <li><a href="#home" class="active">Home</a></li>
            <li><a href="#dashboard">Dashboard</a></li>
            <li><a href="#analytics">Analytics</a></li>
        </ul>
    </nav>
