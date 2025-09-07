<?php
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
requireAuth();

$pageTitle = 'Payment History';
include __DIR__ . '/../layouts/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include __DIR__ . '/../layouts/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Payment History</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="/payments/analytics.php" class="btn btn-outline-primary">
                        <i class="bi bi-graph-up me-1"></i>Analytics
                    </a>
                </div>
            </div>
            
            <?php displayFlashMessage(); ?>
            
            <!-- Payment Statistics -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h6 class="card-title">Total Received</h6>
                                    <h4><?php echo formatCurrency($stats['total_received'] ?? 0); ?></h4>
                                </div>
                                <i class="bi bi-cash-coin fs-1 opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h6 class="card-title">Net Amount</h6>
                                    <h4><?php echo formatCurrency($stats['net_amount'] ?? 0); ?></h4>
                                </div>
                                <i class="bi bi-graph-up fs-1 opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-warning text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h6 class="card-title">Total Refunded</h6>
                                    <h4><?php echo formatCurrency($stats['total_refunded'] ?? 0); ?></h4>
                                </div>
                                <i class="bi bi-arrow-counterclockwise fs-1 opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-info text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h6 class="card-title">Total Payments</h6>
                                    <h4><?php echo number_format($stats['total_payments'] ?? 0); ?></h4>
                                </div>
                                <i class="bi bi-receipt fs-1 opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Filters -->
            <div class="card mb-3">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label">Payment Method</label>
                            <select name="payment_method" class="form-select">
                                <option value="">All Methods</option>
                                <option value="cash" <?php echo $paymentMethod === 'cash' ? 'selected' : ''; ?>>Cash</option>
                                <option value="card" <?php echo $paymentMethod === 'card' ? 'selected' : ''; ?>>Card</option>
                                <option value="digital" <?php echo $paymentMethod === 'digital' ? 'selected' : ''; ?>>Digital</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Status</label>
                            <select name="payment_status" class="form-select">
                                <option value="">All Status</option>
                                <option value="completed" <?php echo $paymentStatus === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                <option value="pending" <?php echo $paymentStatus === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="failed" <?php echo $paymentStatus === 'failed' ? 'selected' : ''; ?>>Failed</option>
                                <option value="refunded" <?php echo $paymentStatus === 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">From Date</label>
                            <input type="date" name="date_from" class="form-control" value="<?php echo htmlspecialchars($dateFrom); ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">To Date</label>
                            <input type="date" name="date_to" class="form-control" value="<?php echo htmlspecialchars($dateTo); ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <button type="submit" class="btn btn-primary d-block">Filter</button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Payments Table -->
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Date</th>
                            <th>Order</th>
                            <th>Customer</th>
                            <th>Method</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Processed By</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($payments)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-4">
                                    <i class="bi bi-receipt fs-1 text-muted"></i>
                                    <p class="text-muted mt-2">No payments found</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($payments as $payment): ?>
                                <tr>
                                    <td><?php echo formatDate($payment['payment_date'], 'M d, Y H:i'); ?></td>
                                    <td>
                                        <a href="/orders/view.php?id=<?php echo $payment['order_id']; ?>" class="text-decoration-none">
                                            <?php echo htmlspecialchars($payment['order_number']); ?>
                                        </a>
                                    </td>
                                    <td><?php echo htmlspecialchars($payment['customer_name'] ?? 'Walk-in'); ?></td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo $payment['payment_method'] === 'cash' ? 'success' : 
                                                ($payment['payment_method'] === 'card' ? 'primary' : 'info'); 
                                        ?>">
                                            <?php echo ucfirst($payment['payment_method']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="<?php echo $payment['amount'] < 0 ? 'text-danger' : 'text-success'; ?>">
                                            <?php echo formatCurrency($payment['amount']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo $payment['payment_status'] === 'completed' ? 'success' : 
                                                ($payment['payment_status'] === 'pending' ? 'warning' : 
                                                ($payment['payment_status'] === 'failed' ? 'danger' : 'secondary')); 
                                        ?>">
                                            <?php echo ucfirst($payment['payment_status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($payment['processed_by_name'] ?? 'System'); ?></td>
                                    <td>
                                        <?php if (hasRole(ROLE_MANAGER) && $payment['payment_status'] === 'completed' && $payment['amount'] > 0): ?>
                                            <a href="/payments/refund.php?payment_id=<?php echo $payment['payment_id']; ?>" 
                                               class="btn btn-sm btn-outline-warning" title="Refund">
                                                <i class="bi bi-arrow-counterclockwise"></i>
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <nav aria-label="Payments pagination">
                    <ul class="pagination justify-content-center">
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&payment_method=<?php echo urlencode($paymentMethod); ?>&payment_status=<?php echo urlencode($paymentStatus); ?>&date_from=<?php echo urlencode($dateFrom); ?>&date_to=<?php echo urlencode($dateTo); ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        </main>
    </div>
</div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
