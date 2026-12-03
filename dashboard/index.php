<?php
require_once '../helper/auth.php';
isLogin();
requireRole(['admin', 'user']); // role ekspedisi otomatis dialihkan ke halaman ekspedisi
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0a0e27">
    <meta name="robots" content="noindex, nofollow">
    <title>Dashboard</title>
    <link rel="stylesheet" href="../assets/css/templatemo-graph-page.css">
    
    <!-- General CSS Files -->
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css" integrity="sha384-ggOyR0iXCbMQv3Xipma34MD+dH/1fQ784/j6cY/iJTQUOhcWr7x9JvoRxT2MZw1T" crossorigin="anonymous">
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.7.2/css/all.css" integrity="sha384-fnmOCqbTlWIlj8LyTjo7mOUStjsKC4pOpQbqyi7RrhN7udi9RwhKkMHpvLbHG9Sr" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

</head>
<body>
    <!-- Navigation -->
    <nav id="navbar">
        <div class="nav-container">
            <a href="#home" class="logo">
                <div class="logo-icon">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M3 13h2v8H3zm4-8h2v13H7zm4-2h2v15h-2zm4 4h2v11h-2zm4-2h2v13h-2z"/>
                    </svg>
                </div>
                <span class="logo-text">PENAGIHAN</span>
            </a>

            <ul class="navbar-nav navbar-right">
                <a href="../logout.php" class="btn btn-outline-danger rounded-pill px-3 py-2 fw-semibold">
                    <i class="bi bi-box-arrow-right"></i>
                    Logout
                </a>
            </ul>
        </div>
        <ul class="nav-links-mobile" id="navLinksMobile">
            <li><a href="#home" class="active">Home</a></li>
            <li><a href="#dashboard">Dashboard</a></li>
        </ul>
    </nav>

    <!-- Hero Section -->
    <section class="hero" id="home">
        <div class="hero-bg"></div>
        <div class="geometric-shapes" aria-hidden="true">
            <div class="shape shape1"></div>
            <div class="shape shape2"></div>
            <div class="shape shape3"></div>
            <div class="shape shape4"></div>
            <div class="shape shape5"></div>
            <div class="shape shape6"></div>
        </div>

        <div class="hero-content">
            <div class="hero-text">
                <h1>UPT PENGELOLAAN PENDAPATAN DAERAH<br>Ponorogo</h1>
                <h3>Seksi Pembayaran dan Penagihan</h3>
                <a href="#dashboard" class="cta-button">Get Started</a>
            </div>

            <div class="hero-visual" aria-hidden="true">
                <div class="city-container">
                    <div class="building building1"><div class="building-fill"></div><div class="building-windows"></div></div>
                    <div class="building building2"><div class="building-fill"></div><div class="building-windows"></div></div>
                    <div class="building building3"><div class="building-fill"></div><div class="building-windows"></div></div>
                    <div class="building building4"><div class="building-fill"></div><div class="building-windows"></div></div>
                    <div class="neon-line neon-line1"></div>
                    <div class="neon-line neon-line2"></div>
                </div>
            </div>
        </div>
    </section>

    <!-- Dashboard Section -->
    <section class="dashboard-section" id="dashboard">
        <div class="dashboard-container">
            <h2 class="section-title">Dashboard Overview</h2>

            <div class="stats-grid">
                <div class="stat-card">
                    <a href="distribusisurat.php">
                        <div class="stat-header">
                            <div class="stat-icon">📊</div>
                            <div class="stat-title">Spreadsheet</div>
                        </div>
                        <div class="stat-value">Penkas UPT</div>
                        <div class="stat-chart"><canvas class="mini-chart" data-color="#00ffcc"></canvas></div>
                    </a>
                </div>

                <div class="stat-card">
                    <a href="https://docs.google.com/forms/d/e/1FAIpQLSfN0yxdEMIOxtj76pnxXMJlaQZLex2blaIKV0IG1LVD4_E84Q/viewform?usp=publish-editor" target="_blank" rel="noopener noreferrer">
                        <div class="stat-header">
                            <div class="stat-icon">👥</div>
                            <div class="stat-title">Google Form</div>
                        </div>
                        <div class="stat-value">Pengembalian</div>
                        <div class="stat-value">Surat DL</div>
                        <div class="stat-chart"><canvas class="mini-chart" data-color="#ff0080"></canvas></div>
                    </a>
                </div>

                <div class="stat-card">
                    <a href="../distribusi-surat/index.php">
                        <div class="stat-header">
                            <div class="stat-icon">🎯</div>
                            <div class="stat-title">list data</div>
                        </div>
                        <div class="stat-value">Distribusi</div>
                        <div class="stat-value">Surat DL</div>
                        <div class="stat-chart"><canvas class="mini-chart" data-color="#00ccff"></canvas></div>
                    </a>
                </div>

                <div class="stat-card">
                    <a href="../opgab/index.php">
                        <div class="stat-header">
                            <div class="stat-icon">🚀</div>
                            <div class="stat-title">detail kegiatan</div>
                        </div>
                        <div class="stat-value">OPGAB</div>
                        <div class="stat-chart"><canvas class="mini-chart" data-color="#ffcc00"></canvas></div>
                    </a>
                </div>

                <div class="stat-card">
                    <a href="../sosialisasi/index.php">
                        <div class="stat-header">
                            <div class="stat-icon">💰</div>
                            <div class="stat-title">detail kegiatan</div>
                        </div>
                        <div class="stat-value">Sosialisasi</div>
                        <div class="stat-chart"><canvas class="mini-chart" data-color="#ff6b6b"></canvas></div>
                    </a>
                </div>

                <div class="stat-card">
                    <a href="../gropyokan/index.php">
                        <div class="stat-header">
                            <div class="stat-icon">📱</div>
                            <div class="stat-title">list data</div>
                        </div>
                        <div class="stat-value">GROPYOKAN</div>
                        <div class="stat-chart"><canvas class="mini-chart" data-color="#00ffcc"></canvas></div>
                    </a>
                </div>

                <div class="stat-card">
                    <a href="https://docs.google.com/spreadsheets/d/1WzbRQZITTDWgexnhnDkwZoFsp-lSp69dmjIgc0PHXDc/edit?usp=sharing" target="_blank" rel="noopener noreferrer">
                        <div class="stat-header">
                            <div class="stat-icon">⚡</div>
                            <div class="stat-title">list data</div>
                        </div>
                        <div class="stat-value">Laporan Bulanan</div>
                        <div class="stat-chart"><canvas class="mini-chart" data-color="#e100ff"></canvas></div>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
       <div class="report-section">
        <div class="footer-content">
            <p class="copyright">© 2026 Graph Page. All rights reserved. Transforming data into insights. 
            | Designed by <a href="https://templatemo.com" rel="nofollow noopener" target="_blank">TemplateMo</a></p>
        </div>
    </footer>

<script src="../assets/js/templatemo-graph-script.js"></script>
</body>
</html>