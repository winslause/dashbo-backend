<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
require_once 'config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        body { overflow-x: hidden; }
        .sidebar { transition: transform 0.3s ease-in-out; background-color: #1e40af; width: 256px; flex-shrink: 0; height: 100vh; position: fixed; top: 0; left: 0; z-index: 1000; }
        .sidebar-collapsed { transform: translateX(-100%); }
        .sidebar-expanded { transform: translateX(0); }
        .content { transition: margin-left 0.3s ease-in-out; width: 100%; margin-left: 256px; }
        .content-expanded { margin-left: 0; }
        .progress-bar { height: 10px; border-radius: 5px; }
        .chart-container { position: relative; height: 300px; width: 100%; }
        .table-responsive { overflow-x: auto; -webkit-overflow-scrolling: touch; width: 100%; }
        .weather-card { transition: transform 0.2s; }
        .weather-card:hover { transform: scale(1.05); }
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); width: 256px; background-color: #1e40af; box-shadow: 2px 0 5px rgba(0, 0, 0, 0.2); }
            .sidebar-expanded { transform: translateX(0); }
            .content { margin-left: 0; padding: 0.5rem; display: flex; flex-direction: column; align-items: center; }
            #sidebarToggle { display: block; position: fixed; top: 0.5rem; left: 0.5rem; z-index: 1001; background: #fff; padding: 0.5rem; border-radius: 0.25rem; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1); }
            header { display: flex; align-items: center; justify-content: space-between; padding: 0.5rem 1rem; width: 100%; box-sizing: border-box; }
            header h1 { font-size: 1rem; text-align: center; flex-grow: 1; margin: 0 0.5rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
            header .flex.items-center img { width: 1.5rem; height: 1.5rem; }
            header .flex.items-center span { font-size: 0.875rem; margin-left: 0.25rem; }
            .grid-cols-1.md\:grid-cols-2.lg\:grid-cols-4, .grid-cols-1.md\:grid-cols-3, .grid-cols-1.md\:grid-cols-2 { grid-template-columns: 1fr; gap: 0.5rem; width: 100%; }
            .table-responsive table { width: 100%; min-width: 600px; }
            .table-responsive th, .table-responsive td { padding: 0.5rem; font-size: 0.875rem; }
            .table-responsive th { background: #f9fafb; font-weight: 600; text-align: left; }
            .table-responsive td { border-bottom: 1px solid #e5e7eb; text-align: left; }
            main.p-6 { padding: 0.5rem; width: 100%; }
            .chart-container { height: 200px; }
            .modal .max-w-md { width: 95%; margin: 0 auto; }
            .bg-white.rounded-lg.shadow.p-6 { padding: 0.5rem; width: 100%; }
            .flex.justify-between.items-center.mb-4 { flex-direction: column; gap: 0.5rem; }
            button.bg-blue-500 { width: 100%; text-align: center; }
            .grid-cols-3 { grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); }
        }
        @media (min-width: 769px) {
            .sidebar { transform: translateX(0); }
            #sidebarToggle { display: none; }
            .content { margin-left: 256px; }
        }
        .main-section { display: none; }
        .main-section.active { display: block; width: 100%; }
        .error { border-color: red !important; }
        .error-message { color: red; font-size: 0.875rem; margin-top: 0.25rem; }
    </style>
</head>
<body class="bg-gray-100">
    <div class="flex h-screen overflow-hidden">
        <!-- Sidebar -->
        <div class="sidebar bg-blue-800 text-white">
            <div class="p-4 flex items-center">
                <i class="fas fa-hard-hat text-2xl mr-3"></i>
                <span class="logo-text text-xl font-bold">JengaPro</span>
            </div>
            <nav class="mt-6">
                <div class="nav-item px-6 py-3 flex items-center hover:bg-blue-700 cursor-pointer" data-section="dashboard">
                    <i class="fas fa-tachometer-alt mr-3"></i>
                    <span class="sidebar-text">Dashboard</span>
                </div>
                <div class="nav-item px-6 py-3 flex items-center hover:bg-blue-700 cursor-pointer" data-section="materials">
                    <i class="fas fa-boxes mr-3"></i>
                    <span class="sidebar-text">Materials</span>
                </div>
                <div class="nav-item px-6 py-3 flex items-center hover:bg-blue-700 cursor-pointer" data-section="workers">
                    <i class="fas fa-users mr-3"></i>
                    <span class="sidebar-text">Workers</span>
                </div>
                <div class="nav-item px-6 py-3 flex items-center hover:bg-blue-700 cursor-pointer" data-section="payments">
                    <i class="fas fa-money-bill-wave mr-3"></i>
                    <span class="sidebar-text">Payments</span>
                </div>
                <div class="nav-item px-6 py-3 flex items-center hover:bg-blue-700 cursor-pointer" data-section="progress">
                    <i class="fas fa-chart-line mr-3"></i>
                    <span class="sidebar-text">Progress</span>
                </div>
                <div class="nav-item px-6 py-3 flex items-center hover:bg-blue-700 cursor-pointer" data-section="weather">
                    <i class="fas fa-cloud-sun mr-3"></i>
                    <span class="sidebar-text">Weather</span>
                </div>
                <div class="nav-item px-6 py-3 flex items-center hover:bg-blue-700 cursor-pointer" data-section="settings">
                    <i class="fas fa-cog mr-3"></i>
                    <span class="sidebar-text">Settings</span>
                </div>
                <div class="nav-item px-6 py-3 flex items-center hover:bg-blue-700 cursor-pointer" data-section="team">
                    <i class="fas fa-user-friends mr-3"></i>
                    <span class="sidebar-text">Site Team</span>
                </div>
                <div class="nav-item px-6 py-3 flex items-center hover:bg-blue-700 cursor-pointer" data-section="users">
                    <i class="fas fa-user-plus mr-3"></i>
                    <span class="sidebar-text">Manage Users</span>
                </div>
                <div class="nav-item px-6 py-3 flex items-center hover:bg-blue-700 cursor-pointer" onclick="window.location.href='login.php?action=logout'">
                    <i class="fas fa-sign-out-alt mr-3"></i>
                    <span class="sidebar-text">Logout</span>
                </div>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="content flex-1 overflow-auto">
            <!-- Top Navigation -->
            <header class="bg-white shadow-sm py-4 px-6 flex justify-between items-center">
                <div class="flex items-center">
                    <button id="sidebarToggle" class="text-gray-500 focus:outline-none">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                </div>
                <h1 class="text-xl font-semibold text-gray-800">Dashboard</h1>
                <div class="flex items-center">
                    <div class="relative mr-4">
                        <i class="fas fa-bell text-gray-500 text-xl"></i>
                        <span class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full h-5 w-5 flex items-center justify-center">0</span>
                    </div>
                    <div class="flex items-center">
                        <img src="https://img.freepik.com/premium-vector/support-admin-icon-glyph-style-vector-eps_965649-13140.jpg" alt="User" class="rounded-full h-8 w-8">
                        <span class="ml-2 text-gray-700 text-sm"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    </div>
                </div>
            </header>

            <!-- Dashboard Content -->
            <main class="p-6">
                <!-- Dashboard Section -->
                <div id="dashboard-section" class="main-section active">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
                        <div class="bg-white rounded-lg shadow p-6">
                            <div class="flex justify-between items-center">
                                <div>
                                    <p class="text-gray-500">Materials In Stock</p>
                                    <h3 class="text-2xl font-bold" id="materials-count">0</h3>
                                </div>
                                <div class="bg-blue-100 p-3 rounded-full">
                                    <i class="fas fa-boxes text-blue-500 text-xl"></i>
                                </div>
                            </div>
                        </div>
                        <div class="bg-white rounded-lg shadow p-6">
                            <div class="flex justify-between items-center">
                                <div>
                                    <p class="text-gray-500">Workers Today</p>
                                    <h3 class="text-2xl font-bold" id="workers-today">0/0</h3>
                                </div>
                                <div class="bg-green-100 p-3 rounded-full">
                                    <i class="fas fa-users text-green-500 text-xl"></i>
                                </div>
                            </div>
                        </div>
                        <div class="bg-white rounded-lg shadow p-6">
                            <div class="flex justify-between items-center">
                                <div>
                                    <p class="text-gray-500">Weekly Expenditure</p>
                                    <h3 class="text-2xl font-bold" id="weekly-expenditure">KSh 0</h3>
                                </div>
                                <div class="bg-yellow-100 p-3 rounded-full">
                                    <i class="fas fa-money-bill-wave text-yellow-500 text-xl"></i>
                                </div>
                            </div>
                        </div>
                        <div class="bg-white rounded-lg shadow p-6">
                            <div class="flex justify-between items-center">
                                <div>
                                    <p class="text-gray-500">Project Progress</p>
                                    <h3 class="text-2xl font-bold" id="project-progress">0%</h3>
                                </div>
                                <div class="bg-purple-100 p-3 rounded-full">
                                    <i class="fas fa-chart-line text-purple-500 text-xl"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Materials Section -->
                <div id="materials-section" class="main-section">
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex justify-between items-center mb-4">
                            <h2 class="text-lg font-semibold">Materials Inventory</h2>
                            <button id="addMaterialBtn" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">
                                <i class="fas fa-plus mr-2"></i>Add Material
                            </button>
                        </div>
                        <div class="table-responsive">
                            <table class="min-w-full divide-y divide-gray-200" id="materials-table">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Material</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Delivered</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Used</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Remaining</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Depletion Date</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <!-- Populated via AJAX -->
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-4">
                            <h3 class="text-lg font-semibold">Daily Material Usage</h3>
                            <div class="table-responsive">
                                <table class="min-w-full divide-y divide-gray-200" id="material-usage-table">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Material</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Quantity Used</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-gray-200">
                                        <!-- Populated via AJAX -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Workers Section -->
                <div id="workers-section" class="main-section">
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex justify-between items-center mb-4">
                            <h2 class="text-lg font-semibold">Today's Workers</h2>
                            <button id="addWorkerBtn" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">
                                <i class="fas fa-plus mr-2"></i>Add Worker
                            </button>
                        </div>
                        <div class="mb-4">
                            <div class="flex justify-between mb-2">
                                <span>Fundi (Skilled)</span>
                                <span id="fundi-count">0/0</span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2.5">
                                <div class="bg-green-600 h-2.5 rounded-full" id="fundi-progress" style="width: 0%"></div>
                            </div>
                        </div>
                        <div class="mb-4">
                            <div class="flex justify-between mb-2">
                                <span>Casual Workers</span>
                                <span id="casual-count">0/0</span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2.5">
                                <div class="bg-blue-600 h-2.5 rounded-full" id="casual-progress" style="width: 0%"></div>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="min-w-full divide-y divide-gray-200" id="workers-table">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Mon</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tue</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Wed</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Thu</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Fri</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sat</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sun</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <!-- Populated via AJAX -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

              <!-- Payments Section -->
<div id="payments-section" class="main-section">
    <div class="bg-white rounded-lg shadow p-6">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-lg font-semibold">Payment Records</h2>
            <button id="addPaymentBtn" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">
                <i class="fas fa-plus mr-2"></i>Add Manual Payment
            </button>
        </div>
        <div class="table-responsive">
            <table class="min-w-full divide-y divide-gray-200" id="payments-table">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Recipient</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Mon</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tue</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Wed</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Thu</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Fri</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sat</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sun</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total (KSh)</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <!-- Populated via AJAX -->
                </tbody>
                <tfoot>
                    <tr class="bg-gray-100">
                        <td class="px-6 py-3 text-left font-semibold" colspan="2">Daily Totals</td>
                        <td class="px-6 py-3 text-left" id="daily-total-mon">0</td>
                        <td class="px-6 py-3 text-left" id="daily-total-tue">0</td>
                        <td class="px-6 py-3 text-left" id="daily-total-wed">0</td>
                        <td class="px-6 py-3 text-left" id="daily-total-thu">0</td>
                        <td class="px-6 py-3 text-left" id="daily-total-fri">0</td>
                        <td class="px-6 py-3 text-left" id="daily-total-sat">0</td>
                        <td class="px-6 py-3 text-left" id="daily-total-sun">0</td>
                        <td class="px-6 py-3 text-left font-semibold" id="grand-total">0</td>
                        <td class="px-6 py-3"></td>
                        <td class="px-6 py-3"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

                <!-- Progress Section -->
                <div id="progress-section" class="main-section">
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex justify-between items-center mb-4">
                            <h2 class="text-lg font-semibold">Project Progress</h2>
                            <button id="addProgressBtn" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">
                                <i class="fas fa-plus mr-2"></i>Update Progress
                            </button>
                        </div>
                        <div class="mb-6">
                            <div class="flex justify-between mb-2">
                                <span>Overall Completion</span>
                                <span id="overall-progress">0%</span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2.5">
                                <div class="bg-blue-600 h-2.5 rounded-full" id="progress-bar" style="width: 0%"></div>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <div>
                                <h3 class="font-medium mb-2">Milestones</h3>
                                <div class="space-y-4" id="milestones">
                                    <!-- Populated via AJAX -->
                                </div>
                            </div>
                            <div>
                                <h3 class="font-medium mb-2">Expenditure</h3>
                                <div class="chart-container">
                                    <canvas id="expenditureChart"></canvas>
                                </div>
                            </div>
                            <div>
                                <h3 class="font-medium mb-2">Progress Over Time</h3>
                                <div class="chart-container">
                                    <canvas id="progressChart"></canvas>
                                </div>
                            </div>
                            <div>
                                <h3 class="font-medium mb-2">Milestone Distribution</h3>
                                <div class="chart-container">
                                    <canvas id="milestoneChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Weather Section -->
                <div id="weather-section" class="main-section">
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex justify-between items-center mb-4">
                            <h2 class="text-lg font-semibold">Weather Forecast</h2>
                            <button style="display:none !important;" id="addWeatherBtn" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">
                                <i style="display:none;" class="fas fa-plus mr-2"></i>Update Weather
                            </button>
                        </div>
                        <div class="flex items-center mb-4" id="today-weather">
                            <!-- Populated via AJAX -->
                        </div>
                        <div class="mb-4" style="display: none !important;">
                            <p class="text-gray-600 mb-2">Effect on Work:</p>
                            <p class="text-sm" id="weather-effect"></p>
                        </div>
                        <h3 class="text-lg font-semibold mb-4">7-Day Forecast</h3>
                        <div class="grid grid-cols-3 gap-4" id="forecast">
                            <!-- Populated via AJAX -->
                        </div>
                    </div>
                </div>

                <!-- Settings Section -->
<div id="settings-section" class="main-section">
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold mb-4">Settings</h2>
        <div class="space-y-4">
            <div>
                <h3 class="font-medium mb-2">General Settings</h3>
                <div class="mb-4">
                    <label for="siteName" class="block text-sm font-medium text-gray-700 mb-1">Site Name</label>
                    <input type="text" id="siteName" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" value="JengaPro">
                </div>
                <div class="mb-4">
                    <label for="siteLocation" class="block text-sm font-medium text-gray-700 mb-1">Location</label>
                    <input type="text" id="siteLocation" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" value="Nairobi, Kenya">
                </div>
            </div>
            <div>
                <h3 class="font-medium mb-2">Payment Rates</h3>
                <div class="mb-4">
                    <label for="fundiDailyRate" class="block text-sm font-medium text-gray-700 mb-1">Fundi Daily Rate (KSh)</label>
                    <input type="number" step="0.01" id="fundiDailyRate" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" value="1500.00">
                    <p class="error-message hidden" id="fundiDailyRateError"></p>
                </div>
                <div class="mb-4">
                    <label for="casualDailyRate" class="block text-sm font-medium text-gray-700 mb-1">Casual Daily Rate (KSh)</label>
                    <input type="number" step="0.01" id="casualDailyRate" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" value="1000.00">
                    <p class="error-message hidden" id="casualDailyRateError"></p>
                </div>
            </div>
            <div>
                <h3 class="font-medium mb-2">Change Password</h3>
                <form id="changePasswordForm">
                    <div class="mb-4">
                        <label for="currentPassword" class="block text-sm font-medium text-gray-700 mb-1">Current Password</label>
                        <input type="password" id="currentPassword" name="current_password" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <p class="error-message hidden" id="currentPasswordError"></p>
                    </div>
                    <div class="mb-4">
                        <label for="newPassword" class="block text-sm font-medium text-gray-700 mb-1">New Password</label>
                        <input type="password" id="newPassword" name="new_password" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <p class="error-message hidden" id="newPasswordError"></p>
                    </div>
                    <div class="mb-4">
                        <label for="confirmPassword" class="block text-sm font-medium text-gray-700 mb-1">Confirm New Password</label>
                        <input type="password" id="confirmPassword" name="confirm_password" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <p class="error-message hidden" id="confirmPasswordError"></p>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="px-4 py-2 bg-blue-500 text-white rounded-md hover:bg-blue-600">Change Password</button>
                    </div>
                </form>
            </div>
            <div>
                <h3 class="font-medium mb-2">Notification Preferences</h3>
                <div class="mb-4">
                    <label class="flex items-center">
                        <input type="checkbox" class="mr-2" id="emailNotifications">
                        <span class="text-sm text-gray-700">Email Notifications</span>
                    </label>
                </div>
                <div class="mb-4">
                    <label class="flex items-center">
                        <input type="checkbox" class="mr-2" id="smsNotifications">
                        <span class="text-sm text-gray-700">SMS Notifications</span>
                    </label>
                </div>
            </div>
            <div class="flex justify-end">
                <button id="saveSettings" class="px-4 py-2 bg-blue-500 text-white rounded-md hover:bg-blue-600">Save Settings</button>
            </div>
        </div>
    </div>
</div>

                <!-- Site Team Section -->
                <div id="team-section" class="main-section">
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex justify-between items-center mb-4">
                            <h2 class="text-lg font-semibold">Site Team</h2>
                            <button id="addCrewBtn" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">
                                <i class="fas fa-plus mr-2"></i>Add Crew Member
                            </button>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <h3 class="font-medium mb-3">Site Manager</h3>
                                <div class="flex items-center p-4 bg-gray-50 rounded-lg" id="site-manager">
                                    <!-- Populated via AJAX -->
                                </div>
                            </div>
                            <div>
                                <h3 class="font-medium mb-3">Site Crew</h3>
                                <div class="grid grid-cols-2 gap-4" id="site-crew">
                                    <!-- Populated via AJAX -->
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Manage Users Section -->
                <div id="users-section" class="main-section">
                    <div class="bg-white rounded-lg shadow p-6">
                        <h2 class="text-lg font-semibold mb-4">Manage Users</h2>
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-lg font-semibold">Add New User</h3>
                            <button id="addUserBtn" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">
                                <i class="fas fa-plus mr-2"></i>Add User
                            </button>
                        </div>
                        <div class="table-responsive">
                            <table class="min-w-full divide-y divide-gray-200" id="users-table">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Username</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <!-- Populated via AJAX -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Add Material Modal -->
    <div id="materialModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden">
        <div class="bg-white rounded-lg p-6 w-full max-w-md">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold" id="materialModalTitle">Add Material</h3>
                <button id="closeMaterialModal" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="materialForm">
                <input type="hidden" id="materialId" name="material_id">
                <div class="mb-4">
                    <label for="materialName" class="block text-sm font-medium text-gray-700 mb-1">Material Name</label>
                    <input type="text" id="materialName" name="material_name" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <p class="error-message hidden" id="materialNameError"></p>
                </div>
                <div class="grid grid-cols-2 gap-4 mb-4">
                    <div>
                        <label for="quantityDelivered" class="block text-sm font-medium text-gray-700 mb-1">Quantity Delivered</label>
                        <input type="number" id="quantityDelivered" name="quantity_delivered" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" min="0">
                        <p class="error-message hidden" id="quantityDeliveredError"></p>
                    </div>
                    <div>
                        <label for="quantityUsed" class="block text-sm font-medium text-gray-700 mb-1">Quantity Used Today</label>
                        <input type="number" id="quantityUsed" name="quantity_used" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" min="0">
                        <p class="error-message hidden" id="quantityUsedError"></p>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4 mb-4">
                    <div>
                        <label for="unit" class="block text-sm font-medium text-gray-700 mb-1">Unit</label>
                        <select id="unit" name="unit" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="bags">Bags</option>
                            <option value="pieces">Pieces</option>
                            <option value="kg">Kilograms</option>
                            <option value="tons">Tons</option>
                            <option value="liters">Liters</option>
                            <option value="cu.m">Cubic Meters</option>
                        </select>
                    </div>
                    <div>
                        <label for="depletionDate" class="block text-sm font-medium text-gray-700 mb-1">Depletion Date (Optional)</label>
                        <input type="date" id="depletionDate" name="depletion_date" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
                <div class="mb-4">
                    <label for="deliveryDate" class="block text-sm font-medium text-gray-700 mb-1">Delivery Date</label>
                    <input type="date" id="deliveryDate" name="delivery_date" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <p class="error-message hidden" id="deliveryDateError"></p>
                </div>
                <div class="flex justify-end">
                    <button type="button" id="cancelMaterial" class="mr-2 px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-100">Cancel</button>
                    <button type="submit" id="saveMaterialBtn" class="px-4 py-2 bg-blue-500 text-white rounded-md hover:bg-blue-600">Save Material</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add Worker Modal -->
    <div id="workerModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden">
        <div class="bg-white rounded-lg p-6 w-full max-w-md">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold" id="workerModalTitle">Add Worker</h3>
                <button id="closeWorkerModal" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="workerForm">
                <input type="hidden" id="workerId" name="worker_id">
                <div class="mb-4">
                    <label for="workerName" class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
                    <input type="text" id="workerName" name="worker_name" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <p class="error-message hidden" id="workerNameError"></p>
                </div>
                <div class="mb-4">
                    <label for="workerType" class="block text-sm font-medium text-gray-700 mb-1">Worker Type</label>
                    <select id="workerType" name="worker_type" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="fundi">Fundi (Skilled)</option>
                        <option value="casual">Casual Worker</option>
                    </select>
                </div>
                <div class="flex justify-end">
                    <button type="button" id="cancelWorker" class="mr-2 px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-100">Cancel</button>
                    <button type="submit" id="saveWorkerBtn" class="px-4 py-2 bg-blue-500 text-white rounded-md hover:bg-blue-600">Save Worker</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add Payment Modal -->
    <div id="paymentModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden">
        <div class="bg-white rounded-lg p-6 w-full max-w-md">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold" id="paymentModalTitle">Add Payment</h3>
                <button id="closePaymentModal" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="paymentForm">
                <input type="hidden" id="paymentId" name="payment_id">
                <div class="mb-4">
                    <label for="paymentDate" class="block text-sm font-medium text-gray-700 mb-1">Date</label>
                    <input type="date" id="paymentDate" name="payment_date" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <p class="error-message hidden" id="paymentDateError"></p>
                </div>
                <div class="mb-4">
                    <label for="paymentDescription" class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                    <input type="text" id="paymentDescription" name="payment_description" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <p class="error-message hidden" id="paymentDescriptionError"></p>
                </div>
                <div class="mb-4">
                    <label for="workerTypePayment" class="block text-sm font-medium text-gray-700 mb-1">Worker Type</label>
                    <select id="workerTypePayment" name="worker_type" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Non-Worker</option>
                        <option value="fundi">Fundi (Skilled)</option>
                        <option value="casual">Casual Worker</option>
                    </select>
                </div>
                <div class="mb-4">
                    <label for="paymentAmount" class="block text-sm font-medium text-gray-700 mb-1">Amount (KSh)</label>
                    <input type="number" step="0.01" id="paymentAmount" name="payment_amount" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" min="0">
                    <p class="error-message hidden" id="paymentAmountError"></p>
                </div>
                <div class="mb-4">
                    <label for="paymentRecipient" class="block text-sm font-medium text-gray-700 mb-1">Recipient</label>
                    <input type="text" id="paymentRecipient" name="payment_recipient" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <p class="error-message hidden" id="paymentRecipientError"></p>
                </div>
                <div class="mb-4">
                    <label for="paymentStatus" class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select id="paymentStatus" name="payment_status" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="paid">Paid</option>
                        <option value="pending">Pending</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
                <div class="flex justify-end">
                    <button type="button" id="cancelPayment" class="mr-2 px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-100">Cancel</button>
                    <button type="submit" id="savePaymentBtn" class="px-4 py-2 bg-blue-500 text-white rounded-md hover:bg-blue-600">Save Payment</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add Progress Modal -->
    <div id="progressModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden">
        <div class="bg-white rounded-lg p-6 w-full max-w-md">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold" id="progressModalTitle">Update Progress</h3>
                <button id="closeProgressModal" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="progressForm">
                <input type="hidden" id="progressId" name="progress_id">
                <div class="mb-4">
                    <label for="progressDate" class="block text-sm font-medium text-gray-700 mb-1">Date</label>
                    <input type="date" id="progressDate" name="progress_date" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <p class="error-message hidden" id="progressDateError"></p>
                </div>
                <div class="mb-4">
                    <label for="progressMilestone" class="block text-sm font-medium text-gray-700 mb-1">Milestone</label>
                    <select id="progressMilestone" name="progress_milestone" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="foundation">Foundation</option>
                        <option value="structure">Structure</option>
                        <option value="roofing">Roofing</option>
                        <option value="finishing">Finishing</option>
                    </select>
                </div>
                <div class="mb-4">
                    <label for="progressPercentage" class="block text-sm font-medium text-gray-700 mb-1">Completion Percentage</label>
                    <input type="range" id="progressPercentage" name="progress_percentage" min="0" max="100" step="1" class="w-full h-2 bg-gray-200 rounded-lg appearance-none cursor-pointer">
                    <div class="flex justify-between text-xs text-gray-500">
                        <span>0%</span>
                        <span>25%</span>
                        <span>50%</span>
                        <span>75%</span>
                        <span>100%</span>
                    </div>
                    <div class="text-center mt-1">
                        <span id="percentageValue" class="font-medium">50%</span>
                    </div>
                </div>
                <div class="mb-4">
                    <label for="progressNotes" class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                    <textarea id="progressNotes" name="progress_notes" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                </div>
                <div class="flex justify-end">
                    <button type="button" id="cancelProgress" class="mr-2 px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-100">Cancel</button>
                    <button type="submit" id="saveProgressBtn" class="px-4 py-2 bg-blue-500 text-white rounded-md hover:bg-blue-600">Update Progress</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add Weather Modal -->
    <div id="weatherModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden">
        <div class="bg-white rounded-lg p-6 w-full max-w-md">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold" id="weatherModalTitle">Update Weather</h3>
                <button id="closeWeatherModal" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="weatherForm">
                <input type="hidden" id="weatherId" name="weather_id">
                <div class="mb-4">
                    <label for="weatherDate" class="block text-sm font-medium text-gray-700 mb-1">Date</label>
                    <input type="date" id="weatherDate" name="weather_date" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <p class="error-message hidden" id="weatherDateError"></p>
                </div>
                <div class="mb-4">
                    <label for="weatherCondition" class="block text-sm font-medium text-gray-700 mb-1">Weather Condition</label>
                    <select id="weatherCondition" name="weather_condition" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="sunny">Sunny</option>
                        <option value="partly_cloudy">Partly Cloudy</option>
                        <option value="cloudy">Cloudy</option>
                        <option value="rainy">Rainy</option>
                        <option value="stormy">Stormy</option>
                        <option value="windy">Windy</option>
                    </select>
                </div>
                <div class="mb-4">
                    <label for="weatherTemperature" class="block text-sm font-medium text-gray-700 mb-1">Temperature (°C)</label>
                    <input type="number" step="0.1" id="weatherTemperature" name="weather_temperature" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <p class="error-message hidden" id="weatherTemperatureError"></p>
                </div>
                <div class="mb-4">
                    <label for="weatherEffect" class="block text-sm font-medium text-gray-700 mb-1">Effect on Work</label>
                    <textarea id="weatherEffect" name="weather_effect" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                </div>
                <div class="flex justify-end">
                    <button type="button" id="cancelWeather" class="mr-2 px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-100">Cancel</button>
                    <button type="submit" id="saveWeatherBtn" class="px-4 py-2 bg-blue-500 text-white rounded-md hover:bg-blue-600">Update Weather</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add Crew Modal -->
    <div id="crewModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden">
        <div class="bg-white rounded-lg p-6 w-full max-w-md">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold" id="crewModalTitle">Add Crew Member</h3>
                <button id="closeCrewModal" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="crewForm" enctype="multipart/form-data">
                <input type="hidden" id="crewId" name="crew_id">
                <div class="mb-4">
                    <label for="crewName" class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
                    <input type="text" id="crewName" name="name" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <p class="error-message hidden" id="crewNameError"></p>
                </div>
                <div class="mb-4">
                    <label for="crewRole" class="block text-sm font-medium text-gray-700 mb-1">Role</label>
                    <select id="crewRole" name="role" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="manager">Site Manager</option>
                        <option value="engineer">Engineer</option>
                        <option value="foreman">Foreman</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="mb-4">
                    <label for="crewEmail" class="block text-sm font-medium text-gray-700 mb-1">Email (Optional)</label>
                    <input type="email" id="crewEmail" name="email" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div class="mb-4">
                    <label for="crewPhone" class="block text-sm font-medium text-gray-700 mb-1">Phone (Optional)</label>
                    <input type="text" id="crewPhone" name="phone" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div class="mb-4">
                    <label for="crewImage" class="block text-sm font-medium text-gray-700 mb-1">Profile Image (Optional)</label>
                    <input type="file" id="crewImage" name="image" accept="image/*" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div class="flex justify-end">
                    <button type="button" id="cancelCrew" class="mr-2 px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-100">Cancel</button>
                    <button type="submit" id="saveCrewBtn" class="px-4 py-2 bg-blue-500 text-white rounded-md hover:bg-blue-600">Save Crew Member</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add User Modal -->
    <div id="userModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden">
        <div class="bg-white rounded-lg p-6 w-full max-w-md">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold" id="userModalTitle">Add User</h3>
                <button id="closeUserModal" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="userForm">
                <input type="hidden" id="userId" name="user_id">
                <div class="mb-4">
                    <label for="username" class="block text-sm font-medium text-gray-700 mb-1">Username</label>
                    <input type="text" id="username" name="username" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <p class="error-message hidden" id="usernameError"></p>
                </div>
                <div class="mb-4">
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                    <input type="password" id="password" name="password" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <p class="error-message hidden" id="passwordError"></p>
                </div>
                <div class="flex justify-end">
                    <button type="button" id="cancelUser" class="mr-2 px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-100">Cancel</button>
                    <button type="submit" id="saveUserBtn" class="px-4 py-2 bg-blue-500 text-white rounded-md hover:bg-blue-600">Add User</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
   <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
$(document).ready(function() {
    // --- Sidebar Navigation ---
    // Toggle sidebar for mobile
    $('#sidebarToggle').click(function() {
        $('.sidebar').toggleClass('sidebar-collapsed sidebar-expanded');
        $('.content').toggleClass('content-expanded');
    });

    // Handle sidebar navigation
    $('.nav-item').click(function() {
        const section = $(this).data('section');
        $('.main-section').removeClass('active');
        $(`#${section}-section`).addClass('active');
        const titleMap = {
            'dashboard': 'Dashboard',
            'materials': 'Materials Inventory',
            'workers': 'Workers',
            'payments': 'Payment Records',
            'progress': 'Project Progress',
            'weather': 'Weather Forecast',
            'settings': 'Settings',
            'team': 'Site Team',
            'users': 'Manage Users'
        };
        $('header h1').text(` ${titleMap[section] || 'Dashboard'}`);
        if ($(window).width() <= 768) {
            $('.sidebar').removeClass('sidebar-expanded').addClass('sidebar-collapsed');
            $('.content').addClass('content-expanded');
        }
    });

    // --- Utility Functions ---
    // Clear error messages
    function clearErrors(formId) {
        $(`#${formId} .error-message`).addClass('hidden').text('');
        $(`#${formId} input, #${formId} select, #${formId} textarea`).removeClass('error');
    }

    // Validate form fields
    function validateForm(formId, fields) {
        let isValid = true;
        clearErrors(formId);
        fields.forEach(field => {
            const value = $(`#${field.id}`).val()?.trim() || '';
            if (field.required && !value) {
                $(`#${field.id}`).addClass('error');
                $(`#${field.id}Error`).text(`${field.label} is required`).removeClass('hidden');
                isValid = false;
            } else if (field.validate && !field.validate(value)) {
                $(`#${field.id}`).addClass('error');
                $(`#${field.id}Error`).text(field.errorMsg).removeClass('hidden');
                isValid = false;
            }
        });
        return isValid;
    }

    // --- Data Loading Functions ---
    // Load dashboard data
    function loadDashboard() {
        $.ajax({
            url: 'api.php',
            method: 'POST',
            data: { action: 'get_dashboard' },
            dataType: 'json',
            success: function(data) {
                if (data?.success) {
                    $('#materials-count').text(data.materials_count || 0);
                    $('#workers-today').text(data.workers_today || '0/0, 0/0');
                    $('#weekly-expenditure').text('KSh ' + (data.weekly_expenditure || 0).toLocaleString());
                    $('#project-progress').text((data.project_progress || 0) + '%');
                    updateWorkerCounts();
                } else {
                    alert('Error loading dashboard: ' + (data?.message || 'Unknown error'));
                }
            },
            error: function(xhr) {
                alert(`Error loading dashboard: ${xhr.status} ${xhr.statusText}`);
            }
        });
    }

    // Load materials
    function loadMaterials() {
        $.ajax({
            url: 'api.php',
            method: 'POST',
            data: { action: 'get_materials' },
            dataType: 'json',
            success: function(response) {
                if (response?.success && response.data) {
                    let html = '';
                    response.data.forEach(function(material) {
                        html += `
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap">${material.material_name || '-'}</td>
                                <td class="px-6 py-4 whitespace-nowrap">${material.quantity_delivered || 0} (${material.delivery_date || '-'})</td>
                                <td class="px-6 py-4 whitespace-nowrap">${material.quantity_used || 0}</td>
                                <td class="px-6 py-4 whitespace-nowrap">${(material.quantity_delivered - material.quantity_used) || 0}</td>
                                <td class="px-6 py-4 whitespace-nowrap">${material.depletion_date || '-'}</td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <button class="text-blue-500 hover:text-blue-700 mr-2 edit-material" data-id="${material.id}"><i class="fas fa-edit"></i></button>
                                    <button class="text-red-500 hover:text-red-700 delete-material" data-id="${material.id}"><i class="fas fa-trash"></i></button>
                                </td>
                            </tr>`;
                    });
                    $('#materials-table tbody').html(html || '<tr><td colspan="6" class="text-center">No materials found</td></tr>');
                } else {
                    alert('Error loading materials: ' + (response?.message || 'Unknown error'));
                }
            },
            error: function(xhr) {
                alert(`Error loading materials: ${xhr.status} ${xhr.statusText}`);
            }
        });
    }

    // Load material usage
    function loadMaterialUsage() {
        $.ajax({
            url: 'api.php',
            method: 'POST',
            data: { action: 'get_material_usage' },
            dataType: 'json',
            success: function(response) {
                if (response?.success && response.data) {
                    let html = '';
                    response.data.forEach(function(usage) {
                        html += `
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap">${usage.material_name || '-'}</td>
                                <td class="px-6 py-4 whitespace-nowrap">${usage.usage_date || '-'}</td>
                                <td class="px-6 py-4 whitespace-nowrap">${usage.quantity_used || 0}</td>
                            </tr>`;
                    });
                    $('#material-usage-table tbody').html(html || '<tr><td colspan="3" class="text-center">No usage data found</td></tr>');
                } else {
                    alert('Error loading material usage: ' + (response?.message || 'Unknown error'));
                }
            },
            error: function(xhr) {
                alert(`Error loading material usage: ${xhr.status} ${xhr.statusText}`);
            }
        });
    }

    // Load workers
    function loadWorkers() {
        $.ajax({
            url: 'api.php',
            method: 'POST',
            data: { action: 'get_workers' },
            dataType: 'json',
            success: function(response) {
                if (response?.success && response.data) {
                    let html = '';
                    response.data.forEach(function(worker) {
                        html += `
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap">${worker.worker_name || '-'}</td>
                                <td class="px-6 py-4 whitespace-nowrap">${worker.worker_type || '-'}</td>
                                <td class="px-6 py-4 whitespace-nowrap"><input type="checkbox" class="attendance" data-worker="${worker.id}" data-day="mon" ${worker.mon ? 'checked' : ''}></td>
                                <td class="px-6 py-4 whitespace-nowrap"><input type="checkbox" class="attendance" data-worker="${worker.id}" data-day="tue" ${worker.tue ? 'checked' : ''}></td>
                                <td class="px-6 py-4 whitespace-nowrap"><input type="checkbox" class="attendance" data-worker="${worker.id}" data-day="wed" ${worker.wed ? 'checked' : ''}></td>
                                <td class="px-6 py-4 whitespace-nowrap"><input type="checkbox" class="attendance" data-worker="${worker.id}" data-day="thu" ${worker.thu ? 'checked' : ''}></td>
                                <td class="px-6 py-4 whitespace-nowrap"><input type="checkbox" class="attendance" data-worker="${worker.id}" data-day="fri" ${worker.fri ? 'checked' : ''}></td>
                                <td class="px-6 py-4 whitespace-nowrap"><input type="checkbox" class="attendance" data-worker="${worker.id}" data-day="sat" ${worker.sat ? 'checked' : ''}></td>
                                <td class="px-6 py-4 whitespace-nowrap"><input type="checkbox" class="attendance" data-worker="${worker.id}" data-day="sun" ${worker.sun ? 'checked' : ''}></td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <button class="text-blue-500 hover:text-blue-700 mr-2 edit-worker" data-id="${worker.id}"><i class="fas fa-edit"></i></button>
                                    <button class="text-red-500 hover:text-red-700 delete-worker" data-id="${worker.id}"><i class="fas fa-trash"></i></button>
                                </td>
                            </tr>`;
                    });
                    $('#workers-table tbody').html(html || '<tr><td colspan="10" class="text-center">No workers found</td></tr>');
                    updateWorkerCounts();
                } else {
                    alert('Error loading workers: ' + (response?.message || 'Unknown error'));
                }
            },
            error: function(xhr) {
                alert(`Error loading workers: ${xhr.status} ${xhr.statusText}`);
            }
        });
    }

    // Update worker counts
    function updateWorkerCounts() {
        const data = $('#workers-today').text().split(', ');
        const fundi = data[0] ? data[0].split('/') : ['0', '0'];
        const casual = data[1] ? data[1].split('/') : ['0', '0'];
        $('#fundi-count').text(`${fundi[0]}/${fundi[1]}`);
        $('#casual-count').text(`${casual[0]}/${casual[1]}`);
        $('#fundi-progress').css('width', `${fundi[1] ? (parseInt(fundi[0]) / parseInt(fundi[1]) * 100) : 0}%`);
        $('#casual-progress').css('width', `${casual[1] ? (parseInt(casual[0]) / parseInt(casual[1]) * 100) : 0}%`);
        loadPayments(); // Refresh payments when worker counts change
    }

    // Load payments
    function loadPayments() {
        $.ajax({
            url: 'api.php',
            method: 'POST',
            data: { action: 'get_payments' },
            dataType: 'json',
            success: function(response) {
                if (response?.success && response.data) {
                    let html = '';
                    let grandTotal = 0;
                    response.data.forEach(function(payment) {
                        const recipient = payment.worker_name || payment.payment_recipient || '-';
                        const type = payment.worker_type || payment.payment_description || '-';
                        const dailyPayments = payment.daily_payments || {
                            'Monday': 0, 'Tuesday': 0, 'Wednesday': 0, 'Thursday': 0, 'Friday': 0, 'Saturday': 0, 'Sunday': 0
                        };
                        const status = payment.payment_status || 'pending';
                        html += `
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap">${recipient}</td>
                                <td class="px-6 py-4 whitespace-nowrap">${type.replace('_', ' ').replace(/\b\w/g, c => c.toUpperCase())}</td>
                                <td class="px-6 py-4 whitespace-nowrap">KSh ${parseFloat(dailyPayments.Monday || 0).toLocaleString()}</td>
                                <td class="px-6 py-4 whitespace-nowrap">KSh ${parseFloat(dailyPayments.Tuesday || 0).toLocaleString()}</td>
                                <td class="px-6 py-4 whitespace-nowrap">KSh ${parseFloat(dailyPayments.Wednesday || 0).toLocaleString()}</td>
                                <td class="px-6 py-4 whitespace-nowrap">KSh ${parseFloat(dailyPayments.Thursday || 0).toLocaleString()}</td>
                                <td class="px-6 py-4 whitespace-nowrap">KSh ${parseFloat(dailyPayments.Friday || 0).toLocaleString()}</td>
                                <td class="px-6 py-4 whitespace-nowrap">KSh ${parseFloat(dailyPayments.Saturday || 0).toLocaleString()}</td>
                                <td class="px-6 py-4 whitespace-nowrap">KSh ${parseFloat(dailyPayments.Sunday || 0).toLocaleString()}</td>
                                <td class="px-6 py-4 whitespace-nowrap">KSh ${parseFloat(payment.total_amount || 0).toLocaleString()}</td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 py-1 bg-${status === 'paid' ? 'green' : 'yellow'}-100 text-${status === 'paid' ? 'green' : 'yellow'}-800 rounded-full text-xs">${status.charAt(0).toUpperCase() + status.slice(1)}</span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <button class="text-blue-500 hover:text-blue-700 mr-2 edit-payment" data-id="${payment.id}"><i class="fas fa-edit"></i></button>
                                    <button class="text-red-500 hover:text-red-700 delete-payment" data-id="${payment.id}"><i class="fas fa-trash"></i></button>
                                </td>
                            </tr>`;
                        grandTotal += parseFloat(payment.total_amount || 0);
                    });
                    $('#payments-table tbody').html(html || '<tr><td colspan="12" class="text-center">No payments found</td></tr>');
                    if (response.daily_totals) {
                        $('#daily-total-mon').text('KSh ' + parseFloat(response.daily_totals.Monday || 0).toLocaleString());
                        $('#daily-total-tue').text('KSh ' + parseFloat(response.daily_totals.Tuesday || 0).toLocaleString());
                        $('#daily-total-wed').text('KSh ' + parseFloat(response.daily_totals.Wednesday || 0).toLocaleString());
                        $('#daily-total-thu').text('KSh ' + parseFloat(response.daily_totals.Thursday || 0).toLocaleString());
                        $('#daily-total-fri').text('KSh ' + parseFloat(response.daily_totals.Friday || 0).toLocaleString());
                        $('#daily-total-sat').text('KSh ' + parseFloat(response.daily_totals.Saturday || 0).toLocaleString());
                        $('#daily-total-sun').text('KSh ' + parseFloat(response.daily_totals.Sunday || 0).toLocaleString());
                        $('#grand-total').text('KSh ' + grandTotal.toLocaleString());
                    }
                } else {
                    alert('Error loading payments: ' + (response?.message || 'Unknown error'));
                }
            },
            error: function(xhr) {
                alert(`Error loading payments: ${xhr.status} ${xhr.statusText}`);
            }
        });
    }

    // Clear paid payments every Sunday at 11 PM EAT
    function checkAndClearPayments() {
        const now = new Date();
        const eatOffset = 3 * 60 * 60 * 1000; // EAT is UTC+3
        const utc = now.getTime() + (now.getTimezoneOffset() * 60 * 1000);
        const eatTime = new Date(utc + eatOffset);
        const isSunday11PM = eatTime.getDay() === 0 && eatTime.getHours() === 23 && eatTime.getMinutes() >= 0 && eatTime.getMinutes() < 1;
        
        if (isSunday11PM) {
            $.ajax({
                url: 'api.php',
                method: 'POST',
                data: { action: 'clear_paid_payments' },
                dataType: 'json',
                success: function(response) {
                    if (response?.success) {
                        loadPayments();
                        loadDashboard();
                        updateCharts();
                    } else {
                        console.error('Error clearing paid payments: ' + (response?.message || 'Unknown error'));
                    }
                },
                error: function(xhr) {
                    console.error(`Error clearing paid payments: ${xhr.status} ${xhr.statusText}`);
                }
            });
        }
    }

    // Load progress
    function loadProgress() {
        $.ajax({
            url: 'api.php',
            method: 'POST',
            data: { action: 'get_progress' },
            dataType: 'json',
            success: function(response) {
                if (response?.success && response.data) {
                    let html = '';
                    let overall = 0;
                    let count = 0;
                    response.data.forEach(function(milestone) {
                        html += `
                            <div>
                                <div class="flex justify-between mb-1">
                                    <span>${milestone.milestone || 'Unknown'}</span>
                                    <span>${milestone.percentage || 0}%</span>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2">
                                    <div class="bg-${milestone.percentage === 100 ? 'green' : milestone.percentage > 0 ? 'blue' : 'gray'}-600 h-2 rounded-full" style="width: ${milestone.percentage || 0}%"></div>
                                </div>
                            </div>`;
                        overall += parseInt(milestone.percentage || 0);
                        count++;
                    });
                    $('#milestones').html(html || '<p>No milestones found</p>');
                    const avgProgress = count > 0 ? Math.round(overall / count) : 0;
                    $('#overall-progress').text(avgProgress + '%');
                    $('#progress-bar').css('width', avgProgress + '%');
                    updateCharts();
                } else {
                    alert('Error loading progress: ' + (response?.message || 'Unknown error'));
                }
            },
            error: function(xhr) {
                alert(`Error loading progress: ${xhr.status} ${xhr.statusText}`);
            }
        });
    }

    // Load weather
function loadWeather() {
    const apiKey = "1e3e8f230b6064d27976e41163a82b77"; // Your OpenWeatherMap API key

    // Caching utility functions
    function getCachedData(key) {
        const cache = JSON.parse(localStorage.getItem(key) || "{}");
        if (cache.expire && cache.expire > Date.now()) {
            return cache.data;
        }
        return null;
    }

    function setCacheData(key, data, ttl = 30 * 60 * 1000) { // Cache for 30 minutes
        localStorage.setItem(key, JSON.stringify({
            data: data,
            expire: Date.now() + ttl
        }));
    }

    // Retry logic for fetch
    async function fetchWithRetry(url, options = {}, retries = 3, delay = 1000) {
        try {
            let response = await fetch(url, options);
            if (!response.ok) throw new Error('Network response was not ok');
            return await response.json();
        } catch (error) {
            if (retries > 0) {
                await new Promise(resolve => setTimeout(resolve, delay));
                return fetchWithRetry(url, options, retries - 1, delay * 2);
            } else {
                throw error;
            }
        }
    }

    // Map OpenWeatherMap conditions to your app's conditionIcons
    function mapWeatherCondition(condition) {
        condition = condition.toLowerCase();
        if (condition.includes('clear')) return 'sunny';
        if (condition.includes('cloud')) return 'cloudy';
        if (condition.includes('rain') || condition.includes('drizzle')) return 'rainy';
        if (condition.includes('thunderstorm')) return 'stormy';
        if (condition.includes('wind')) return 'windy';
        if (condition.includes('snow')) return 'snowy';
        return 'unknown';
    }

    // Determine weather effect based on condition
    function determineWeatherEffect(condition) {
        condition = condition.toLowerCase();
        if (condition.includes('rain') || condition.includes('thunderstorm')) {
            return 'Possible delays due to rain';
        } else if (condition.includes('snow')) {
            return 'Possible delays due to snow';
        } else if (condition.includes('wind')) {
            return 'Caution advised due to strong winds';
        } else {
            return 'No significant impact';
        }
    }

    // Determine Font Awesome icon
    const conditionIcons = {
        'sunny': 'sun',
        'partly_cloudy': 'cloud-sun',
        'cloudy': 'cloud',
        'rainy': 'cloud-rain',
        'stormy': 'bolt',
        'windy': 'wind',
        'snowy': 'snowflake',
        'unknown': 'question'
    };

    navigator.geolocation.getCurrentPosition(async function(position) {
        try {
            const lat = position.coords.latitude;
            const lon = position.coords.longitude;

            // Fetch reverse geocoding for location name
            let cachedMapData = getCachedData('mapData');
            let mapData;
            if (cachedMapData) {
                mapData = cachedMapData;
            } else {
                mapData = await fetchWithRetry(`https://api.openweathermap.org/geo/1.0/reverse?lat=${lat}&lon=${lon}&limit=1&appid=${apiKey}`);
                setCacheData('mapData', mapData);
            }
            const loc = mapData[0]?.name || 'Unknown Location';

            // Fetch current weather
            let cachedWeatherData = getCachedData('weatherData');
            let weatherData;
            if (cachedWeatherData) {
                weatherData = cachedWeatherData;
            } else {
                weatherData = await fetchWithRetry(`https://api.openweathermap.org/data/2.5/weather?lat=${lat}&lon=${lon}&units=metric&appid=${apiKey}`);
                setCacheData('weatherData', weatherData);
            }

            // Map current weather data
            const today = {
                weather_date: new Date().toISOString().split('T')[0],
                weather_temperature: Math.floor(weatherData.main.temp),
                weather_condition: mapWeatherCondition(weatherData.weather[0].main),
                weather_effect: determineWeatherEffect(weatherData.weather[0].main)
            };

            // Display current weather with location
            $('#today-weather').html(`
                <i class="fas fa-${conditionIcons[today.weather_condition] || 'question'} text-yellow-500 text-4xl mr-4"></i>
                <div>
                    <p class="text-gray-500">Today in ${loc} (${today.weather_date})</p>
                    <h3 class="text-2xl font-bold">${(today.weather_condition || 'unknown').replace('_', ' ').replace(/\b\w/g, c => c.toUpperCase())}, ${today.weather_temperature}°C</h3>
                </div>
            `);
            $('#weather-effect').text(today.weather_effect);

            // Fetch 5-day forecast
            let cachedForecastData = getCachedData('forecastData');
            let forecastData;
            if (cachedForecastData) {
                forecastData = cachedForecastData;
            } else {
                forecastData = await fetchWithRetry(`https://api.openweathermap.org/data/2.5/forecast?lat=${lat}&lon=${lon}&units=metric&appid=${apiKey}`);
                setCacheData('forecastData', forecastData);
            }

            // Process forecast data
            const dailyForecasts = {};
            forecastData.list.forEach(item => {
                const date = item.dt_txt.split(' ')[0];
                const time = item.dt_txt.split(' ')[1].slice(0, 5);
                // Use data closest to midday (12:00) for daily forecast
                if (time === '12:00' && !dailyForecasts[date]) {
                    dailyForecasts[date] = {
                        weather_date: date,
                        weather_temperature: Math.floor(item.main.temp),
                        weather_condition: mapWeatherCondition(item.weather[0].main),
                        weather_effect: determineWeatherEffect(item.weather[0].main)
                    };
                }
            });

            // Convert to array for display, limit to 5 days
            const forecast = Object.values(dailyForecasts).slice(0, 5);
            let forecastHtml = '';
            forecast.forEach(function(day) {
                forecastHtml += `
                    <div class="weather-card p-3 bg-gray-50 rounded-lg text-center hover:bg-gray-100 transition">
                        <p class="text-sm font-medium text-gray-700">${new Date(day.weather_date).toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' })}</p>
                        <i class="fas fa-${conditionIcons[day.weather_condition] || 'question'} text-${day.weather_condition === 'rainy' || day.weather_condition === 'stormy' ? 'blue' : 'gray'}-400 text-xl mb-2"></i>
                        <p class="text-sm">${day.weather_temperature}°C</p>
                        <p class="text-xs text-gray-500">${(day.weather_condition || 'unknown').replace('_', ' ').replace(/\b\w/g, c => c.toUpperCase())}</p>
                        <p class="text-xs text-gray-500">${day.weather_effect}</p>
                    </div>`;
            });
            $('#forecast').html(forecastHtml || '<p>No forecast data available</p>');

        } catch (error) {
            console.error('Error fetching weather:', error);
            $('#today-weather').html('<p class="text-red-500">Unable to load weather data</p>');
            $('#forecast').html('<p class="text-red-500">Unable to load forecast data</p>');
        }
    }, () => {
        alert('Please turn on your location and refresh the page');
        $('#today-weather').html('<p class="text-red-500">Location access denied</p>');
        $('#forecast').html('<p class="text-red-500">Location access denied</p>');
    });
}
    // Load site crew
function loadSiteCrew() {
    $.ajax({
        url: 'api.php',
        method: 'POST',
        data: { action: 'get_crew' },
        dataType: 'json',
        success: function(response) {
            if (response?.success && response.data) {
                let managerHtml = '';
                let crewHtml = '';
                response.data.forEach(function(member) {
                    // Prepend /uploads/ (lowercase 'u') to the filename
                    const image = member.image ? `uploads/${member.image}` : 'https://via.placeholder.com/60';
                    console.log(`Image path for ${member.name}: ${image}`);
                    if (member.role === 'manager') {
                        managerHtml = `
                            <div class="flex items-center p-4 bg-gray-50 rounded-lg">
                                <img src="${image}" alt="${member.name || 'Manager'}" class="rounded-full h-12 w-12 mr-4" onerror="console.error('Failed to load image: ${image}')">
                                <div>
                                    <h4 class="font-medium">${member.name || '-'}</h4>
                                    <p class="text-sm text-gray-500">${member.email || '-'}</p>
                                    <p class="text-sm text-gray-500">${member.phone || '-'}</p>
                                </div>
                                <button class="text-blue-500 hover:text-blue-700 ml-auto edit-crew" data-id="${member.id}"><i class="fas fa-edit"></i></button>
                            </div>`;
                    } else {
                        crewHtml += `
                            <div class="flex items-center p-3 bg-gray-50 rounded-lg">
                                <img src="${image}" alt="${member.name || 'Crew'}" class="rounded-full h-8 w-8 mr-3" onerror="console.error('Failed to load image: ${image}')">
                                <div>
                                    <h4 class="text-sm font-medium">${member.name || '-'}</h4>
                                    <p class="text-xs text-gray-500">${(member.role || 'unknown').replace(/\b\w/g, c => c.toUpperCase())}</p>
                                </div>
                                <button class="text-blue-500 hover:text-blue-700 ml-auto edit-crew" data-id="${member.id}"><i class="fas fa-edit"></i></button>
                                <button class="text-red-500 hover:text-red-700 ml-2 delete-crew" data-id="${member.id}"><i class="fas fa-trash"></i></button>
                            </div>`;
                    }
                });
                $('#site-manager').html(managerHtml || '<p>No manager assigned</p>');
                $('#site-crew').html(crewHtml || '<p>No crew members assigned</p>');
            } else {
                alert('Error loading crew: ' + (response?.message || 'Unknown error'));
            }
        },
        error: function(xhr) {
            alert(`Error loading crew: ${xhr.status} ${xhr.statusText}`);
        }
    });
}
    // Load users
    function loadUsers() {
        $.ajax({
            url: 'api.php',
            method: 'POST',
            data: { action: 'get_users' },
            dataType: 'json',
            success: function(response) {
                if (response?.success && response.data) {
                    let html = '';
                    response.data.forEach(function(user) {
                        html += `
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap">${user.username || '-'}</td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <button class="text-blue-500 hover:text-blue-700 mr-2 edit-user" data-id="${user.id}"><i class="fas fa-edit"></i></button>
                                    <button class="text-red-500 hover:text-red-700 delete-user" data-id="${user.id}"><i class="fas fa-trash"></i></button>
                                </td>
                            </tr>`;
                    });
                    $('#users-table tbody').html(html || '<tr><td colspan="2" class="text-center">No users found</td></tr>');
                } else {
                    alert('Error loading users: ' + (response?.message || 'Unknown error'));
                }
            },
            error: function(xhr) {
                alert(`Error loading users: ${xhr.status} ${xhr.statusText}`);
            }
        });
    }

    // Load settings
    function loadSettings() {
        $.ajax({
            url: 'api.php',
            method: 'POST',
            data: { action: 'get_settings' },
            dataType: 'json',
            success: function(response) {
                if (response?.success && response.data) {
                    $('#siteName').val(response.data.site_name || '');
                    $('#siteLocation').val(response.data.site_location || '');
                    $('#fundiDailyRate').val(parseFloat(response.data.fundi_daily_rate || 1500.00).toFixed(2));
                    $('#casualDailyRate').val(parseFloat(response.data.casual_daily_rate || 1000.00).toFixed(2));
                    $('#emailNotifications').prop('checked', response.data.email_notifications == 1);
                    $('#smsNotifications').prop('checked', response.data.sms_notifications == 1);
                } else {
                    alert('Error loading settings: ' + (response?.message || 'Unknown error'));
                }
            },
            error: function(xhr) {
                alert(`Error loading settings: ${xhr.status} ${xhr.statusText}`);
            }
        });
    }

    // --- Chart Functions ---
    let expenditureChart, progressChart, milestoneChart;
    function updateCharts() {
        $.ajax({
            url: 'api.php',
            method: 'POST',
            data: { action: 'get_charts' },
            dataType: 'json',
            success: function(response) {
                if (response?.success && response.expenditure && response.progress && response.milestones) {
                    // Expenditure Chart
                    if (expenditureChart instanceof Chart) expenditureChart.destroy();
                    expenditureChart = new Chart(document.getElementById('expenditureChart')?.getContext('2d'), {
                        type: 'bar',
                        data: {
                            labels: response.expenditure.labels || [],
                            datasets: [{
                                label: 'Weekly Expenditure (KSh)',
                                data: response.expenditure.data || [],
                                backgroundColor: [
                                    'rgba(54, 162, 235, 0.7)',
                                    'rgba(255, 99, 132, 0.7)',
                                    'rgba(255, 206, 86, 0.7)',
                                    'rgba(75, 192, 192, 0.7)',
                                    'rgba(153, 102, 255, 0.7)'
                                ],
                                borderColor: [
                                    'rgba(54, 162, 235, 1)',
                                    'rgba(255, 99, 132, 1)',
                                    'rgba(255, 206, 86, 1)',
                                    'rgba(75, 192, 192, 1)',
                                    'rgba(153, 102, 255, 1)'
                                ],
                                borderWidth: 1
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    title: { display: true, text: 'Amount (KSh)' }
                                },
                                x: {
                                    title: { display: true, text: 'Category' }
                                }
                            },
                            plugins: {
                                legend: { display: true, position: 'top' }
                            }
                        }
                    });

                    // Progress Chart
                    if (progressChart instanceof Chart) progressChart.destroy();
                    progressChart = new Chart(document.getElementById('progressChart')?.getContext('2d'), {
                        type: 'line',
                        data: {
                            labels: response.progress.labels || [],
                            datasets: [{
                                label: 'Project Progress (%)',
                                data: response.progress.data || [],
                                fill: false,
                                borderColor: 'rgba(75, 192, 192, 1)',
                                tension: 0.1
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    max: 100,
                                    title: { display: true, text: 'Progress (%)' }
                                },
                                x: {
                                    title: { display: true, text: 'Date' }
                                }
                            },
                            plugins: {
                                legend: { display: true, position: 'top' }
                            }
                        }
                    });

                    // Milestone Chart
                    if (milestoneChart instanceof Chart) milestoneChart.destroy();
                    milestoneChart = new Chart(document.getElementById('milestoneChart')?.getContext('2d'), {
                        type: 'pie',
                        data: {
                            labels: response.milestones.labels || [],
                            datasets: [{
                                label: 'Milestone Distribution',
                                data: response.milestones.data || [],
                                backgroundColor: [
                                    'rgba(54, 162, 235, 0.7)',
                                    'rgba(255, 99, 132, 0.7)',
                                    'rgba(255, 206, 86, 0.7)',
                                    'rgba(75, 192, 192, 0.7)'
                                ],
                                borderColor: [
                                    'rgba(54, 162, 235, 1)',
                                    'rgba(255, 99, 132, 1)',
                                    'rgba(255, 206, 86, 1)',
                                    'rgba(75, 192, 192, 1)'
                                ],
                                borderWidth: 1
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { position: 'right' },
                                tooltip: {
                                    callbacks: {
                                        label: function(context) {
                                            let label = context.label || '';
                                            if (label) label += ': ';
                                            label += (context.parsed || 0) + '%';
                                            return label;
                                        }
                                    }
                                }
                            }
                        }
                    });
                } else {
                    alert('Error loading chart data: ' + (response?.message || 'Invalid response format'));
                }
            },
            error: function(xhr) {
                alert(`Error loading charts: ${xhr.status} ${xhr.statusText}`);
            }
        });
    }

    // --- Modal and Form Handlers ---
    // Material Modal
    $('#addMaterialBtn').click(function() {
        $('#materialModalTitle').text('Add Material');
        $('#materialForm')[0].reset();
        $('#materialId').val('');
        clearErrors('materialForm');
        $('#materialModal').removeClass('hidden');
    });

    $('#closeMaterialModal, #cancelMaterial').click(function() {
        $('#materialModal').addClass('hidden');
    });

    $('#materialForm').submit(function(e) {
        e.preventDefault();
        if (validateForm('materialForm', [
            { id: 'materialName', label: 'Material Name', required: true },
            { id: 'quantityDelivered', label: 'Quantity Delivered', required: true, validate: v => !isNaN(v) && v >= 0, errorMsg: 'Quantity must be non-negative' },
            { id: 'quantityUsed', label: 'Quantity Used', required: true, validate: v => !isNaN(v) && v >= 0, errorMsg: 'Quantity must be non-negative' },
            { id: 'deliveryDate', label: 'Delivery Date', required: true }
        ])) {
            $.ajax({
                url: 'api.php',
                method: 'POST',
                data: $('#materialForm').serialize() + '&action=' + ($('#materialId').val() ? 'update_material' : 'add_material'),
                dataType: 'json',
                success: function(response) {
                    if (response?.success) {
                        $('#materialModal').addClass('hidden');
                        loadMaterials();
                        loadMaterialUsage();
                        loadDashboard();
                    } else {
                        alert('Error saving material: ' + (response?.message || 'Unknown error'));
                    }
                },
                error: function(xhr) {
                    alert(`Error saving material: ${xhr.status} ${xhr.statusText}`);
                }
            });
        }
    });

    // Worker Modal
    $('#addWorkerBtn').click(function() {
        $('#workerModalTitle').text('Add Worker');
        $('#workerForm')[0].reset();
        $('#workerId').val('');
        clearErrors('workerForm');
        $('#workerModal').removeClass('hidden');
    });

    $('#closeWorkerModal, #cancelWorker').click(function() {
        $('#workerModal').addClass('hidden');
    });

    $('#workerForm').submit(function(e) {
        e.preventDefault();
        if (validateForm('workerForm', [
            { id: 'workerName', label: 'Worker Name', required: true }
        ])) {
            $.ajax({
                url: 'api.php',
                method: 'POST',
                data: $('#workerForm').serialize() + '&action=' + ($('#workerId').val() ? 'update_worker' : 'add_worker'),
                dataType: 'json',
                success: function(response) {
                    if (response?.success) {
                        $('#workerModal').addClass('hidden');
                        loadWorkers();
                        loadPayments();
                        loadDashboard();
                    } else {
                        alert('Error saving worker: ' + (response?.message || 'Unknown error'));
                    }
                },
                error: function(xhr) {
                    alert(`Error saving worker: ${xhr.status} ${xhr.statusText}`);
                }
            });
        }
    });

    // Payment Modal
    $('#addPaymentBtn').click(function() {
        $('#paymentModalTitle').text('Add Manual Payment');
        $('#paymentForm')[0].reset();
        $('#paymentId').val('');
        clearErrors('paymentForm');
        $('#paymentModal').removeClass('hidden');
    });

    $('#closePaymentModal, #cancelPayment').click(function() {
        $('#paymentModal').addClass('hidden');
    });

    $('#paymentForm').submit(function(e) {
        e.preventDefault();
        if (validateForm('paymentForm', [
            { id: 'paymentDate', label: 'Payment Date', required: true },
            { id: 'paymentDescription', label: 'Description', required: true },
            { id: 'paymentAmount', label: 'Amount', required: true, validate: v => !isNaN(v) && v > 0, errorMsg: 'Amount must be positive' },
            { id: 'paymentRecipient', label: 'Recipient', required: true }
        ])) {
            $.ajax({
                url: 'api.php',
                method: 'POST',
                data: $('#paymentForm').serialize() + '&action=' + ($('#paymentId').val() ? 'update_payment' : 'add_payment'),
                dataType: 'json',
                success: function(response) {
                    if (response?.success) {
                        $('#paymentModal').addClass('hidden');
                        loadPayments();
                        loadDashboard();
                        updateCharts();
                    } else {
                        alert('Error saving payment: ' + (response?.message || 'Unknown error'));
                    }
                },
                error: function(xhr) {
                    alert(`Error saving payment: ${xhr.status} ${xhr.statusText}`);
                }
            });
        }
    });

    // Progress Modal
    $('#addProgressBtn').click(function() {
        $('#progressModalTitle').text('Update Progress');
        $('#progressForm')[0].reset();
        $('#progressId').val('');
        $('#progressPercentage').val(50);
        $('#percentageValue').text('50%');
        clearErrors('progressForm');
        $('#progressModal').removeClass('hidden');
    });

    $('#progressPercentage').on('input', function() {
        $('#percentageValue').text($(this).val() + '%');
    });

    $('#closeProgressModal, #cancelProgress').click(function() {
        $('#progressModal').addClass('hidden');
    });

    $('#progressForm').submit(function(e) {
        e.preventDefault();
        if (validateForm('progressForm', [
            { id: 'progressDate', label: 'Progress Date', required: true },
            { id: 'progressPercentage', label: 'Progress Percentage', required: true, validate: v => !isNaN(v) && v >= 0 && v <= 100, errorMsg: 'Percentage must be between 0 and 100' }
        ])) {
            $.ajax({
                url: 'api.php',
                method: 'POST',
                data: $('#progressForm').serialize() + '&action=' + ($('#progressId').val() ? 'update_progress' : 'add_progress'),
                dataType: 'json',
                success: function(response) {
                    if (response?.success) {
                        $('#progressModal').addClass('hidden');
                        loadProgress();
                        loadDashboard();
                        updateCharts();
                    } else {
                        alert('Error saving progress: ' + (response?.message || 'Unknown error'));
                    }
                },
                error: function(xhr) {
                    alert(`Error saving progress: ${xhr.status} ${xhr.statusText}`);
                }
            });
        }
    });

    // Weather Modal
    $('#addWeatherBtn').click(function() {
        $('#weatherModalTitle').text('Update Weather');
        $('#weatherForm')[0].reset();
        $('#weatherId').val('');
        clearErrors('weatherForm');
        $('#weatherModal').removeClass('hidden');
    });

    $('#closeWeatherModal, #cancelWeather').click(function() {
        $('#weatherModal').addClass('hidden');
    });

    $('#weatherForm').submit(function(e) {
        e.preventDefault();
        if (validateForm('weatherForm', [
            { id: 'weatherDate', label: 'Weather Date', required: true },
            { id: 'weatherTemperature', label: 'Temperature', required: true, validate: v => !isNaN(v), errorMsg: 'Temperature must be a valid number' }
        ])) {
            $.ajax({
                url: 'api.php',
                method: 'POST',
                data: $('#weatherForm').serialize() + '&action=' + ($('#weatherId').val() ? 'update_weather' : 'add_weather'),
                dataType: 'json',
                success: function(response) {
                    if (response?.success) {
                        $('#weatherModal').addClass('hidden');
                        loadWeather();
                    } else {
                        alert('Error saving weather: ' + (response?.message || 'Unknown error'));
                    }
                },
                error: function(xhr) {
                    alert(`Error saving weather: ${xhr.status} ${xhr.statusText}`);
                }
            });
        }
    });

    // Crew Modal
    $('#addCrewBtn').click(function() {
        $('#crewModalTitle').text('Add Crew Member');
        $('#crewForm')[0].reset();
        $('#crewId').val('');
        clearErrors('crewForm');
        $('#crewModal').removeClass('hidden');
    });

    $('#closeCrewModal, #cancelCrew').click(function() {
        $('#crewModal').addClass('hidden');
    });

    $('#crewForm').submit(function(e) {
        e.preventDefault();
        if (validateForm('crewForm', [
            { id: 'crewName', label: 'Crew Name', required: true },
            { id: 'crewEmail', label: 'Email', required: false, validate: v => !v || /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v), errorMsg: 'Invalid email format' }
        ])) {
            let formData = new FormData($('#crewForm')[0]);
            formData.append('action', $('#crewId').val() ? 'update_crew' : 'add_crew');
            $.ajax({
                url: 'api.php',
                method: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                dataType: 'json',
                success: function(response) {
                    if (response?.success) {
                        $('#crewModal').addClass('hidden');
                        loadSiteCrew();
                    } else {
                        alert('Error saving crew member: ' + (response?.message || 'Unknown error'));
                    }
                },
                error: function(xhr) {
                    alert(`Error saving crew member: ${xhr.status} ${xhr.statusText}`);
                }
            });
        }
    });

    // User Modal
    $('#addUserBtn').click(function() {
        $('#userModalTitle').text('Add User');
        $('#userForm')[0].reset();
        $('#userId').val('');
        clearErrors('userForm');
        $('#userModal').removeClass('hidden');
    });

    $('#closeUserModal, #cancelUser').click(function() {
        $('#userModal').addClass('hidden');
    });

    $('#userForm').submit(function(e) {
        e.preventDefault();
        if (validateForm('userForm', [
            { id: 'username', label: 'Username', required: true },
            { id: 'password', label: 'Password', required: !$('#userId').val(), validate: v => !v || v.length >= 6, errorMsg: 'Password must be at least 6 characters' }
        ])) {
            $.ajax({
                url: 'api.php',
                method: 'POST',
                data: $('#userForm').serialize() + '&action=' + ($('#userId').val() ? 'update_user' : 'add_user'),
                dataType: 'json',
                success: function(response) {
                    if (response?.success) {
                        $('#userModal').addClass('hidden');
                        loadUsers();
                    } else {
                        alert('Error saving user: ' + (response?.message || 'Unknown error'));
                    }
                },
                error: function(xhr) {
                    alert(`Error saving user: ${xhr.status} ${xhr.statusText}`);
                }
            });
        }
    });

    // Change Password
    $('#changePasswordForm').submit(function(e) {
        e.preventDefault();
        if (validateForm('changePasswordForm', [
            { id: 'currentPassword', label: 'Current Password', required: true },
            { id: 'newPassword', label: 'New Password', required: true, validate: v => v.length >= 6, errorMsg: 'Password must be at least 6 characters' },
            { id: 'confirmPassword', label: 'Confirm Password', required: true, validate: v => v === $('#newPassword').val(), errorMsg: 'Passwords do not match' }
        ])) {
            $.ajax({
                url: 'api.php',
                method: 'POST',
                data: $('#changePasswordForm').serialize() + '&action=change_password',
                dataType: 'json',
                success: function(response) {
                    if (response?.success) {
                        alert('Password changed successfully');
                        $('#changePasswordForm')[0].reset();
                    } else {
                        alert('Error changing password: ' + (response?.message || 'Unknown error'));
                    }
                },
                error: function(xhr) {
                    alert(`Error changing password: ${xhr.status} ${xhr.statusText}`);
                }
            });
        }
    });

    // Save Settings
    $('#saveSettings').click(function() {
        if (validateForm('settings-section', [
            { id: 'siteName', label: 'Site Name', required: true },
            { id: 'siteLocation', label: 'Site Location', required: true },
            { id: 'fundiDailyRate', label: 'Fundi Daily Rate', required: true, validate: v => !isNaN(v) && v > 0, errorMsg: 'Fundi daily rate must be a positive number' },
            { id: 'casualDailyRate', label: 'Casual Daily Rate', required: true, validate: v => !isNaN(v) && v > 0, errorMsg: 'Casual daily rate must be a positive number' }
        ])) {
            $.ajax({
                url: 'api.php',
                method: 'POST',
                data: {
                    action: 'save_settings',
                    site_name: $('#siteName').val() || '',
                    site_location: $('#siteLocation').val() || '',
                    email_notifications: $('#emailNotifications').is(':checked') ? 1 : 0,
                    sms_notifications: $('#smsNotifications').is(':checked') ? 1 : 0,
                    fundi_daily_rate: parseFloat($('#fundiDailyRate').val()) || 1500.00,
                    casual_daily_rate: parseFloat($('#casualDailyRate').val()) || 1000.00
                },
                dataType: 'json',
                success: function(response) {
                    if (response?.success) {
                        alert('Settings saved successfully');
                        loadPayments();
                    } else {
                        alert('Error saving settings: ' + (response?.message || 'Unknown error'));
                    }
                },
                error: function(xhr) {
                    alert(`Error saving settings: ${xhr.status} ${xhr.statusText}`);
                }
            });
        }
    });

    // --- Edit Handlers ---
    $(document).on('click', '.edit-material', function() {
        const id = $(this).data('id');
        $.ajax({
            url: 'api.php',
            method: 'POST',
            data: { action: 'get_material', id: id },
            dataType: 'json',
            success: function(response) {
                if (response?.success && response.data) {
                    $('#materialModalTitle').text('Edit Material');
                    $('#materialId').val(response.data.id);
                    $('#materialName').val(response.data.material_name || '');
                    $('#quantityDelivered').val(response.data.quantity_delivered || 0);
                    $('#quantityUsed').val(response.data.quantity_used || 0);
                    $('#unit').val(response.data.unit || '');
                    $('#depletionDate').val(response.data.depletion_date || '');
                    $('#deliveryDate').val(response.data.delivery_date || '');
                    clearErrors('materialForm');
                    $('#materialModal').removeClass('hidden');
                } else {
                    alert('Error fetching material: ' + (response?.message || 'Unknown error'));
                }
            },
            error: function(xhr) {
                alert(`Error fetching material: ${xhr.status} ${xhr.statusText}`);
            }
        });
    });

    $(document).on('click', '.edit-worker', function() {
        const id = $(this).data('id');
        $.ajax({
            url: 'api.php',
            method: 'POST',
            data: { action: 'get_worker', id: id },
            dataType: 'json',
            success: function(response) {
                if (response?.success && response.data) {
                    $('#workerModalTitle').text('Edit Worker');
                    $('#workerId').val(response.data.id);
                    $('#workerName').val(response.data.worker_name || '');
                    $('#workerType').val(response.data.worker_type || '');
                    clearErrors('workerForm');
                    $('#workerModal').removeClass('hidden');
                } else {
                    alert('Error fetching worker: ' + (response?.message || 'Unknown error'));
                }
            },
            error: function(xhr) {
                alert(`Error fetching worker: ${xhr.status} ${xhr.statusText}`);
            }
        });
    });

    $(document).on('click', '.edit-payment', function() {
        const id = $(this).data('id');
        $.ajax({
            url: 'api.php',
            method: 'POST',
            data: { action: 'get_payment', id: id },
            dataType: 'json',
            success: function(response) {
                if (response?.success && response.data) {
                    $('#paymentModalTitle').text(response.data.worker_id ? 'Edit Worker Payment' : 'Edit Manual Payment');
                    $('#paymentId').val(response.data.id);
                    $('#paymentDate').val(response.data.payment_date || '');
                    $('#paymentDescription').val(response.data.payment_description || response.data.worker_type || '');
                    $('#workerTypePayment').val(response.data.worker_type || '');
                    $('#paymentAmount').val(response.data.total_amount || response.data.payment_amount || 0);
                    $('#paymentRecipient').val(response.data.payment_recipient || response.data.worker_name || '');
                    $('#paymentStatus').val(response.data.payment_status || 'pending');
                    clearErrors('paymentForm');
                    $('#paymentModal').removeClass('hidden');
                } else {
                    alert('Error fetching payment: ' + (response?.message || 'Unknown error'));
                }
            },
            error: function(xhr) {
                alert(`Error fetching payment: ${xhr.status} ${xhr.statusText}`);
            }
        });
    });

    $(document).on('click', '.edit-crew', function() {
        const id = $(this).data('id');
        $.ajax({
            url: 'api.php',
            method: 'POST',
            data: { action: 'get_crew_member', id: id },
            dataType: 'json',
            success: function(response) {
                if (response?.success && response.data) {
                    $('#crewModalTitle').text('Edit Crew Member');
                    $('#crewId').val(response.data.id);
                    $('#crewName').val(response.data.name || '');
                    $('#crewRole').val(response.data.role || '');
                    $('#crewEmail').val(response.data.email || '');
                    $('#crewPhone').val(response.data.phone || '');
                    clearErrors('crewForm');
                    $('#crewModal').removeClass('hidden');
                } else {
                    alert('Error fetching crew member: ' + (response?.message || 'Unknown error'));
                }
            },
            error: function(xhr) {
                alert(`Error fetching crew member: ${xhr.status} ${xhr.statusText}`);
            }
        });
    });

    $(document).on('click', '.edit-user', function() {
        const id = $(this).data('id');
        $.ajax({
            url: 'api.php',
            method: 'POST',
            data: { action: 'get_user', id: id },
            dataType: 'json',
            success: function(response) {
                if (response?.success && response.data) {
                    $('#userModalTitle').text('Edit User');
                    $('#userId').val(response.data.id);
                    $('#username').val(response.data.username || '');
                    $('#password').val('');
                    clearErrors('userForm');
                    $('#userModal').removeClass('hidden');
                } else {
                    alert('Error fetching user: ' + (response?.message || 'Unknown error'));
                }
            },
            error: function(xhr) {
                alert(`Error fetching user: ${xhr.status} ${xhr.statusText}`);
            }
        });
    });

    // --- Delete Handlers ---
    $(document).on('click', '.delete-material', function() {
        if (confirm('Are you sure you want to delete this material?')) {
            const id = $(this).data('id');
            $.ajax({
                url: 'api.php',
                method: 'POST',
                data: { action: 'delete_material', id: id },
                dataType: 'json',
                success: function(response) {
                    if (response?.success) {
                        loadMaterials();
                        loadMaterialUsage();
                        loadDashboard();
                    } else {
                        alert('Error deleting material: ' + (response?.message || 'Unknown error'));
                    }
                },
                error: function(xhr) {
                    alert(`Error deleting material: ${xhr.status} ${xhr.statusText}`);
                }
            });
        }
    });

    $(document).on('click', '.delete-worker', function() {
        if (confirm('Are you sure you want to delete this worker?')) {
            const id = $(this).data('id');
            $.ajax({
                url: 'api.php',
                method: 'POST',
                data: { action: 'delete_worker', id: id },
                dataType: 'json',
                success: function(response) {
                    if (response?.success) {
                        loadWorkers();
                        loadPayments();
                        loadDashboard();
                    } else {
                        alert('Error deleting worker: ' + (response?.message || 'Unknown error'));
                    }
                },
                error: function(xhr) {
                    alert(`Error deleting worker: ${xhr.status} ${xhr.statusText}`);
                }
            });
        }
    });

    $(document).on('click', '.delete-payment', function() {
        if (confirm('Are you sure you want to delete this payment?')) {
            const id = $(this).data('id');
            $.ajax({
                url: 'api.php',
                method: 'POST',
                data: { action: 'delete_payment', id: id },
                dataType: 'json',
                success: function(response) {
                    if (response?.success) {
                        loadPayments();
                        loadDashboard();
                        updateCharts();
                    } else {
                        alert('Error deleting payment: ' + (response?.message || 'Unknown error'));
                    }
                },
                error: function(xhr) {
                    alert(`Error deleting payment: ${xhr.status} ${xhr.statusText}`);
                }
            });
        }
    });

    $(document).on('click', '.delete-crew', function() {
        if (confirm('Are you sure you want to delete this crew member?')) {
            const id = $(this).data('id');
            $.ajax({
                url: 'api.php',
                method: 'POST',
                data: { action: 'delete_crew', id: id },
                dataType: 'json',
                success: function(response) {
                    if (response?.success) {
                        loadSiteCrew();
                    } else {
                        alert('Error deleting crew member: ' + (response?.message || 'Unknown error'));
                    }
                },
                error: function(xhr) {
                    alert(`Error deleting crew member: ${xhr.status} ${xhr.statusText}`);
                }
            });
        }
    });

    $(document).on('click', '.delete-user', function() {
        if (confirm('Are you sure you want to delete this user?')) {
            const id = $(this).data('id');
            $.ajax({
                url: 'api.php',
                method: 'POST',
                data: { action: 'delete_user', id: id },
                dataType: 'json',
                success: function(response) {
                    if (response?.success) {
                        loadUsers();
                    } else {
                        alert('Error deleting user: ' + (response?.message || 'Unknown error'));
                    }
                },
                error: function(xhr) {
                    alert(`Error deleting user: ${xhr.status} ${xhr.statusText}`);
                }
            });
        }
    });

    // --- Attendance Handler ---
    let attendanceTimeout;
    $(document).on('change', '.attendance', function() {
        clearTimeout(attendanceTimeout);
        attendanceTimeout = setTimeout(() => {
            const workerId = $(this).data('worker');
            const day = $(this).data('day');
            const checked = $(this).is(':checked') ? 1 : 0;
            $.ajax({
                url: 'api.php',
                method: 'POST',
                data: {
                    action: 'update_attendance',
                    worker_id: workerId,
                    day: day,
                    checked: checked
                },
                dataType: 'json',
                success: function(response) {
                    if (response?.success) {
                        loadWorkers();
                        loadPayments();
                        loadDashboard();
                    } else {
                        alert('Error updating attendance: ' + (response?.message || 'Unknown error'));
                    }
                },
                error: function(xhr) {
                    alert(`Error updating attendance: ${xhr.status} ${xhr.statusText}`);
                }
            });
        }, 300); // Debounce for 300ms
    });

    // --- Periodic Check for Payment Clearing ---
    setInterval(checkAndClearPayments, 60000); // Check every minute

    // --- Initialize on Page Load ---
    loadDashboard();
    loadMaterials();
    loadMaterialUsage();
    loadWorkers();
    loadPayments();
    loadProgress();
    loadWeather();
    loadSiteCrew();
    loadUsers();
    loadSettings();
    updateCharts();
    checkAndClearPayments(); // Initial check on page load
});
</script>
</body>
</html>