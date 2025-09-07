<?php
/**
 * SmartMart - Dashboard Controller
 * Handles dashboard data aggregation and analytics
 */

require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Payment.php';
require_once __DIR__ . '/../models/Customer.php';
require_once __DIR__ . '/../models/Employee.php';
require_once __DIR__ . '/../include/session.php';
require_once __DIR__ . '/../include/function.php';


class DashboardController {
    private $orderModel;
    private $productModel;
    private $paymentModel;
    private $customerModel;
    private $employeeModel;
    
    public function __construct() {
        $this->orderModel = new Order();
        $this->productModel = new Product();
        $this->paymentModel = new Payment();
        $this->customerModel = new Customer();
        $this->employeeModel = new Employee();
    }
    
    /**
     * Main dashboard
     */
    public function index() {
        requireAuth();
        
        // Get dashboard metrics
        $metrics = $this->getDashboardMetrics();
        $salesChart = $this->getSalesChartData();
        $topProducts = $this->orderModel->getTopSellingProducts(5);
        $lowStockProducts = $this->productModel->getLowStockProducts();
        $recentOrders = $this->orderModel->getOrdersWithDetails(5);
        $topCustomers = $this->customerModel->getTopCustomers(5);
        
        include __DIR__ . '/../views/dashboard/index.php';
    }
    
    /**
     * Sales report
     */
    public function salesReport() {
        requireAuth();
        
        $dateFrom = $_GET['date_from'] ?? date('Y-m-01');
        $dateTo = $_GET['date_to'] ?? date('Y-m-d');
        $groupBy = $_GET['group_by'] ?? 'daily';
        
        $salesData = $this->getSalesReportData($dateFrom, $dateTo, $groupBy);
        $salesSummary = $this->getSalesSummary($dateFrom, $dateTo);
        
        include __DIR__ . '/./dashboard/sale-report.php';
    }
    
    /**
     * Inventory report
     */
    public function inventoryReport() {
        requireAuth();
        
        $category = $_GET['category'] ?? '';
        $status = $_GET['status'] ?? '';
        
        $inventoryData = $this->getInventoryReportData($category, $status);
        $inventorySummary = $this->getInventorySummary();
        
        include __DIR__ . '/./dashboard/inventory-report.php';
    }
    
    /**
     * Financial report
     */
    public function financialReport() {
        requireRole(ROLE_MANAGER);
        
        $dateFrom = $_GET['date_from'] ?? date('Y-m-01');
        $dateTo = $_GET['date_to'] ?? date('Y-m-d');
        
        $financialData = $this->getFinancialReportData($dateFrom, $dateTo);
        
        include __DIR__ . '/./dashboard/financial-report.php';
    }
    
    /**
     * Get dashboard metrics
     */
    private function getDashboardMetrics() {
        $today = date('Y-m-d');
        $thisMonth = date('Y-m-01');
        $lastMonth = date('Y-m-01', strtotime('-1 month'));
        
        // Today's sales
        $todaySales = $this->orderModel->getDailySales($today);
        
        // This month's sales
        $thisMonthSales = $this->orderModel->query(
            "SELECT COUNT(*) as orders, COALESCE(SUM(total_amount), 0) as revenue 
             FROM tblOrder 
             WHERE DATE(order_date) >= :date AND order_status = 'completed'",
            [':date' => $thisMonth]
        )[0];
        
        // Last month's sales for comparison
        $lastMonthSales = $this->orderModel->query(
            "SELECT COUNT(*) as orders, COALESCE(SUM(total_amount), 0) as revenue 
             FROM tblOrder 
             WHERE DATE(order_date) >= :last_month AND DATE(order_date) < :this_month AND order_status = 'completed'",
            [':last_month' => $lastMonth, ':this_month' => $thisMonth]
        )[0];
        
        // Product statistics
        $productStats = $this->productModel->getProductStats();
        
        // Customer count
        $customerCount = $this->customerModel->count(['is_active' => 1]);
        
        // Employee count
        $employeeCount = $this->employeeModel->count(['is_active' => 1]);
        
        // Calculate growth percentages
        $revenueGrowth = $lastMonthSales['revenue'] > 0 
            ? (($thisMonthSales['revenue'] - $lastMonthSales['revenue']) / $lastMonthSales['revenue']) * 100 
            : 0;
        
        $ordersGrowth = $lastMonthSales['orders'] > 0 
            ? (($thisMonthSales['orders'] - $lastMonthSales['orders']) / $lastMonthSales['orders']) * 100 
            : 0;
        
        return [
            'today_sales' => $todaySales,
            'this_month_sales' => $thisMonthSales,
            'revenue_growth' => $revenueGrowth,
            'orders_growth' => $ordersGrowth,
            'product_stats' => $productStats,
            'customer_count' => $customerCount,
            'employee_count' => $employeeCount
        ];
    }
    
    /**
     * Get sales chart data for last 30 days
     */
    private function getSalesChartData() {
        $sql = "SELECT 
                    DATE(order_date) as date,
                    COUNT(*) as orders,
                    COALESCE(SUM(total_amount), 0) as revenue
                FROM tblOrder 
                WHERE order_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                AND order_status = 'completed'
                GROUP BY DATE(order_date)
                ORDER BY date ASC";
        
        return $this->orderModel->query($sql);
    }
    
    /**
     * Get sales report data
     */
    private function getSalesReportData($dateFrom, $dateTo, $groupBy) {
        $groupByClause = $groupBy === 'monthly' ? 'YEAR(order_date), MONTH(order_date)' : 'DATE(order_date)';
        $selectClause = $groupBy === 'monthly' 
            ? 'YEAR(order_date) as year, MONTH(order_date) as month, MONTHNAME(order_date) as period'
            : 'DATE(order_date) as date, DATE(order_date) as period';
        
        $sql = "SELECT 
                    {$selectClause},
                    COUNT(*) as total_orders,
                    COALESCE(SUM(total_amount), 0) as total_revenue,
                    COALESCE(AVG(total_amount), 0) as avg_order_value,
                    COUNT(DISTINCT customer_id) as unique_customers
                FROM tblOrder 
                WHERE DATE(order_date) BETWEEN :date_from AND :date_to
                AND order_status = 'completed'
                GROUP BY {$groupByClause}
                ORDER BY " . ($groupBy === 'monthly' ? 'year, month' : 'date');
        
        return $this->orderModel->query($sql, [':date_from' => $dateFrom, ':date_to' => $dateTo]);
    }
    
    /**
     * Get sales summary
     */
    private function getSalesSummary($dateFrom, $dateTo) {
        $sql = "SELECT 
                    COUNT(*) as total_orders,
                    COALESCE(SUM(total_amount), 0) as total_revenue,
                    COALESCE(AVG(total_amount), 0) as avg_order_value,
                    COUNT(DISTINCT customer_id) as unique_customers,
                    COALESCE(SUM(tax_amount), 0) as total_tax,
                    COALESCE(SUM(discount_amount), 0) as total_discounts
                FROM tblOrder 
                WHERE DATE(order_date) BETWEEN :date_from AND :date_to
                AND order_status = 'completed'";
        
        $result = $this->orderModel->query($sql, [':date_from' => $dateFrom, ':date_to' => $dateTo]);
        return $result[0];
    }
    
    /**
     * Get inventory report data
     */
    private function getInventoryReportData($category, $status) {
        $sql = "SELECT p.*, c.category_name, s.supplier_name,
                       (p.stock_quantity * p.cost_price) as inventory_value,
                       CASE 
                           WHEN p.stock_quantity <= 0 THEN 'Out of Stock'
                           WHEN p.stock_quantity <= p.min_stock_level THEN 'Low Stock'
                           ELSE 'In Stock'
                       END as stock_status
                FROM tblProduct p
                LEFT JOIN tblCategory c ON p.category_id = c.category_id
                LEFT JOIN tblSupplier s ON p.supplier_id = s.supplier_id
                WHERE 1=1";
        
        $params = [];
        
        if (!empty($category)) {
            $sql .= " AND p.category_id = :category";
            $params[':category'] = $category;
        }
        
        if (!empty($status)) {
            if ($status === 'low_stock') {
                $sql .= " AND p.stock_quantity <= p.min_stock_level";
            } elseif ($status === 'out_of_stock') {
                $sql .= " AND p.stock_quantity <= 0";
            } else {
                $sql .= " AND p.status = :status";
                $params[':status'] = $status;
            }
        }
        
        $sql .= " ORDER BY p.product_name";
        
        return $this->productModel->query($sql, $params);
    }
    
    /**
     * Get inventory summary
     */
    private function getInventorySummary() {
        return $this->productModel->getProductStats();
    }
    
    /**
     * Get financial report data
     */
    private function getFinancialReportData($dateFrom, $dateTo) {
        // Revenue data
        $revenueData = $this->orderModel->query(
            "SELECT 
                COALESCE(SUM(subtotal), 0) as gross_revenue,
                COALESCE(SUM(tax_amount), 0) as tax_collected,
                COALESCE(SUM(discount_amount), 0) as discounts_given,
                COALESCE(SUM(total_amount), 0) as net_revenue,
                COUNT(*) as total_transactions
             FROM tblOrder 
             WHERE DATE(order_date) BETWEEN :date_from AND :date_to
             AND order_status = 'completed'",
            [':date_from' => $dateFrom, ':date_to' => $dateTo]
        )[0];
        
        // Payment method breakdown
        $paymentBreakdown = $this->paymentModel->query(
            "SELECT 
                payment_method,
                COUNT(*) as transaction_count,
                COALESCE(SUM(amount), 0) as total_amount
             FROM tblPayment p
             JOIN tblOrder o ON p.order_id = o.order_id
             WHERE DATE(p.payment_date) BETWEEN :date_from AND :date_to
             AND p.payment_status = 'completed'
             AND p.amount > 0
             GROUP BY payment_method",
            [':date_from' => $dateFrom, ':date_to' => $dateTo]
        );
        
        // Cost of goods sold (simplified calculation)
        $cogsData = $this->orderModel->query(
            "SELECT COALESCE(SUM(od.quantity * p.cost_price), 0) as total_cogs
             FROM tblOrder_Detail od
             JOIN tblProduct p ON od.product_id = p.product_id
             JOIN tblOrder o ON od.order_id = o.order_id
             WHERE DATE(o.order_date) BETWEEN :date_from AND :date_to
             AND o.order_status = 'completed'",
            [':date_from' => $dateFrom, ':date_to' => $dateTo]
        )[0];
        
        // Calculate gross profit
        $grossProfit = $revenueData['gross_revenue'] - $cogsData['total_cogs'];
        $grossMargin = $revenueData['gross_revenue'] > 0 
            ? ($grossProfit / $revenueData['gross_revenue']) * 100 
            : 0;
        
        return [
            'revenue' => $revenueData,
            'payment_breakdown' => $paymentBreakdown,
            'cogs' => $cogsData['total_cogs'],
            'gross_profit' => $grossProfit,
            'gross_margin' => $grossMargin
        ];
    }
}
?>
