<?php
require_once 'config.php';
session_start();

if (!isset($_SESSION['username']) || !isset($_SESSION['user_id'])) {
  header("Location: signin.php");
  exit();
}

$user_id = $_SESSION['user_id'];

// Supprimer
if (isset($_GET['delete'])) {
    $idToDelete = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM projects WHERE id = ? AND user_id = ?");
    $stmt->execute([$idToDelete, $user_id]);
    header("Location: animationagence.php");
    exit();
}

// Ajouter ou Modifier
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $project_name = $_POST['project_name'] ?? '';
    $irrigation_type = $_POST['irrigation_type'] ?? '';
    $water_volume = $_POST['water_volume'] ?? '';
    $date = $_POST['date'] ?? '';
    $notes = $_POST['notes'] ?? '';
    $edit_id = $_POST['edit_id'] ?? '';

    if ($edit_id) {
        $stmt = $pdo->prepare("UPDATE projects SET project_name=?, irrigation_type=?, water_volume=?, date=?, notes=? WHERE id=? AND user_id=?");
        $stmt->execute([$project_name, $irrigation_type, $water_volume, $date, $notes, $edit_id, $user_id]);
    } else {
        //  Ajouter le projet
        $stmt = $pdo->prepare("INSERT INTO projects (project_name, irrigation_type, water_volume, date, notes, user_id) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$project_name, $irrigation_type, $water_volume, $date, $notes, $user_id]);

        //  Récupérer l'ID du nouveau projet
        $project_id = $pdo->lastInsertId();

        //  Ajouter les coordonnées si disponibles
        if (isset($_POST['a'], $_POST['b'])) {
            $a_array = $_POST['a'];
            $b_array = $_POST['b'];

            $stmtCoord = $pdo->prepare("INSERT INTO coordinates (x, y, id_project) VALUES (?, ?, ?)");

            for ($i = 0; $i < count($a_array); $i++) {
                $x = floatval($a_array[$i]);
                $y = floatval($b_array[$i]);
                $stmtCoord->execute([$x, $y, $project_id]);
            }
        }
    }

    header("Location: animationagence.php");
    exit();
}

// Récupérer les projets
$stmt = $pdo->prepare("SELECT * FROM projects WHERE user_id = ? ORDER BY date DESC");
$stmt->execute([$user_id]);
$projects = $stmt->fetchAll();

// Analytics calculations
$total_projects = count($projects);
$total_water_volume = array_sum(array_column($projects, 'water_volume'));
$avg_water_volume = $total_projects > 0 ? $total_water_volume / $total_projects : 0;

// Irrigation type statistics
$irrigation_stats = [];
foreach ($projects as $project) {
    $type = $project['irrigation_type'];
    if (!isset($irrigation_stats[$type])) {
        $irrigation_stats[$type] = ['count' => 0, 'volume' => 0];
    }
    $irrigation_stats[$type]['count']++;
    $irrigation_stats[$type]['volume'] += $project['water_volume'];
}

// Recent projects (last 30 days)
$recent_date = date('Y-m-d', strtotime('-30 days'));
$recent_projects = array_filter($projects, function($project) use ($recent_date) {
    return $project['date'] >= $recent_date;
});

// Monthly data for chart
$monthly_data = [];
foreach ($projects as $project) {
    $month = date('Y-m', strtotime($project['date']));
    if (!isset($monthly_data[$month])) {
        $monthly_data[$month] = ['projects' => 0, 'volume' => 0];
    }
    $monthly_data[$month]['projects']++;
    $monthly_data[$month]['volume'] += $project['water_volume'];
}
ksort($monthly_data);
?>


<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Dashboard Analytique - Agence du Bassin Hydraulique</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <!-- Leaflet CSS & JS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
  <!-- <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script> نستورد مكتبة Leaflet -->
  <style>
    /* Variables CSS personnalisées */
    :root {
      --primary-color: #3B82F6;
      --secondary-color: #1E40AF;
      --success-color: #10B981;
      --warning-color: #F59E0B;
      --danger-color: #EF4444;
      --dark-color: #1F2937;
      --light-gray: #F9FAFB;
      --border-color: #E5E7EB;
    }

    /* Animations personnalisées */
    @keyframes slideInDown {
      from { opacity: 0; transform: translateY(-30px); }
      to { opacity: 1; transform: translateY(0); }
    }

    @keyframes fadeInUp {
      from { opacity: 0; transform: translateY(20px); }
      to { opacity: 1; transform: translateY(0); }
    }

    @keyframes pulse {
      0%, 100% { opacity: 1; }
      50% { opacity: 0.7; }
    }

    @keyframes glow {
      0%, 100% { box-shadow: 0 0 20px rgba(59, 130, 246, 0.3); }
      50% { box-shadow: 0 0 30px rgba(59, 130, 246, 0.6); }
    }

    @keyframes float {
      0%, 100% { transform: translateY(0px); }
      50% { transform: translateY(-10px); }
    }

    /* Classes personnalisées */
    .animate-slide-down {
      animation: slideInDown 0.6s ease-out;
    }

    .animate-fade-up {
      animation: fadeInUp 0.8s ease-out;
    }

    .animate-glow {
      animation: glow 2s ease-in-out infinite;
    }

    .animate-float {
      animation: float 3s ease-in-out infinite;
    }

    .glass-effect {
      backdrop-filter: blur(15px);
      background: rgba(255, 255, 255, 0.9);
      border: 1px solid rgba(255, 255, 255, 0.3);
    }

    .glass-dark {
      backdrop-filter: blur(15px);
      background: rgba(30, 64, 175, 0.1);
      border: 1px solid rgba(59, 130, 246, 0.2);
    }

    .card-shadow {
      box-shadow: 0 25px 50px rgba(0, 0, 0, 0.1);
    }

    .btn-primary {
      background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
      transition: all 0.3s ease;
    }

    .btn-primary:hover {
      transform: translateY(-3px);
      box-shadow: 0 15px 30px rgba(59, 130, 246, 0.4);
    }

    .btn-warning {
      background: linear-gradient(135deg, #F59E0B, #D97706);
      color: white;
      transition: all 0.3s ease;
    }

    .btn-warning:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 16px rgba(245, 158, 11, 0.4);
    }

    .btn-danger {
      background: linear-gradient(135deg, #EF4444, #DC2626);
      color: white;
      transition: all 0.3s ease;
    }

    .btn-danger:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 16px rgba(239, 68, 68, 0.4);
    }

    /* Stats cards */
    .stat-card {
      background: linear-gradient(135deg, rgba(255,255,255,0.9), rgba(255,255,255,0.7));
      backdrop-filter: blur(20px);
      border: 1px solid rgba(255,255,255,0.3);
      transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
    }

    .stat-card:hover {
      transform: translateY(-8px) scale(1.02);
      box-shadow: 0 25px 50px rgba(0,0,0,0.15);
    }

    /* Chart container */
    .chart-container {
      background: rgba(255,255,255,0.95);
      backdrop-filter: blur(20px);
      border-radius: 24px;
      padding: 2rem;
      box-shadow: 0 20px 40px rgba(0,0,0,0.1);
    }

    /* Progress bars */
    .progress-bar {
      background: linear-gradient(90deg, #3B82F6, #1E40AF);
      border-radius: 10px;
      height: 8px;
      transition: all 0.3s ease;
    }

    .progress-container {
      background: rgba(59, 130, 246, 0.1);
      border-radius: 10px;
      height: 8px;
      overflow: hidden;
    }

    /* Notification personnalisée */
    #notification {
      opacity: 0;
      transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
      transform: translateY(-20px);
    }

    #notification.show {
      opacity: 1;
      transform: translateY(0);
    }

    /* Table responsive améliorée */
    .table-wrapper {
      background: rgba(255,255,255,0.95);
      backdrop-filter: blur(20px);
      border-radius: 24px;
      overflow: hidden;
      box-shadow: 0 25px 50px rgba(0,0,0,0.1);
    }

    .table-header {
      background: linear-gradient(135deg, #1E40AF, #3B82F6);
    }

    /* Search bar améliorée */
    .search-container {
      position: relative;
    }

    .search-container::before {
      content: "\f002";
      font-family: "Font Awesome 6 Free";
      font-weight: 900;
      position: absolute;
      left: 20px;
      top: 50%;
      transform: translateY(-50%);
      color: #9CA3AF;
      z-index: 10;
    }

    .search-input {
      padding-left: 56px !important;
      transition: all 0.3s ease;
      background: rgba(255,255,255,0.9);
      backdrop-filter: blur(10px);
    }

    .search-input:focus {
      transform: translateY(-2px);
      box-shadow: 0 15px 30px rgba(59, 130, 246, 0.2);
      background: rgba(255,255,255,0.95);
    }

    /* Mobile optimizations */
    @media (max-width: 768px) {
      .mobile-stack {
        flex-direction: column;
        gap: 0.5rem;
      }
      
      .mobile-full {
        width: 100% !important;
        margin-bottom: 0.5rem;
      }

      .stat-card {
        margin-bottom: 1rem;
      }
    }

    /* Effet de hover sur les lignes du tableau */
    tbody tr {
      transition: all 0.3s ease;
      background: rgba(255,255,255,0.7);
    }

    tbody tr:hover {
      background: linear-gradient(90deg, rgba(240, 249, 255, 0.9), rgba(239, 246, 255, 0.9));
      transform: translateX(8px);
      box-shadow: 0 8px 25px rgba(59, 130, 246, 0.15);
    }

    /* Toggle buttons */
    .toggle-btn {
      background: rgba(59, 130, 246, 0.1);
      border: 2px solid rgba(59, 130, 246, 0.3);
      transition: all 0.3s ease;
    }

    .toggle-btn.active {
      background: linear-gradient(135deg, #3B82F6, #1E40AF);
      color: white;
      box-shadow: 0 8px 20px rgba(59, 130, 246, 0.3);
    }

    /* Loading animation */
    .loading {
      display: inline-block;
      width: 20px;
      height: 20px;
      border: 3px solid rgba(255,255,255,.3);
      border-radius: 50%;
      border-top-color: #fff;
      animation: spin 1s ease-in-out infinite;
    }

    @keyframes spin {
      to { transform: rotate(360deg); }
    }
  </style>
</head>
<body class="bg-gradient-to-br from-slate-50 via-blue-50 to-indigo-100 min-h-screen">

  <!-- Notification Toast -->
  <div id="notification" class="fixed top-6 left-1/2 transform -translate-x-1/2 bg-gradient-to-r from-green-500 to-emerald-600 text-white px-8 py-4 rounded-2xl shadow-2xl z-50 flex items-center gap-3">
    <i class="fas fa-check-circle text-xl"></i>
    <span class="font-medium">Action réalisée avec succès !</span>
  </div>

  <!-- Header avec bouton déconnexion -->
  <div class="fixed top-6 right-6 z-40">
    <a href="logout.php" class="bg-gradient-to-r from-red-500 to-red-600 text-white px-6 py-3 rounded-full font-semibold shadow-xl hover:shadow-2xl transform hover:scale-105 transition-all duration-300 flex items-center gap-2 animate-float">
      <i class="fas fa-sign-out-alt"></i>
      <span class="hidden sm:inline">Déconnexion</span>
    </a>
  </div>

  <!-- Toggle View Buttons -->
  <div class="fixed top-6 left-6 z-40 flex gap-2">
    <button id="dashboardView" class="toggle-btn active px-4 py-2 rounded-full font-semibold flex items-center gap-2 transition-all duration-300">
      <i class="fas fa-chart-line"></i>
      <span class="hidden sm:inline">Dashboard</span>
    </button>
    <button id="tableView" class="toggle-btn px-4 py-2 rounded-full font-semibold flex items-center gap-2 transition-all duration-300">
      <i class="fas fa-table"></i>
      <span class="hidden sm:inline">Tableau</span>
    </button>
  </div>

  <div class="container mx-auto px-4 py-8 pt-24">

    <!-- Header Principal -->
    <header class="text-center mb-12 animate-slide-down">
      <div class="glass-effect rounded-3xl p-8 shadow-2xl mx-auto max-w-5xl animate-glow">
        <div class="flex items-center justify-center mb-6">
          <div class="bg-gradient-to-r from-blue-600 to-indigo-600 p-6 rounded-3xl shadow-2xl animate-float">
            <i class="fas fa-tint text-4xl text-white"></i>
          </div>
        </div>
        <h1 class="text-5xl lg:text-6xl font-bold bg-gradient-to-r from-blue-700 to-indigo-700 bg-clip-text text-transparent mb-4">
          Agence du Bassin Hydraulique - Errachidia
        </h1>
        <p class="text-xl text-gray-600 font-medium mb-4">Dashboard Analytique</p>
        <div class="flex justify-center">
          <div class="bg-gradient-to-r from-blue-100 to-indigo-100 px-8 py-3 rounded-full">
            <span class="text-blue-700 font-semibold text-lg">Gestion  des Projets d'Irrigation</span>
          </div>
        </div>
      </div>
    </header>

    <!-- Dashboard View -->
    <div id="dashboard-section" class="space-y-8">
      
      <!-- Statistics Cards -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 animate-fade-up">
        
        <!-- Total Projects -->
        <div class="stat-card rounded-3xl p-6 text-center">
          <div class="bg-gradient-to-r from-blue-500 to-blue-600 w-16 h-16 rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-lg">
            <i class="fas fa-project-diagram text-2xl text-white"></i>
          </div>
          <h3 class="text-3xl font-bold text-gray-800 mb-2"><?= $total_projects ?></h3>
          <p class="text-gray-600 font-medium">Projets Total</p>
          <div class="mt-3">
            <span class="text-sm text-green-600 font-semibold">
              <i class="fas fa-arrow-up mr-1"></i>
              <?= count($recent_projects) ?> ce mois
            </span>
          </div>
        </div>

        <!-- Total Water Volume -->
        <div class="stat-card rounded-3xl p-6 text-center">
          <div class="bg-gradient-to-r from-cyan-500 to-cyan-600 w-16 h-16 rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-lg">
            <i class="fas fa-tachometer-alt text-2xl text-white"></i>
          </div>
          <h3 class="text-3xl font-bold text-gray-800 mb-2"><?= number_format($total_water_volume, 1) ?></h3>
          <p class="text-gray-600 font-medium">Volume Total (m³)</p>
          <div class="mt-3">
            <span class="text-sm text-blue-600 font-semibold">
              <i class="fas fa-droplet mr-1"></i>
              Consommation
            </span>
          </div>
        </div>

        <!-- Average Volume -->
        <div class="stat-card rounded-3xl p-6 text-center">
          <div class="bg-gradient-to-r from-green-500 to-green-600 w-16 h-16 rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-lg">
            <i class="fas fa-chart-bar text-2xl text-white"></i>
          </div>
          <h3 class="text-3xl font-bold text-gray-800 mb-2"><?= number_format($avg_water_volume, 1) ?></h3>
          <p class="text-gray-600 font-medium">Moyenne (m³)</p>
          <div class="mt-3">
            <span class="text-sm text-purple-600 font-semibold">
              <i class="fas fa-calculator mr-1"></i>
              Par projet
            </span>
          </div>
        </div>

        <!-- Irrigation Types -->
        <div class="stat-card rounded-3xl p-6 text-center">
          <div class="bg-gradient-to-r from-purple-500 to-purple-600 w-16 h-16 rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-lg">
            <i class="fas fa-seedling text-2xl text-white"></i>
          </div>
          <h3 class="text-3xl font-bold text-gray-800 mb-2"><?= count($irrigation_stats) ?></h3>
          <p class="text-gray-600 font-medium">Types d'Irrigation</p>
          <div class="mt-3">
            <span class="text-sm text-orange-600 font-semibold">
              <i class="fas fa-leaf mr-1"></i>
              Variétés
            </span>
          </div>
        </div>

      </div>

      <!-- Charts Section -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 animate-fade-up">
        
        <!-- Monthly Trend Chart -->
        <div class="chart-container">
          <h3 class="text-xl font-bold text-gray-800 mb-6 flex items-center gap-3">
            <i class="fas fa-chart-line text-blue-500"></i>
            Évolution Mensuelle
          </h3>
          <canvas id="monthlyChart" width="400" height="200"></canvas>
        </div>

        <!-- Irrigation Types Distribution -->
        <div class="chart-container">
          <h3 class="text-xl font-bold text-gray-800 mb-6 flex items-center gap-3">
            <i class="fas fa-chart-pie text-green-500"></i>
            Distribution par Type
          </h3>
          <canvas id="irrigationChart" width="400" height="200"></canvas>
        </div>

      </div>

      <!-- Irrigation Statistics -->
      <div class="glass-effect rounded-3xl p-8 shadow-2xl animate-fade-up">
        <h3 class="text-2xl font-bold text-gray-800 mb-8 flex items-center gap-3">
          <i class="fas fa-analytics text-indigo-500"></i>
          Analyse Détaillée par Type d'Irrigation
        </h3>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
          <?php foreach ($irrigation_stats as $type => $stats): ?>
            <?php 
            $percentage = $total_projects > 0 ? ($stats['count'] / $total_projects) * 100 : 0;
            $avg_volume = $stats['count'] > 0 ? $stats['volume'] / $stats['count'] : 0;
            ?>
            <div class="bg-white/70 rounded-2xl p-6 shadow-lg hover:shadow-xl transition-all duration-300">
              <div class="flex items-center gap-3 mb-4">
                <div class="bg-gradient-to-r from-green-400 to-green-500 w-12 h-12 rounded-xl flex items-center justify-center">
                  <i class="fas fa-seedling text-white"></i>
                </div>
                <h4 class="font-bold text-gray-800"><?= htmlspecialchars($type) ?></h4>
              </div>
              
              <div class="space-y-3">
                <div class="flex justify-between items-center">
                  <span class="text-gray-600">Projets:</span>
                  <span class="font-bold text-blue-600"><?= $stats['count'] ?></span>
                </div>
                
                <div class="flex justify-between items-center">
                  <span class="text-gray-600">Volume Total:</span>
                  <span class="font-bold text-cyan-600"><?= number_format($stats['volume'], 1) ?> m³</span>
                </div>
                
                <div class="flex justify-between items-center">
                  <span class="text-gray-600">Moyenne:</span>
                  <span class="font-bold text-green-600"><?= number_format($avg_volume, 1) ?> m³</span>
                </div>
                
                <div class="mt-4">
                  <div class="flex justify-between text-sm text-gray-600 mb-1">
                    <span>Pourcentage</span>
                    <span><?= number_format($percentage, 1) ?>%</span>
                  </div>
                  <div class="progress-container">
                    <div class="progress-bar" style="width: <?= $percentage ?>%"></div>
                  </div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

    </div>

    <!-- Table View (Initially Hidden) -->
    <div id="table-section" class="space-y-8 hidden">
      
      <!-- Formulaire Principal -->
      <div class="animate-fade-up mb-12">
        <form method="POST" class="glass-effect rounded-3xl p-8 shadow-2xl max-w-6xl mx-auto" id="projectForm">
          <input type="hidden" name="edit_id" id="edit_id">
          
          <div class="flex items-center gap-3 mb-8">
            <div class="bg-gradient-to-r from-blue-500 to-indigo-500 p-4 rounded-xl shadow-lg">
              <i class="fas fa-plus text-white text-lg"></i>
            </div>
            <h2 class="text-2xl font-bold text-gray-800">Nouveau Projet d'Irrigation</h2>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
            <!-- Nom du projet -->
            <div class="space-y-2">
              <label class="flex items-center gap-2 font-semibold text-gray-700">
                <i class="fas fa-project-diagram text-blue-500"></i>
                Nom du projet
              </label>
              <input type="text" name="project_name" id="project_name" 
                     class="w-full p-4 border-2 border-gray-200 rounded-xl focus:border-blue-500 focus:ring-4 focus:ring-blue-100 transition-all duration-300 bg-white/70" 
                     placeholder="Entrez le nom du projet" required>
            </div>

            <!-- Type d'irrigation -->
            <div class="space-y-2">
              <label class="flex items-center gap-2 font-semibold text-gray-700">
                <i class="fas fa-seedling text-green-500"></i>
                Type d'irrigation
              </label>
              <select name="irrigation_type" id="irrigation_type" 
                      class="w-full p-4 border-2 border-gray-200 rounded-xl focus:border-blue-500 focus:ring-4 focus:ring-blue-100 transition-all duration-300 bg-white/70" required>
                <option value="">-- Sélectionner le type --</option>
                <option value="Goutte à goutte">🌱 Goutte à goutte</option>
                <option value="Aspersion">💧 Aspersion</option>
                <option value="Submersion">🌊 Submersion</option>
              </select>
            </div>

            <!-- Volume d'eau -->
            <div class="space-y-2">
              <label class="flex items-center gap-2 font-semibold text-gray-700">
                <i class="fas fa-tachometer-alt text-cyan-500"></i>
                Volume d'eau (m³)
              </label>
              <input type="number" step="0.1" name="water_volume" id="water_volume" 
                     class="w-full p-4 border-2 border-gray-200 rounded-xl focus:border-blue-500 focus:ring-4 focus:ring-blue-100 transition-all duration-300 bg-white/70" 
                     placeholder="0.0" required>
            </div>

            <!-- Date -->
            <div class="space-y-2">
              <label class="flex items-center gap-2 font-semibold text-gray-700">
                <i class="fas fa-calendar-alt text-purple-500"></i>
                Date
              </label>
              <input type="date" name="date" id="date" 
                     class="w-full p-4 border-2 border-gray-200 rounded-xl focus:border-blue-500 focus:ring-4 focus:ring-blue-100 transition-all duration-300 bg-white/70" required>
            </div>

            <!-- Remarques -->
            <div class="space-y-2 md:col-span-2">
              <label class="flex items-center gap-2 font-semibold text-gray-700">
                <i class="fas fa-sticky-note text-yellow-500"></i>
                Remarques
              </label>
              <textarea name="notes" id="notes" 
                        class="w-full p-4 border-2 border-gray-200 rounded-xl focus:border-blue-500 focus:ring-4 focus:ring-blue-100 transition-all duration-300 bg-white/70 resize-none" 
                        rows="4" placeholder="Ajoutez vos remarques..."></textarea>
            </div>
           <!-- Coordonnées (Points) -->
<div class="space-y-4 md:col-span-3">
  <label class="flex items-center gap-2 font-semibold text-gray-700">
    <i class="fas fa-map-marker-alt text-red-500"></i>
    Coordonnées du projet
  </label>

  <div id="coordinates-container" class="space-y-6">
    <!-- Premier Point par défaut -->
    <div class="coordinate-pair">
      <p class="font-semibold text-gray-600 mb-2"><i class="fas fa-map-pin text-red-400 mr-1"></i> Point 1</p>
      <div class="flex flex-col md:flex-row gap-4">
        <input required="true" type="text" name="a[]" placeholder="Coordonnée X"
               class="w-full md:w-1/2 p-4 border-2 border-gray-200 rounded-xl focus:border-blue-500 focus:ring-4 focus:ring-blue-100 bg-white/70" required>
        <input type="text" name="b[]" placeholder="Coordonnée Y"
               class="w-full md:w-1/2 p-4 border-2 border-gray-200 rounded-xl focus:border-blue-500 focus:ring-4 focus:ring-blue-100 bg-white/70" required>
      </div>
    </div>
    <div class="coordinate-pair">
      <p class="font-semibold text-gray-600 mb-2"><i class="fas fa-map-pin text-red-400 mr-1"></i> Point 2</p>
      <div class="flex flex-col md:flex-row gap-4">
        <input required="true" type="text" name="a[]" placeholder="Coordonnée X"
               class="w-full md:w-1/2 p-4 border-2 border-gray-200 rounded-xl focus:border-blue-500 focus:ring-4 focus:ring-blue-100 bg-white/70" required>
        <input type="text" name="b[]" placeholder="Coordonnée Y"
               class="w-full md:w-1/2 p-4 border-2 border-gray-200 rounded-xl focus:border-blue-500 focus:ring-4 focus:ring-blue-100 bg-white/70" required>
      </div>
    </div>
    <div class="coordinate-pair">
      <p class="font-semibold text-gray-600 mb-2"><i class="fas fa-map-pin text-red-400 mr-1"></i> Point 3</p>
      <div class="flex flex-col md:flex-row gap-4">
        <input required="true" type="text" name="a[]" placeholder="Coordonnée X"
               class="w-full md:w-1/2 p-4 border-2 border-gray-200 rounded-xl focus:border-blue-500 focus:ring-4 focus:ring-blue-100 bg-white/70" required>
        <input type="text" name="b[]" placeholder="Coordonnée Y"
               class="w-full md:w-1/2 p-4 border-2 border-gray-200 rounded-xl focus:border-blue-500 focus:ring-4 focus:ring-blue-100 bg-white/70" required>
      </div>
    </div>
  </div>

  <!-- Button Ajouter Point -->
  <button type="button" onclick="addCoordinate()"
          class="mt-2 bg-blue-500 text-white px-6 py-2 rounded-xl hover:bg-blue-600 transition">
    <i class="fas fa-plus-circle mr-1"></i> Ajouter Point
  </button>
</div>

            
          </div>

          <!-- Boutons d'action -->
          <div class="flex flex-wrap gap-4 justify-center lg:justify-start">
            <button type="submit" class="btn-primary px-8 py-4 rounded-xl font-semibold text-white shadow-lg flex items-center gap-3 hover:shadow-2xl transition-all duration-300">
              <i class="fas fa-save"></i>
              Enregistrer le Projet
            </button>
            <button type="button" id="resetBtn" class="bg-gray-500 hover:bg-gray-600 px-8 py-4 rounded-xl font-semibold text-white shadow-lg flex items-center gap-3 transition-all duration-300">
              <i class="fas fa-times"></i>
              Annuler
            </button>
            <button type="button" onclick="exportToCSV()" class="bg-gradient-to-r from-green-500 to-emerald-600 hover:from-green-600 hover:to-emerald-700 px-8 py-4 rounded-xl font-semibold text-white shadow-lg flex items-center gap-3 transition-all duration-300">
              <i class="fas fa-download"></i>
              Exporter CSV
            </button>
          </div>
        </form>
      </div>

      <!-- Barre de recherche -->
      <div class="max-w-6xl mx-auto mb-8 animate-fade-up">
        <div class="search-container">
          <input type="text" id="searchBar" 
                 class="search-input w-full px-6 py-5 border-2 border-gray-200 rounded-2xl shadow-lg focus:border-blue-500 focus:ring-4 focus:ring-blue-100 transition-all duration-300" 
                 placeholder="🔍 Rechercher un projet par nom, type, date...">
        </div>
      </div>

      <!-- Tableau des projets -->
      <div class="max-w-6xl mx-auto animate-fade-up">
        <div class="table-wrapper">
          <!-- Header du tableau -->
          <div class="table-header p-6">
            <div class="flex items-center gap-3 mb-2">
              <i class="fas fa-list text-white text-xl"></i>
              <h3 class="text-xl font-bold text-white">Liste des Projets</h3>
            </div>
            <p class="text-blue-100">Gérez et suivez tous vos projets d'irrigation</p>
          </div>

          <!-- Tableau responsive -->
          <div class="overflow-x-auto">
            <table class="min-w-full">
              <thead class="bg-gray-50">
                <tr>
                  <th class="py-4 px-6 text-left font-bold text-gray-700 border-b">
                    <i class="fas fa-project-diagram mr-2 text-blue-500"></i>Nom du Projet
                  </th>
                  <th class="py-4 px-6 text-center font-bold text-gray-700 border-b">
                    <i class="fas fa-seedling mr-2 text-green-500"></i>Type
                  </th>
                  <th class="py-4 px-6 text-center font-bold text-gray-700 border-b">
                    <i class="fas fa-tachometer-alt mr-2 text-cyan-500"></i>Volume (m³)
                  </th>
                  <th class="py-4 px-6 text-center font-bold text-gray-700 border-b">
                    <i class="fas fa-calendar mr-2 text-purple-500"></i>Date
                  </th>
                  <th class="py-4 px-6 text-center font-bold text-gray-700 border-b">
                    <i class="fas fa-sticky-note mr-2 text-yellow-500"></i>Remarques
                  </th>
                  <th class="py-4 px-6 text-center font-bold text-gray-700 border-b">
                    <i class="fas fa-cogs mr-2 text-gray-500"></i>Actions
                  </th>
                </tr>
              </thead>
              <tbody id="projectTable">
                <?php foreach ($projects as $project): ?>
                  <tr class="border-b hover:bg-blue-50 transition-all duration-300">
                    <td class="py-4 px-6 font-medium text-gray-800"><?= htmlspecialchars($project['project_name']) ?></td>
                    <td class="py-4 px-6 text-center">
                      <span class="bg-green-100 text-green-700 px-3 py-1 rounded-full text-sm font-medium"><?= htmlspecialchars($project['irrigation_type']) ?></span>
                    </td>
                    <td class="py-4 px-6 text-center font-mono text-blue-600 font-semibold"><?= htmlspecialchars($project['water_volume']) ?></td>
                    <td class="py-4 px-6 text-center text-gray-600"><?= htmlspecialchars($project['date']) ?></td>
                    <td class="py-4 px-6 text-center text-gray-600 max-w-xs truncate"><?= htmlspecialchars($project['notes']) ?></td>
                    <td class="py-4 px-6">
                      <div class="flex gap-2 justify-center mobile-stack">
                        <button onclick='editProject(<?= json_encode($project) ?>)' 
                                class="btn-warning px-4 py-2 rounded-lg font-medium text-sm mobile-full flex items-center gap-2 justify-center">
                          <i class="fas fa-edit"></i>
                          <span class="hidden sm:inline">Modifier</span>
                        </button>
                        <a href="?delete=<?= $project['id'] ?>" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce projet ?')" 
                           class="btn-danger px-4 py-2 rounded-lg font-medium text-sm mobile-full flex items-center gap-2 justify-center no-underline">
                          <i class="fas fa-trash"></i>
                          <span class="hidden sm:inline">Supprimer</span>
                        </a>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

    </div>

  </div>

  <!-- Scripts JavaScript -->
  <script>
    // Variables globales
    const form = document.getElementById('projectForm');
    const resetBtn = document.getElementById('resetBtn');
    const searchBar = document.getElementById('searchBar');
    const tableRows = document.querySelectorAll('#projectTable tr');
    const dashboardViewBtn = document.getElementById('dashboardView');
    const tableViewBtn = document.getElementById('tableView');
    const dashboardSection = document.getElementById('dashboard-section');
    const tableSection = document.getElementById('table-section');

    // Toggle entre Dashboard et Table
    dashboardViewBtn.addEventListener('click', () => {
      showDashboard();
    });

    tableViewBtn.addEventListener('click', () => {
      showTable();
    });

    function showDashboard() {
      dashboardSection.classList.remove('hidden');
      tableSection.classList.add('hidden');
      dashboardViewBtn.classList.add('active');
      tableViewBtn.classList.remove('active');
      
      // Réinitialiser les graphiques
      setTimeout(initCharts, 300);
    }

    function showTable() {
      dashboardSection.classList.add('hidden');
      tableSection.classList.remove('hidden');
      dashboardViewBtn.classList.remove('active');
      tableViewBtn.classList.add('active');
    }

    // Initialisation des graphiques
    function initCharts() {
      // Données mensuelles PHP vers JavaScript
      const monthlyData = <?= json_encode($monthly_data) ?>;
      const irrigationStats = <?= json_encode($irrigation_stats) ?>;

      // Graphique d'évolution mensuelle
      const monthlyCtx = document.getElementById('monthlyChart');
      if (monthlyCtx) {
        const monthlyLabels = Object.keys(monthlyData);
        const monthlyProjects = Object.values(monthlyData).map(d => d.projects);
        const monthlyVolumes = Object.values(monthlyData).map(d => d.volume);

        new Chart(monthlyCtx, {
          type: 'line',
          data: {
            labels: monthlyLabels,
            datasets: [{
              label: 'Projets',
              data: monthlyProjects,
              borderColor: 'rgb(59, 130, 246)',
              backgroundColor: 'rgba(59, 130, 246, 0.1)',
              tension: 0.4,
              fill: true,
              yAxisID: 'y'
            }, {
              label: 'Volume (m³)',
              data: monthlyVolumes,
              borderColor: 'rgb(16, 185, 129)',
              backgroundColor: 'rgba(16, 185, 129, 0.1)',
              tension: 0.4,
              fill: true,
              yAxisID: 'y1'
            }]
          },
          options: {
            responsive: true,
            plugins: {
              legend: {
                position: 'top',
              },
              title: {
                display: true,
                text: 'Évolution des Projets et Volumes'
              }
            },
            scales: {
              y: {
                type: 'linear',
                display: true,
                position: 'left',
                title: {
                  display: true,
                  text: 'Nombre de Projets'
                }
              },
              y1: {
                type: 'linear',
                display: true,
                position: 'right',
                title: {
                  display: true,
                  text: 'Volume (m³)'
                },
                grid: {
                  drawOnChartArea: false,
                }
              }
            }
          }
        });
      }

      // Graphique en secteurs pour les types d'irrigation
      const irrigationCtx = document.getElementById('irrigationChart');
      if (irrigationCtx) {
        const irrigationLabels = Object.keys(irrigationStats);
        const irrigationCounts = Object.values(irrigationStats).map(s => s.count);
        
        const colors = [
          'rgba(59, 130, 246, 0.8)',
          'rgba(16, 185, 129, 0.8)',
          'rgba(245, 158, 11, 0.8)',
          'rgba(239, 68, 68, 0.8)',
          'rgba(139, 92, 246, 0.8)'
        ];

        new Chart(irrigationCtx, {
          type: 'doughnut',
          data: {
            labels: irrigationLabels,
            datasets: [{
              data: irrigationCounts,
              backgroundColor: colors.slice(0, irrigationLabels.length),
              borderColor: colors.slice(0, irrigationLabels.length).map(c => c.replace('0.8', '1')),
              borderWidth: 2,
              hoverOffset: 10
            }]
          },
          options: {
            responsive: true,
            plugins: {
              legend: {
                position: 'bottom',
                labels: {
                  padding: 20,
                  usePointStyle: true,
                  font: {
                    size: 12
                  }
                }
              },
              title: {
                display: true,
                text: 'Répartition des Types d\'Irrigation'
              }
            },
            cutout: '60%'
          }
        });
      }
    }

    // Fonction d'édition avec animation améliorée
    function editProject(project) {
      // Basculer vers la vue tableau si on est sur le dashboard
      if (!tableSection.classList.contains('hidden')) {
        // Déjà sur la vue tableau
      } else {
        showTable();
        setTimeout(() => {
          fillFormAndAnimate(project);
        }, 300);
        return;
      }
      
      fillFormAndAnimate(project);
    }

    function fillFormAndAnimate(project) {
      // Remplir le formulaire
      document.getElementById('edit_id').value = project.id;
      document.getElementById('project_name').value = project.project_name;
      document.getElementById('irrigation_type').value = project.irrigation_type;
      document.getElementById('water_volume').value = project.water_volume;
      document.getElementById('date').value = project.date;
      document.getElementById('notes').value = project.notes;

      // Scroll vers le haut avec animation
      window.scrollTo({ top: 0, behavior: 'smooth' });

      // Affichage notification
      showNotification('Projet prêt à être modifié !', 'success');

      // Animation du formulaire
      form.style.transform = "scale(1.02)";
      form.style.boxShadow = "0 25px 50px rgba(59, 130, 246, 0.3)";
      setTimeout(() => {
        form.style.transform = "scale(1)";
        form.style.boxShadow = "";
      }, 300);
    }

    // Fonction de notification améliorée
    function showNotification(message, type = 'success') {
      const notif = document.getElementById("notification");
      const icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle';
      const bgColor = type === 'success' ? 'from-green-500 to-emerald-600' : 'from-yellow-500 to-orange-600';
      
      notif.innerHTML = `
        <i class="fas ${icon} text-xl"></i>
        <span class="font-medium">${message}</span>
      `;
      notif.className = `fixed top-6 left-1/2 transform -translate-x-1/2 bg-gradient-to-r ${bgColor} text-white px-8 py-4 rounded-2xl shadow-2xl z-50 flex items-center gap-3`;
      
      notif.classList.add("show");
      setTimeout(() => {
        notif.classList.remove("show");
      }, 3000);
    }

    // Reset du formulaire avec animation
    resetBtn.addEventListener('click', () => {
      form.reset();
      document.getElementById('edit_id').value = '';
      
      // Animation de reset
      form.style.transform = "scale(0.98)";
      setTimeout(() => {
        form.style.transform = "scale(1)";
      }, 150);
      
      showNotification('Formulaire réinitialisé', 'success');
    });

    // Recherche en temps réel améliorée
    searchBar.addEventListener('input', (e) => {
      const searchValue = e.target.value.toLowerCase();
      let visibleCount = 0;
      
      tableRows.forEach(row => {
        const text = row.innerText.toLowerCase();
        const shouldShow = text.includes(searchValue);
        row.style.display = shouldShow ? '' : 'none';
        
        if (shouldShow && searchValue) {
          row.style.backgroundColor = '#FEF3C7';
          setTimeout(() => {
            row.style.backgroundColor = '';
          }, 1000);
          visibleCount++;
        } else if (shouldShow) {
          visibleCount++;
        }
      });
      
      // Afficher le nombre de résultats
      if (searchValue) {
        showNotification(`${visibleCount} projet(s) trouvé(s)`, 'success');
      }
    });

    // Export CSV amélioré avec loading
    function exportToCSV() {
      const button = event.target.closest('button');
      const originalText = button.innerHTML;
      
      // Animation du bouton
      button.innerHTML = '<div class="loading mr-2"></div>Export en cours...';
      button.disabled = true;

      setTimeout(() => {
        const rows = [['Nom du Projet','Type d\'Irrigation','Volume d\'eau (m³)','Date','Remarques']];
        
        document.querySelectorAll('#projectTable tr').forEach(tr => {
          if (tr.style.display !== 'none') {
            const cols = tr.querySelectorAll('td');
            if (cols.length > 0) {
              const row = [
                cols[0]?.innerText.trim() || '',
                cols[1]?.innerText.trim() || '',
                cols[2]?.innerText.trim() || '',
                cols[3]?.innerText.trim() || '',
                cols[4]?.innerText.trim() || ''
              ];
              rows.push(row);
            }
          }
        });

        const csvContent = "data:text/csv;charset=utf-8,\uFEFF" + 
          rows.map(row => row.map(field => `"${field}"`).join(",")).join("\n");
        
        const link = document.createElement('a');
        link.href = csvContent;
        link.download = `projets_irrigation_${new Date().toISOString().split('T')[0]}.csv`;
        link.click();

        // Restaurer le bouton
        button.innerHTML = originalText;
        button.disabled = false;
        
        showNotification('Export CSV réussi !', 'success');
      }, 1500);
    }

    // Animation d'entrée des éléments améliorée
    const observerOptions = {
      threshold: 0.1,
      rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.style.opacity = '1';
          entry.target.style.transform = 'translateY(0)';
        }
      });
    }, observerOptions);

    // Observer tous les éléments avec animation
    document.querySelectorAll('.animate-fade-up, .stat-card').forEach(el => {
      el.style.opacity = '0';
      el.style.transform = 'translateY(30px)';
      el.style.transition = 'all 0.6s ease-out';
      observer.observe(el);
    });

    // Initialisation
    window.addEventListener('load', () => {
      // Auto-focus sur le premier champ si on est sur la vue tableau
      if (!tableSection.classList.contains('hidden')) {
        document.getElementById('project_name').focus();
      }
      
      // Initialiser les graphiques
      initCharts();
      
      // Animation d'entrée pour les cartes de statistiques
      const statCards = document.querySelectorAll('.stat-card');
      statCards.forEach((card, index) => {
        setTimeout(() => {
          card.style.transform = 'translateY(0) scale(1)';
          card.style.opacity = '1';
        }, index * 100);
      });
    });

    // Animation des cartes de stats au hover
    document.querySelectorAll('.stat-card').forEach(card => {
      card.addEventListener('mouseenter', () => {
        card.style.transform = 'translateY(-8px) scale(1.02)';
      });
      
      card.addEventListener('mouseleave', () => {
        card.style.transform = 'translateY(0) scale(1)';
      });
    });

    // Effet de parallaxe subtil pour l'en-tête
    window.addEventListener('scroll', () => {
      const scrolled = window.pageYOffset;
      const header = document.querySelector('header');
      if (header) {
        header.style.transform = `translateY(${scrolled * 0.1}px)`;
      }
    });
  </script>
<script>
let pointCount = 3;

function addCoordinate() {
  pointCount++; // نزيد الرقم ديال point

  const container = document.getElementById('coordinates-container');
  const div = document.createElement('div');
  div.classList.add('coordinate-pair');

  div.innerHTML = `
    <p class="font-semibold text-gray-600 mb-2"><i class="fas fa-map-pin text-red-400 mr-1"></i> Point ${pointCount}</p>
    <div class="flex flex-col md:flex-row gap-4">
      <input type="text" name="a[]" placeholder="Coordonnée X"
             class="w-full md:w-1/2 p-4 border-2 border-gray-200 rounded-xl focus:border-blue-500 focus:ring-4 focus:ring-blue-100 bg-white/70" required>
      <input type="text" name="b[]" placeholder="Coordonnée Y"
             class="w-full md:w-1/2 p-4 border-2 border-gray-200 rounded-xl focus:border-blue-500 focus:ring-4 focus:ring-blue-100 bg-white/70" required>
    </div>
  `;

  container.appendChild(div);
}
</script>


</body>
</html>