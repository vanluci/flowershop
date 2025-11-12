<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

// Get all customers
$customers = $pdo->query("SELECT u.*, 
                         COUNT(o.id) as order_count,
                         COALESCE(SUM(o.total_amount), 0) as total_spent
                         FROM users u 
                         LEFT JOIN orders o ON u.id = o.user_id 
                         WHERE u.role = 'customer' 
                         GROUP BY u.id 
                         ORDER BY u.created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<?php include 'includes/header.php'; ?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Customer Management</h2>
    </div>

    <!-- Customers Table -->
    <div class="card shadow">
        <div class="card-header bg-success text-white">
            <h6 class="m-0 font-weight-bold">All Customers</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="customersTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Orders</th>
                            <th>Total Spent</th>
                            <th>Member Since</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($customers as $customer): ?>
                            <tr>
                                <td><?php echo $customer['id']; ?></td>
                                <td>
                                    <div class="fw-bold"><?php echo $customer['full_name'] ?: $customer['username']; ?>
                                    </div>
                                    <small class="text-muted">@<?php echo $customer['username']; ?></small>
                                </td>
                                <td><?php echo $customer['email']; ?></td>
                                <td><?php echo $customer['phone'] ?: 'N/A'; ?></td>
                                <td>
                                    <span class="badge bg-primary"><?php echo $customer['order_count']; ?> orders</span>
                                </td>
                                <td>$<?php echo number_format($customer['total_spent'], 2); ?></td>
                                <td><?php echo date('M j, Y', strtotime($customer['created_at'])); ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="customer-detail.php?id=<?php echo $customer['id']; ?>"
                                            class="btn btn-outline-primary">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="mailto:<?php echo $customer['email']; ?>" class="btn btn-outline-success">
                                            <i class="fas fa-envelope"></i>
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

<?php include 'includes/footer.php'; ?>