<?php
require_once '../helper/auth.php';
isLogin();


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link rel="stylesheet" href="../assets/css/templatemo-graph-page.css">
    
    <meta charset="UTF-8">
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, shrink-to-fit=no" name="viewport">
  


  <!-- General CSS Files -->
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css" integrity="sha384-ggOyR0iXCbMQv3Xipma34MD+dH/1fQ784/j6cY/iJTQUOhcWr7x9JvoRxT2MZw1T" crossorigin="anonymous">
  <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.7.2/css/all.css" integrity="sha384-fnmOCqbTlWIlj8LyTjo7mOUStjsKC4pOpQbqyi7RrhN7udi9RwhKkMHpvLbHG9Sr" crossorigin="anonymous">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

  <!-- CSS Libraries -->
  <!-- <link rel="stylesheet" href="../assets/modules/jqvmap/dist/jqvmap.min.css">
  <link rel="stylesheet" href="../assets/modules/summernote/summernote-bs4.css">
  <link rel="stylesheet" href="../assets/modules/owlcarousel2/dist/assets/owl.carousel.min.css">
  <link rel="stylesheet" href="../assets/modules/owlcarousel2/dist/assets/owl.theme.default.min.css">
  <link rel="stylesheet" href="../assets/modules/datatables/datatables.min.css">
  <link rel="stylesheet" href="../assets/modules/datatables/DataTables-1.10.16/css/dataTables.bootstrap4.min.css">
  <link rel="stylesheet" href="../assets/modules/datatables/Select-1.2.4/css/select.bootstrap4.min.css">
  <link rel="stylesheet" href="../assets/modules/izitoast/css/iziToast.min.css"> -->

  <!-- Template CSS -->
  <!-- <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="../assets/css/components.min.css">
 -->

  <!-- 

TemplateMo 602 Graph Page

https://templatemo.com/tm-602-graph-page
 -->

</head>
<body>
    <!-- Navigation -->
    <nav id="navbar">
        <div class="nav-container">
            <a href="#home" class="logo">
                <div class="logo-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M3 13h2v8H3zm4-8h2v13H7zm4-2h2v15h-2zm4 4h2v11h-2zm4-2h2v13h-2z"/>
                    </svg>
                </div>
                <span class="logo-text">PENAGIHAN</span>
            </a>
            <!-- <ul class="nav-links">
                <li><a href="#home" class="active">Home</a></li>
                <li><a href="#dashboard">Dashboard</a></li>
                <li><a href="#analytics">Analytics</a></li>
                <li></li>
                <li></li>
                <li></li>
            </ul> -->
           
            <!-- <a href="../logout.php" title="Logout">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="24" color="white"> -->
                    <!-- pintu -->
                    <!-- <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/> -->
                    <!-- panah keluar -->
                    <!-- <polyline points="16 17 21 12 16 7"/>
                    <line x1="21" y1="12" x2="9" y2="12"/>
                </svg>
            </a> -->

             <ul class="navbar-nav navbar-right">
                <a href="../logout.php" class="btn btn-outline-danger rounded-pill px-3 py-2 fw-semibold">
                    <i class="bi bi-box-arrow-right"></i>
                    Logout
                </a>
            </ul>


            <div class="hamburger" id="hamburger">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
        <ul class="nav-links-mobile" id="navLinksMobile">
            <li><a href="#home" class="active">Home</a></li>
            <li><a href="#dashboard">Dashboard</a></li>
            <li><a href="#analytics">Analytics</a></li>
            <li><a href="#reports">Reports</a></li>
            <li><a href="#contact">Contact</a></li>
        </ul>
    </nav>

    <!-- Hero Section -->
    <section class="hero" id="home">
        <div class="hero-bg"></div>
        <div class="geometric-shapes">
            <div class="shape shape1"></div>
            <div class="shape shape2"></div>
            <div class="shape shape3"></div>
            <div class="shape shape4"></div>
            <div class="shape shape5"></div>
            <div class="shape shape6"></div>
        </div>
        
        <div class="hero-content">
            <div class="hero-text">
                <h1>UPT PENGELOLAAN PENDAPATAN DAERAH<br>Ponorogo<br></h1>
                <h3>Seksi Pembayaran dan Penagihan</h3>
                <br>
                <br>
                <a href="#dashboard" class="cta-button">Get Started</a>
            </div>
            
            <div class="hero-visual">
                <div class="city-container">
                    <div class="building building1">
                        <div class="building-fill"></div>
                        <div class="building-windows"></div>
                    </div>
                    <div class="building building2">
                        <div class="building-fill"></div>
                        <div class="building-windows"></div>
                    </div>
                    <div class="building building3">
                        <div class="building-fill"></div>
                        <div class="building-windows"></div>
                    </div>
                    <div class="building building4">
                        <div class="building-fill"></div>
                        <div class="building-windows"></div>
                    </div>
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
            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <a href="distribusisurat.php">
                    <div class="stat-header">
                        <div class="stat-icon">📊</div>
                        <div class="stat-title">Spreadsheet</div>
                    </div>
                    <div class="stat-value">Penkas UPT</div>
                    <div class="stat-description"></div><br><br>
                    <div class="stat-chart">
                        <canvas class="mini-chart" id="miniChart1"></canvas>
                    </div>
                    </a>
                </div>

                <div class="stat-card">
                    <a href="https://docs.google.com/forms/d/e/1FAIpQLSfN0yxdEMIOxtj76pnxXMJlaQZLex2blaIKV0IG1LVD4_E84Q/viewform?usp=publish-editor">
                        <div class="stat-header">
                            <div class="stat-icon">👥</div>
                            <div class="stat-title">Google Form</div>
                        </div>
                        <div class="stat-value">Pengembalian</div>
                        <div class="stat-value">Surat DL</div>
                        <div class="stat-description"></div>
                        <div class="stat-chart">
                            <canvas class="mini-chart" id="miniChart2"></canvas>
                        </div>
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
                        <div class="stat-description"></div>
                        <div class="stat-chart">
                            <canvas class="mini-chart" id="miniChart3"></canvas>
                        </div>
                    </a>
                </div>

                <div class="stat-card">
                    <a href="../opgab/index.php">
                        <div class="stat-header">
                            <div class="stat-icon">🚀</div>
                            <div class="stat-title">detail kegiatan</div>
                        </div>
                        <div class="stat-value">OPGAB</div>
                        <div class="stat-description"><br><br></div>
                        <div class="stat-chart">
                            <canvas class="mini-chart" id="miniChart4"></canvas>
                        </div>
                    </a>
                </div>

                <div class="stat-card">
                    <a href="../sosialisasi/index.php">
                        <div class="stat-header">
                            <div class="stat-icon">💰</div>
                            <div class="stat-title">detail kegiatan</div>
                        </div>
                        <div class="stat-value">Sosialisasi</div>
                        <div class="stat-description"><br><br></div>
                        <div class="stat-chart">
                            <canvas class="mini-chart" id="miniChart5"></canvas>
                        </div>
                    </a>
                </div>

                <div class="stat-card">
                    <a href="../gropyokan/index.php">
                        <div class="stat-header">
                            <div class="stat-icon">📱</div>
                            <div class="stat-title">list data</div>
                        </div>
                        <div class="stat-value">GROPYOKAN</div>
                        <div class="stat-description"><br><br></div>
                        <div class="stat-chart">
                            <canvas class="mini-chart" id="miniChart6"></canvas>
                        </div>
                    </a>
                </div>
                
               

                
                <!-- <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0a0e27" stroke-width="2">
                                <path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
                            </svg>
                        </div>
                        <div class="stat-title">Realisasi Penerimaan</div>
                    </div>
                    <div class="stat-value">PKB</div>
                    <div class="stat-description">Monitoring harian capaian target Pajak Kendaraan Bermotor UPT PPD Ponorogo.</div>
                    <div class="stat-chart">
                        <canvas class="mini-chart" id="miniChart8"></canvas>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon">⚡</div>
                        <div class="stat-title">System Uptime</div>
                    </div>
                    <div class="stat-value">99.9%</div>
                    <div class="stat-description">Exceptional reliability with minimal downtime ensuring seamless user experience.</div>
                    <div class="stat-chart">
                        <canvas class="mini-chart" id="miniChart9"></canvas>
                    </div>
                </div> -->
                

                
                
                <div class="stat-card">
                    <a href="https://docs.google.com/spreadsheets/d/1WzbRQZITTDWgexnhnDkwZoFsp-lSp69dmjIgc0PHXDc/edit?usp=sharing">
                        <div class="stat-header">
                            <div class="stat-icon">⚡</div>
                            <div class="stat-title">list data</div>
                        </div>
                        <div class="stat-value">Laporan Bulanan</div>
                        <div class="stat-description"><br><br></div>
                        <div class="stat-chart">
                            <canvas class="mini-chart" id="miniChart7"></canvas>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Analytics Section -->
    <!-- <section class="analytics-section" id="analytics">
        <div class="dashboard-container">
            <h2 class="section-title">Advanced Analytics</h2>
             -->
            <!-- Key Metrics Overview -->
            <!-- <div class="metrics-grid">
                <div class="metric-item">
                    <div class="metric-value">2.4M</div>
                    <div class="metric-label">Page Views</div>
                </div>
                <div class="metric-item">
                    <div class="metric-value">156K</div>
                    <div class="metric-label">Unique Visitors</div>
                </div>
                <div class="metric-item">
                    <div class="metric-value">4.2min</div>
                    <div class="metric-label">Avg Session</div>
                </div>
                <div class="metric-item">
                    <div class="metric-value">68%</div>
                    <div class="metric-label">Return Rate</div>
                </div>
                <div class="metric-item">
                    <div class="metric-value">89</div>
                    <div class="metric-label">NPS Score</div>
                </div>
                <div class="metric-item">
                    <div class="metric-value">3.2K</div>
                    <div class="metric-label">Daily Active</div>
                </div>
            </div> -->

            <!-- Chart Cards -->
            <!-- <div class="charts-grid">
                <div class="chart-card">
                    <div class="chart-header">
                        <h3 class="chart-title">📈 Monthly Trends</h3>
                        <div class="chart-options">
                            <span class="chart-option active">2024</span>
                            <span class="chart-option">2023</span>
                            <span class="chart-option">2022</span>
                        </div>
                    </div> -->
                    <!-- <div class="chart-container">
                        <div class="bar-chart" id="barChart">
                            <div class="bar" style="height: 60%">
                                <span class="bar-value">120</span>
                                <span class="bar-label">Jan</span>
                            </div>
                            <div class="bar" style="height: 80%">
                                <span class="bar-value">180</span>
                                <span class="bar-label">Feb</span>
                            </div>
                            <div class="bar" style="height: 45%">
                                <span class="bar-value">90</span>
                                <span class="bar-label">Mar</span>
                            </div>
                            <div class="bar" style="height: 70%">
                                <span class="bar-value">140</span>
                                <span class="bar-label">Apr</span>
                            </div>
                            <div class="bar" style="height: 90%">
                                <span class="bar-value">200</span>
                                <span class="bar-label">May</span>
                            </div>
                            <div class="bar" style="height: 65%">
                                <span class="bar-value">130</span>
                                <span class="bar-label">Jun</span>
                            </div>
                            <div class="bar" style="height: 75%">
                                <span class="bar-value">150</span>
                                <span class="bar-label">Jul</span>
                            </div>
                            <div class="bar" style="height: 85%">
                                <span class="bar-value">170</span>
                                <span class="bar-label">Aug</span>
                            </div>
                        </div>
                    </div>
                </div> -->

                <!-- <div class="chart-card">
                    <div class="chart-header">
                        <h3 class="chart-title">📊 Growth Analytics</h3>
                        <div class="chart-options">
                            <span class="chart-option active">Week</span>
                            <span class="chart-option">Month</span>
                            <span class="chart-option">Year</span>
                        </div>
                    </div>
                    <div class="chart-container">
                        <div class="line-chart">
                            <svg class="line-chart-svg" viewBox="0 0 500 300">
                                <defs>
                                    <linearGradient id="gradient" x1="0%" y1="0%" x2="0%" y2="100%">
                                        <stop offset="0%" style="stop-color:#00ffcc;stop-opacity:0.5" />
                                        <stop offset="100%" style="stop-color:#00ffcc;stop-opacity:0" />
                                    </linearGradient>
                                </defs> -->
                                <!-- Grid lines
                                <line x1="0" y1="50" x2="500" y2="50" class="chart-grid-line" />
                                <line x1="0" y1="100" x2="500" y2="100" class="chart-grid-line" />
                                <line x1="0" y1="150" x2="500" y2="150" class="chart-grid-line" />
                                <line x1="0" y1="200" x2="500" y2="200" class="chart-grid-line" />
                                <line x1="0" y1="250" x2="500" y2="250" class="chart-grid-line" />
                                 -->
                                <!-- Area -->
                                <!-- <path d="M 0,200 L 62,180 L 125,150 L 187,170 L 250,120 L 312,140 L 375,100 L 437,130 L 500,110 L 500,300 L 0,300 Z" class="chart-area" /> -->
                                
                                <!-- Line -->
                                <!-- <path d="M 0,200 L 62,180 L 125,150 L 187,170 L 250,120 L 312,140 L 375,100 L 437,130 L 500,110" class="chart-line" />
                                 -->
                                <!-- Dots -->
                                <!-- <circle cx="0" cy="200" class="chart-dot" />
                                <circle cx="62" cy="180" class="chart-dot" />
                                <circle cx="125" cy="150" class="chart-dot" />
                                <circle cx="187" cy="170" class="chart-dot" />
                                <circle cx="250" cy="120" class="chart-dot" />
                                <circle cx="312" cy="140" class="chart-dot" />
                                <circle cx="375" cy="100" class="chart-dot" />
                                <circle cx="437" cy="130" class="chart-dot" />
                                <circle cx="500" cy="110" class="chart-dot" />
                            </svg>
                        </div>
                    </div>
                </div> -->

                <!-- <div class="chart-card">
                    <div class="chart-header">
                        <h3 class="chart-title">🌍 Geographic Distribution</h3>
                        <div class="chart-options">
                            <span class="chart-option active">Global</span>
                            <span class="chart-option">US</span>
                            <span class="chart-option">EU</span>
                        </div>
                    </div>
                    <div class="chart-container">
                        <div class="bar-chart">
                            <div class="bar" style="height: 85%; background: linear-gradient(180deg, #ff6b6b 0%, #ff8e53 100%);">
                                <span class="bar-value">42%</span>
                                <span class="bar-label">USA</span>
                            </div>
                            <div class="bar" style="height: 65%; background: linear-gradient(180deg, #4ecdc4 0%, #44a08d 100%);">
                                <span class="bar-value">28%</span>
                                <span class="bar-label">EU</span>
                            </div>
                            <div class="bar" style="height: 45%; background: linear-gradient(180deg, #45b7d1 0%, #96c93d 100%);">
                                <span class="bar-value">18%</span>
                                <span class="bar-label">Asia</span>
                            </div>
                            <div class="bar" style="height: 25%; background: linear-gradient(180deg, #f093fb 0%, #f5576c 100%);">
                                <span class="bar-value">12%</span>
                                <span class="bar-label">Other</span>
                            </div>
                        </div>
                    </div>
                </div> -->

                <!-- <div class="chart-card">
                    <div class="chart-header">
                        <h3 class="chart-title">📱 Device Analytics</h3>
                        <div class="chart-options">
                            <span class="chart-option active">This Month</span>
                            <span class="chart-option">Last Month</span>
                            <span class="chart-option">YTD</span>
                        </div>
                    </div>
                    <div class="chart-container">
                        <div class="line-chart">
                            <svg class="line-chart-svg" viewBox="0 0 500 300">
                                <defs>
                                    <linearGradient id="gradient2" x1="0%" y1="0%" x2="0%" y2="100%">
                                        <stop offset="0%" style="stop-color:#ff6b6b;stop-opacity:0.5" />
                                        <stop offset="100%" style="stop-color:#ff6b6b;stop-opacity:0" />
                                    </linearGradient>
                                </defs> -->
                                <!-- Grid lines -->
                                <!-- <line x1="0" y1="60" x2="500" y2="60" class="chart-grid-line" />
                                <line x1="0" y1="120" x2="500" y2="120" class="chart-grid-line" />
                                <line x1="0" y1="180" x2="500" y2="180" class="chart-grid-line" />
                                <line x1="0" y1="240" x2="500" y2="240" class="chart-grid-line" />
                                 -->
                                <!-- Mobile Line -->
                                <!-- <path d="M 0,180 L 71,160 L 142,140 L 214,120 L 285,100 L 357,90 L 428,80 L 500,70" stroke="#ff6b6b" stroke-width="2" fill="none" filter="drop-shadow(0 0 10px rgba(255, 107, 107, 0.5))"/>
                                 -->
                                <!-- Desktop Line -->
                                <!-- <path d="M 0,220 L 71,210 L 142,200 L 214,190 L 285,185 L 357,180 L 428,175 L 500,170" stroke="#00ffcc" stroke-width="2" fill="none" filter="drop-shadow(0 0 10px rgba(0, 255, 204, 0.5))"/>
                                 -->
                                <!-- Mobile dots -->
                                <!-- <circle cx="0" cy="180" r="4" fill="#ff6b6b" />
                                <circle cx="71" cy="160" r="4" fill="#ff6b6b" />
                                <circle cx="142" cy="140" r="4" fill="#ff6b6b" />
                                <circle cx="214" cy="120" r="4" fill="#ff6b6b" />
                                <circle cx="285" cy="100" r="4" fill="#ff6b6b" />
                                <circle cx="357" cy="90" r="4" fill="#ff6b6b" />
                                <circle cx="428" cy="80" r="4" fill="#ff6b6b" />
                                <circle cx="500" cy="70" r="4" fill="#ff6b6b" />
                                 -->
                                <!-- Desktop dots -->
                                <!-- <circle cx="0" cy="220" r="4" fill="#00ffcc" />
                                <circle cx="71" cy="210" r="4" fill="#00ffcc" />
                                <circle cx="142" cy="200" r="4" fill="#00ffcc" />
                                <circle cx="214" cy="190" r="4" fill="#00ffcc" />
                                <circle cx="285" cy="185" r="4" fill="#00ffcc" />
                                <circle cx="357" cy="180" r="4" fill="#00ffcc" />
                                <circle cx="428" cy="175" r="4" fill="#00ffcc" />
                                <circle cx="500" cy="170" r="4" fill="#00ffcc" />
                                 -->
                                <!-- Labels -->
                                <!-- <text x="20" y="50" fill="#ff6b6b" font-size="12">Mobile</text>
                                <text x="20" y="35" fill="#00ffcc" font-size="12">Desktop</text>
                            </svg>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section> -->

    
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