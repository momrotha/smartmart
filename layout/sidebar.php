<nav id="sidebarMenu" class="col-md-3 col-lg-2 d-md-block bg-light sidebar collapse">
    <div class="position-sticky pt-3">
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?php echo strpos($_SERVER['REQUEST_URI'], '/dashboard') !== false ? 'active' : ''; ?>" href="/dashboard/">
                    <i class="bi bi-house"></i>
                    Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo strpos($_SERVER['REQUEST_URI'], '/orders/pos') !== false ? 'active' : ''; ?>" href="/orders/pos.php">
                    <i class="bi bi-calculator"></i>
                    Point of Sale
                </a>
            </li>
        </ul>

        <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted">
            <span>Inventory</span>
        </h6>
        <ul class="nav flex-column mb-2">
            <li class="nav-item">
                <a class="nav-link <?php echo strpos($_SERVER['REQUEST_URI'], '/products') !== false ? 'active' : ''; ?>" href="/products/">
                    <i class="bi bi-box-seam"></i>
                    Products
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="/categories/">
                    <i class="bi bi-tags"></i>
                    Categories
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="/suppliers/">
                    <i class="bi bi-truck"></i>
                    Suppliers
                </a>
            </li>
        </ul>

        <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted">
            <span>Sales</span>
        </h6>
        <ul class="nav flex-column mb-2">
            <li class="nav-item">
                <a class="nav-link <?php echo strpos($_SERVER['REQUEST_URI'], '/orders') !== false && strpos($_SERVER['REQUEST_URI'], '/orders/pos') === false ? 'active' : ''; ?>" href="/orders/">
                    <i class="bi bi-receipt"></i>
                    Orders
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo strpos($_SERVER['REQUEST_URI'], '/customers') !== false ? 'active' : ''; ?>" href="/customers/">
                    <i class="bi bi-people"></i>
                    Customers
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo strpos($_SERVER['REQUEST_URI'], '/payments') !== false ? 'active' : ''; ?>" href="/payments/">
                    <i class="bi bi-credit-card"></i>
                    Payments
                </a>
            </li>
        </ul>

        <?php if (hasRole(ROLE_MANAGER)): ?>
        <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted">
            <span>Management</span>
        </h6>
        <ul class="nav flex-column mb-2">
            <li class="nav-item">
                <a class="nav-link" href="/employees/">
                    <i class="bi bi-person-badge"></i>
                    Employees
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="/purchases/">
                    <i class="bi bi-cart-plus"></i>
                    Purchases
                </a>
            </li>
        </ul>
        <?php endif; ?>

        <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted">
            <span>Reports</span>
        </h6>
        <ul class="nav flex-column mb-2">
            <li class="nav-item">
                <a class="nav-link" href="/dashboard/sales-report.php">
                    <i class="bi bi-graph-up"></i>
                    Sales Report
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="/dashboard/inventory-report.php">
                    <i class="bi bi-boxes"></i>
                    Inventory Report
                </a>
            </li>
            <?php if (hasRole(ROLE_MANAGER)): ?>
            <li class="nav-item">
                <a class="nav-link" href="/dashboard/financial-report.php">
                    <i class="bi bi-currency-dollar"></i>
                    Financial Report
                </a>
            </li>
            <?php endif; ?>
        </ul>
    </div>
</nav>
