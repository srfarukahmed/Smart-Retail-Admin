<?php
// dashboard.php - Admin Dashboard
require_once 'config.php';
requireLogin(); // Ensure user is logged in

// Get admin information
$admin = getAdminInfo();

// Fetch dashboard statistics
try {
    // Total Products
    $sql1 = "SELECT COUNT(*) as total FROM products WHERE is_active = 1";
    $totalProducts = $pdo->query($sql1)->fetchColumn();
    
    // Total Stock Available
    $sql2 = "SELECT SUM(current_stock) as total FROM products WHERE is_active = 1";
    $totalStock = $pdo->query($sql2)->fetchColumn();
    
    // Total Sales (this month)
    $sql3 = "SELECT COUNT(*) as total FROM sales WHERE sale_status = 'completed' 
             AND MONTH(sale_date) = MONTH(CURRENT_DATE()) 
             AND YEAR(sale_date) = YEAR(CURRENT_DATE())";
    $totalSales = $pdo->query($sql3)->fetchColumn();
    
    // Total Revenue (this month)
    $sql4 = "SELECT COALESCE(SUM(total_amount), 0) as total FROM sales 
             WHERE sale_status = 'completed'
             AND MONTH(sale_date) = MONTH(CURRENT_DATE()) 
             AND YEAR(sale_date) = YEAR(CURRENT_DATE())";
    $totalRevenue = $pdo->query($sql4)->fetchColumn();
    
    // Total Cost (this month)
    $sql5 = "SELECT COALESCE(SUM(total_cost), 0) as total FROM sales 
             WHERE sale_status = 'completed'
             AND MONTH(sale_date) = MONTH(CURRENT_DATE()) 
             AND YEAR(sale_date) = YEAR(CURRENT_DATE())";
    $totalCost = $pdo->query($sql5)->fetchColumn();
    
    // Total Profit (this month)
    $totalProfit = $totalRevenue - $totalCost;
    
    // Recent sales for chart
    $sql6 = "SELECT DATE(sale_date) as sale_day, SUM(total_amount) as daily_revenue
             FROM sales 
             WHERE sale_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
             AND sale_status = 'completed'
             GROUP BY DATE(sale_date)
             ORDER BY sale_day";
    $salesData = $pdo->query($sql6)->fetchAll();
    
    // Category revenue
    $sql7 = "SELECT c.category_name, SUM(si.total_price) as revenue
             FROM sale_items si
             JOIN sales s ON si.sale_id = s.sale_id
             JOIN products p ON si.product_id = p.product_id
             JOIN categories c ON p.category_id = c.category_id
             WHERE s.sale_status = 'completed'
             AND s.sale_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
             GROUP BY c.category_id
             ORDER BY revenue DESC";
    $categoryData = $pdo->query($sql7)->fetchAll();
    
    // Recent activity
    $sql8 = "SELECT a.*, adm.username 
             FROM activity_logs a 
             JOIN admins adm ON a.admin_id = adm.admin_id 
             ORDER BY created_at DESC 
             LIMIT 5";
    $recentActivity = $pdo->query($sql8)->fetchAll();
    
    // Inventory alerts
    $sql9 = "SELECT COUNT(*) as count FROM inventory_alerts WHERE is_resolved = 0";
    $alertCount = $pdo->query($sql9)->fetchColumn();
    
} catch (PDOException $e) {
    error_log("Dashboard query error: " . $e->getMessage());
    $totalProducts = $totalStock = $totalSales = 0;
    $totalRevenue = $totalCost = $totalProfit = 0;
    $salesData = [];
    $categoryData = [];
    $recentActivity = [];
    $alertCount = 0;
}

// Format currency
function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SRIS | Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #3498db;
            --accent-color: #2ecc71;
            --warning-color: #f39c12;
            --danger-color: #e74c3c;
            --light-color: #ecf0f1;
            --dark-color: #2c3e50;
            --sidebar-width: 250px;
            --header-height: 70px;
            --shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        body {
            background-color: #f5f7fa;
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar Styles */
        .sidebar {
            width: var(--sidebar-width);
            background-color: var(--primary-color);
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            transition: all 0.3s;
            z-index: 1000;
        }
        
        .sidebar-header {
            padding: 25px 20px;
            display: flex;
            align-items: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .logo-icon {
            font-size: 28px;
            margin-right: 12px;
            color: var(--accent-color);
        }
        
        .logo-text {
            font-size: 22px;
            font-weight: 700;
        }
        
        .nav-menu {
            padding: 20px 0;
        }
        
        .nav-item {
            list-style: none;
        }
        
        .nav-link {
            display: flex;
            align-items: center;
            padding: 15px 25px;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: all 0.3s;
            border-left: 4px solid transparent;
        }
        
        .nav-link:hover, .nav-link.active {
            background-color: rgba(255, 255, 255, 0.1);
            color: white;
            border-left-color: var(--accent-color);
        }
        
        .nav-link i {
            margin-right: 12px;
            font-size: 18px;
            width: 24px;
            text-align: center;
        }
        
        .nav-text {
            font-size: 16px;
        }
        
        .sidebar-footer {
            padding: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            position: absolute;
            bottom: 0;
            width: 100%;
        }
        
        .admin-info {
            display: flex;
            align-items: center;
        }
        
        .admin-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: var(--secondary-color);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 12px;
            font-weight: 600;
        }
        
        .admin-details {
            flex: 1;
        }
        
        .admin-name {
            font-weight: 600;
            font-size: 15px;
        }
        
        .admin-role {
            font-size: 12px;
            color: rgba(255, 255, 255, 0.7);
        }
        
        .logout-btn {
            background: none;
            border: none;
            color: rgba(255, 255, 255, 0.7);
            cursor: pointer;
            font-size: 18px;
        }
        
        /* Main Content Styles */
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            padding: 20px;
            transition: all 0.3s;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #e0e6ed;
        }
        
        .page-title {
            font-size: 28px;
            color: var(--primary-color);
            font-weight: 700;
        }
        
        .header-actions {
            display: flex;
            align-items: center;
        }
        
        .search-box {
            position: relative;
            margin-right: 20px;
        }
        
        .search-box input {
            padding: 10px 15px 10px 40px;
            border: 1px solid #e0e6ed;
            border-radius: 6px;
            width: 250px;
            font-size: 14px;
        }
        
        .search-box i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #95a5a6;
        }
        
        .notification-btn {
            position: relative;
            background: none;
            border: none;
            font-size: 20px;
            color: var(--primary-color);
            margin-right: 20px;
            cursor: pointer;
        }
        
        .notification-count {
            position: absolute;
            top: -5px;
            right: -5px;
            background-color: var(--danger-color);
            color: white;
            font-size: 10px;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        /* Dashboard Widgets */
        .dashboard-widgets {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .widget {
            background-color: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: var(--shadow);
            transition: transform 0.3s;
            border-top: 4px solid var(--secondary-color);
        }
        
        .widget:hover {
            transform: translateY(-5px);
        }
        
        .widget.products-widget {
            border-top-color: #9b59b6;
        }
        
        .widget.stock-widget {
            border-top-color: #1abc9c;
        }
        
        .widget.sales-widget {
            border-top-color: #e67e22;
        }
        
        .widget.revenue-widget {
            border-top-color: #3498db;
        }
        
        .widget.cost-widget {
            border-top-color: #e74c3c;
        }
        
        .widget.profit-widget {
            border-top-color: #2ecc71;
        }
        
        .widget-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .widget-title {
            font-size: 16px;
            color: #7f8c8d;
            font-weight: 600;
        }
        
        .widget-icon {
            font-size: 28px;
            color: rgba(0, 0, 0, 0.2);
        }
        
        .widget-value {
            font-size: 32px;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 10px;
        }
        
        .widget-change {
            font-size: 14px;
            display: flex;
            align-items: center;
        }
        
        .positive {
            color: var(--accent-color);
        }
        
        .negative {
            color: var(--danger-color);
        }
        
        /* Charts Section */
        .charts-section {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .chart-container {
            background-color: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: var(--shadow);
        }
        
        .chart-title {
            font-size: 18px;
            color: var(--primary-color);
            margin-bottom: 20px;
            font-weight: 600;
        }
        
        .chart-wrapper {
            height: 300px;
            position: relative;
        }
        
        /* Recent Activity */
        .recent-activity {
            background-color: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
        }
        
        .activity-title {
            font-size: 18px;
            color: var(--primary-color);
            margin-bottom: 20px;
            font-weight: 600;
        }
        
        .activity-list {
            list-style: none;
        }
        
        .activity-item {
            display: flex;
            padding: 15px 0;
            border-bottom: 1px solid #f1f1f1;
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            color: white;
            font-size: 18px;
        }
        
        .activity-icon.sale {
            background-color: var(--secondary-color);
        }
        
        .activity-icon.product {
            background-color: #9b59b6;
        }
        
        .activity-icon.invoice {
            background-color: #1abc9c;
        }
        
        .activity-icon.stock {
            background-color: #e67e22;
        }
        
        .activity-details {
            flex: 1;
        }
        
        .activity-text {
            font-weight: 500;
            margin-bottom: 5px;
        }
        
        .activity-time {
            font-size: 12px;
            color: #95a5a6;
        }
        
        /* Mobile Menu Toggle */
        .menu-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 24px;
            color: var(--primary-color);
            cursor: pointer;
        }
        
        @media (max-width: 1200px) {
            .charts-section {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .menu-toggle {
                display: block;
            }
            
            .search-box input {
                width: 200px;
            }
        }
        
        @media (max-width: 768px) {
            .dashboard-widgets {
                grid-template-columns: 1fr;
            }
            
            .search-box {
                display: none;
            }
            
            .page-title {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="logo-icon">
                <i class="fas fa-store-alt"></i>
            </div>
            <div class="logo-text">SRIS</div>
        </div>
        
        <ul class="nav-menu">
            <li class="nav-item">
                <a href="dashboard.php" class="nav-link active">
                    <i class="fas fa-tachometer-alt"></i>
                    <span class="nav-text">Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="products.php" class="nav-link">
                    <i class="fas fa-boxes"></i>
                    <span class="nav-text">Products</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="categories.php" class="nav-link">
                    <i class="fas fa-tags"></i>
                    <span class="nav-text">Categories</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="sales.php" class="nav-link">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="nav-text">POS Sales</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="invoices.php" class="nav-link">
                    <i class="fas fa-file-invoice"></i>
                    <span class="nav-text">Invoices</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="analytics.php" class="nav-link">
                    <i class="fas fa-chart-bar"></i>
                    <span class="nav-text">Analytics</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="financial.php" class="nav-link">
                    <i class="fas fa-calculator"></i>
                    <span class="nav-text">Financials</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="inventory-intel.php" class="nav-link">
                    <i class="fas fa-robot"></i>
                    <span class="nav-text">Inventory Intel</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="insights.php" class="nav-link">
                    <i class="fas fa-lightbulb"></i>
                    <span class="nav-text">Business Insights</span>
                </a>
            </li>
        </ul>
        
        <div class="sidebar-footer">
            <div class="admin-info">
                <div class="admin-avatar">
                    <?php 
                    // Display initials
                    $initials = '';
                    if ($admin && isset($admin['full_name'])) {
                        $names = explode(' ', $admin['full_name']);
                        foreach ($names as $name) {
                            $initials .= strtoupper(substr($name, 0, 1));
                        }
                    }
                    echo substr($initials, 0, 2);
                    ?>
                </div>
                <div class="admin-details">
                    <div class="admin-name"><?php echo htmlspecialchars($admin['full_name'] ?? 'Admin'); ?></div>
                    <div class="admin-role">Shop Owner</div>
                </div>
                <a href="logout.php" class="logout-btn" onclick="return confirm('Are you sure you want to logout?')">
                    <i class="fas fa-sign-out-alt"></i>
                </a>
            </div>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Header -->
        <div class="header">
            <div class="header-left">
                <button class="menu-toggle" id="menuToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <h1 class="page-title">Dashboard Overview</h1>
            </div>
            
            <div class="header-actions">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" placeholder="Search products, invoices...">
                </div>
                
                <button class="notification-btn" id="notificationBtn">
                    <i class="fas fa-bell"></i>
                    <?php if ($alertCount > 0): ?>
                        <span class="notification-count"><?php echo $alertCount; ?></span>
                    <?php endif; ?>
                </button>
                
                <div class="current-date">
                    <span id="currentDate"><?php echo date('l, F j, Y'); ?></span>
                </div>
            </div>
        </div>
        
        <!-- Dashboard Widgets -->
        <div class="dashboard-widgets">
            <div class="widget products-widget">
                <div class="widget-header">
                    <h3 class="widget-title">Total Products</h3>
                    <div class="widget-icon">
                        <i class="fas fa-box"></i>
                    </div>
                </div>
                <div class="widget-value" id="totalProducts"><?php echo $totalProducts; ?></div>
                <div class="widget-change positive">
                    <i class="fas fa-arrow-up"></i> 12 new this month
                </div>
            </div>
            
            <div class="widget stock-widget">
                <div class="widget-header">
                    <h3 class="widget-title">Total Stock Available</h3>
                    <div class="widget-icon">
                        <i class="fas fa-warehouse"></i>
                    </div>
                </div>
                <div class="widget-value" id="totalStock"><?php echo $totalStock; ?></div>
                <div class="widget-change positive">
                    <i class="fas fa-arrow-up"></i> 5% from last month
                </div>
            </div>
            
            <div class="widget sales-widget">
                <div class="widget-header">
                    <h3 class="widget-title">Total Sales Count</h3>
                    <div class="widget-icon">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                </div>
                <div class="widget-value" id="totalSales"><?php echo $totalSales; ?></div>
                <div class="widget-change positive">
                    <i class="fas fa-arrow-up"></i> 18% from last month
                </div>
            </div>
            
            <div class="widget revenue-widget">
                <div class="widget-header">
                    <h3 class="widget-title">Total Revenue</h3>
                    <div class="widget-icon">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                </div>
                <div class="widget-value" id="totalRevenue"><?php echo formatCurrency($totalRevenue); ?></div>
                <div class="widget-change positive">
                    <i class="fas fa-arrow-up"></i> 22% from last month
                </div>
            </div>
            
            <div class="widget cost-widget">
                <div class="widget-header">
                    <h3 class="widget-title">Total Cost</h3>
                    <div class="widget-icon">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                </div>
                <div class="widget-value" id="totalCost"><?php echo formatCurrency($totalCost); ?></div>
                <div class="widget-change negative">
                    <i class="fas fa-arrow-up"></i> 8% from last month
                </div>
            </div>
            
            <div class="widget profit-widget">
                <div class="widget-header">
                    <h3 class="widget-title">Total Profit</h3>
                    <div class="widget-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                </div>
                <div class="widget-value" id="totalProfit"><?php echo formatCurrency($totalProfit); ?></div>
                <div class="widget-change positive">
                    <i class="fas fa-arrow-up"></i> 42% from last month
                </div>
            </div>
        </div>
        
        <!-- Charts Section -->
        <div class="charts-section">
            <div class="chart-container">
                <h3 class="chart-title">Sales Over Time (Last 30 Days)</h3>
                <div class="chart-wrapper">
                    <canvas id="salesChart"></canvas>
                </div>
            </div>
            
            <div class="chart-container">
                <h3 class="chart-title">Category-wise Revenue Distribution</h3>
                <div class="chart-wrapper">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Recent Activity -->
        <div class="recent-activity">
            <h3 class="activity-title">Recent Activity</h3>
            <ul class="activity-list">
                <?php if (empty($recentActivity)): ?>
                    <li class="activity-item">
                        <div class="activity-details">
                            <div class="activity-text">No recent activity found.</div>
                        </div>
                    </li>
                <?php else: ?>
                    <?php foreach ($recentActivity as $activity): 
                        // Determine icon based on action type
                        $iconClass = '';
                        $icon = '';
                        $action = strtolower($activity['action_type']);
                        
                        if (strpos($action, 'sale') !== false || strpos($action, 'sell') !== false) {
                            $iconClass = 'sale';
                            $icon = 'fa-shopping-cart';
                        } elseif (strpos($action, 'product') !== false) {
                            $iconClass = 'product';
                            $icon = 'fa-box';
                        } elseif (strpos($action, 'invoice') !== false) {
                            $iconClass = 'invoice';
                            $icon = 'fa-file-invoice';
                        } elseif (strpos($action, 'stock') !== false || strpos($action, 'inventory') !== false) {
                            $iconClass = 'stock';
                            $icon = 'fa-warehouse';
                        } else {
                            $iconClass = 'sale'; // default
                            $icon = 'fa-info-circle';
                        }
                    ?>
                    <li class="activity-item">
                        <div class="activity-icon <?php echo $iconClass; ?>">
                            <i class="fas <?php echo $icon; ?>"></i>
                        </div>
                        <div class="activity-details">
                            <div class="activity-text">
                                <strong><?php echo htmlspecialchars($activity['username']); ?></strong>: 
                                <?php echo htmlspecialchars($activity['action_description']); ?>
                            </div>
                            <div class="activity-time">
                                <?php 
                                $time = strtotime($activity['created_at']);
                                echo date('M j, Y g:i A', $time);
                                ?>
                            </div>
                        </div>
                    </li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ul>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Toggle sidebar on mobile
            const menuToggle = document.getElementById('menuToggle');
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            
            menuToggle.addEventListener('click', function() {
                sidebar.classList.toggle('active');
            });
            
            // Close sidebar when clicking outside on mobile
            mainContent.addEventListener('click', function() {
                if (window.innerWidth <= 992 && sidebar.classList.contains('active')) {
                    sidebar.classList.remove('active');
                }
            });
            
            // Notification button click
            const notificationBtn = document.getElementById('notificationBtn');
            notificationBtn.addEventListener('click', function() {
                alert('You have <?php echo $alertCount; ?> inventory alerts.\nClick on "Inventory Intel" in the sidebar to view them.');
            });
            
            // Initialize Sales Chart (Line Chart)
            const salesCtx = document.getElementById('salesChart').getContext('2d');
            
            // Prepare sales data
            const salesLabels = [];
            const salesData = [];
            
            <?php 
            if (!empty($salesData)) {
                foreach ($salesData as $sale) {
                    echo "salesLabels.push('" . date('M j', strtotime($sale['sale_day'])) . "');";
                    echo "salesData.push(" . $sale['daily_revenue'] . ");";
                }
            } else {
                // Default demo data if no sales
                echo "salesLabels.push('Day 1', 'Day 5', 'Day 10', 'Day 15', 'Day 20', 'Day 25', 'Day 30');";
                echo "salesData.push(450, 620, 580, 710, 820, 690, 950);";
            }
            ?>
            
            const salesChart = new Chart(salesCtx, {
                type: 'line',
                data: {
                    labels: salesLabels,
                    datasets: [{
                        label: 'Daily Revenue ($)',
                        data: salesData,
                        borderColor: '#3498db',
                        backgroundColor: 'rgba(52, 152, 219, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.3
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: 'rgba(0, 0, 0, 0.05)'
                            },
                            ticks: {
                                callback: function(value) {
                                    return '$' + value;
                                }
                            }
                        },
                        x: {
                            grid: {
                                color: 'rgba(0, 0, 0, 0.05)'
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top'
                        }
                    }
                }
            });
            
            // Initialize Revenue Chart (Doughnut Chart)
            const revenueCtx = document.getElementById('revenueChart').getContext('2d');
            
            // Prepare category data
            const categoryLabels = [];
            const categoryData = [];
            const categoryColors = [
                '#3498db', '#2ecc71', '#9b59b6', '#e67e22', '#e74c3c', '#f1c40f',
                '#1abc9c', '#34495e', '#d35400', '#27ae60'
            ];
            
            <?php 
            if (!empty($categoryData)) {
                $colorIndex = 0;
                foreach ($categoryData as $category) {
                    echo "categoryLabels.push('" . addslashes($category['category_name']) . "');";
                    echo "categoryData.push(" . $category['revenue'] . ");";
                    $colorIndex++;
                }
            } else {
                // Default demo data
                echo "categoryLabels.push('Electronics', 'Clothing', 'Home & Kitchen', 'Books', 'Sports', 'Others');";
                echo "categoryData.push(35, 25, 15, 10, 8, 7);";
            }
            ?>
            
            const revenueChart = new Chart(revenueCtx, {
                type: 'doughnut',
                data: {
                    labels: categoryLabels,
                    datasets: [{
                        data: categoryData,
                        backgroundColor: categoryColors,
                        borderWidth: 2,
                        borderColor: '#fff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: {
                                padding: 20
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    let label = context.label || '';
                                    if (label) {
                                        label += ': ';
                                    }
                                    label += '$' + context.parsed;
                                    return label;
                                }
                            }
                        }
                    }
                }
            });
            
            // Animate widget values on load
            function animateValue(element, start, end, duration) {
                let startTimestamp = null;
                const step = (timestamp) => {
                    if (!startTimestamp) startTimestamp = timestamp;
                    const progress = Math.min((timestamp - startTimestamp) / duration, 1);
                    const value = Math.floor(progress * (end - start) + start);
                    
                    if (element.id === 'totalRevenue' || element.id === 'totalCost' || element.id === 'totalProfit') {
                        element.textContent = '$' + value.toLocaleString();
                    } else {
                        element.textContent = value.toLocaleString();
                    }
                    
                    if (progress < 1) {
                        window.requestAnimationFrame(step);
                    }
                };
                window.requestAnimationFrame(step);
            }
            
            // Animate widgets on load (only if they have numeric values)
            setTimeout(() => {
                const totalProductsEl = document.getElementById('totalProducts');
                const totalStockEl = document.getElementById('totalStock');
                const totalSalesEl = document.getElementById('totalSales');
                const totalRevenueEl = document.getElementById('totalRevenue');
                const totalCostEl = document.getElementById('totalCost');
                const totalProfitEl = document.getElementById('totalProfit');
                
                if (totalProductsEl) {
                    const currentProducts = parseInt(totalProductsEl.textContent.replace(/,/g, '')) || 0;
                    animateValue(totalProductsEl, Math.floor(currentProducts * 0.7), currentProducts, 1000);
                }
                
                if (totalStockEl) {
                    const currentStock = parseInt(totalStockEl.textContent.replace(/,/g, '')) || 0;
                    animateValue(totalStockEl, Math.floor(currentStock * 0.7), currentStock, 1000);
                }
                
                if (totalSalesEl) {
                    const currentSales = parseInt(totalSalesEl.textContent.replace(/,/g, '')) || 0;
                    animateValue(totalSalesEl, Math.floor(currentSales * 0.7), currentSales, 1000);
                }
                
                if (totalRevenueEl) {
                    const currentRevenue = parseFloat(totalRevenueEl.textContent.replace(/[$,]/g, '')) || 0;
                    animateValue(totalRevenueEl, Math.floor(currentRevenue * 0.7), currentRevenue, 1000);
                }
                
                if (totalCostEl) {
                    const currentCost = parseFloat(totalCostEl.textContent.replace(/[$,]/g, '')) || 0;
                    animateValue(totalCostEl, Math.floor(currentCost * 0.7), currentCost, 1000);
                }
                
                if (totalProfitEl) {
                    const currentProfit = parseFloat(totalProfitEl.textContent.replace(/[$,]/g, '')) || 0;
                    animateValue(totalProfitEl, Math.floor(currentProfit * 0.7), currentProfit, 1000);
                }
            }, 500);
        });
    </script>
</body>
</html>