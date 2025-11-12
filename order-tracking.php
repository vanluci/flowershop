<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$order_id = $_GET['id'] ?? null;
$order = null;
$tracking = [];

if ($order_id) {
    $stmt = $pdo->prepare("SELECT o.*, u.username FROM orders o 
                          JOIN users u ON o.user_id = u.id 
                          WHERE o.id = ? AND (o.user_id = ? OR ? = 'admin')");
    $stmt->execute([$order_id, $_SESSION['user_id'], $_SESSION['role']]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($order) {
        $tracking = getOrderTracking($order_id);

        // Get order items
        $stmt = $pdo->prepare("SELECT oi.*, p.name, p.image FROM order_items oi 
                              JOIN products p ON oi.product_id = p.id 
                              WHERE oi.order_id = ?");
        $stmt->execute([$order_id]);
        $order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>

<?php include 'includes/header.php'; ?>

<div class="container py-5">
    <?php if (!$order): ?>
        <div class="text-center">
            <i class="fas fa-exclamation-circle fa-3x text-warning mb-3"></i>
            <h3>Order Not Found</h3>
            <p>The order you're looking for doesn't exist or you don't have permission to view it.</p>
            <a href="profile.php" class="btn btn-success">View My Orders</a>
        </div>
    <?php else: ?>
        <div class="row">
            <div class="col-lg-8">
                <!-- Order Tracking Timeline -->
                <div class="card mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">Order Tracking - #<?php echo $order['id']; ?></h5>
                    </div>
                    <div class="card-body">
                        <div class="timeline">
                            <?php
                            $status_flow = ['pending', 'confirmed', 'processing', 'shipped', 'delivered'];
                            $current_status_index = array_search($order['status'], $status_flow);

                            foreach ($status_flow as $index => $status):
                                $is_completed = $index <= $current_status_index;
                                $is_current = $index === $current_status_index;
                                ?>
                                <div class="timeline-item <?php echo $is_completed ? 'completed' : ''; ?>">
                                    <div class="timeline-marker">
                                        <?php if ($is_completed): ?>
                                            <i class="fas fa-check-circle text-success"></i>
                                        <?php else: ?>
                                            <i class="far fa-circle text-muted"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="timeline-content">
                                        <h6 class="mb-1 text-capitalize"><?php echo $status; ?></h6>
                                        <?php if ($is_completed && isset($tracking[$index])): ?>
                                            <p class="text-muted mb-0 small">
                                                <?php echo date('M j, Y g:i A', strtotime($tracking[$index]['created_at'])); ?>
                                            </p>
                                            <?php if ($tracking[$index]['description']): ?>
                                                <p class="small mb-0"><?php echo $tracking[$index]['description']; ?></p>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <?php if ($order['tracking_number']): ?>
                            <div class="mt-4 p-3 bg-light rounded">
                                <strong>Tracking Number:</strong> <?php echo $order['tracking_number']; ?><br>
                                <?php if ($order['estimated_delivery']): ?>
                                    <strong>Estimated Delivery:</strong>
                                    <?php echo date('M j, Y', strtotime($order['estimated_delivery'])); ?>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Order Items -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Order Items</h5>
                    </div>
                    <div class="card-body">
                        <?php foreach ($order_items as $item): ?>
                            <div class="row align-items-center mb-3 pb-3 border-bottom">
                                <div class="col-2">
                                    <img src="assets/images/products/<?php echo $item['image']; ?>"
                                        alt="<?php echo $item['name']; ?>" class="img-fluid rounded">
                                </div>
                                <div class="col-6">
                                    <h6 class="mb-1"><?php echo $item['name']; ?></h6>
                                    <p class="text-muted mb-0">Quantity: <?php echo $item['quantity']; ?></p>
                                </div>
                                <div class="col-4 text-end">
                                    <strong>$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></strong>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Order Summary -->
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">Order Summary</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <strong>Order Status:</strong>
                            <span class="badge bg-<?php
                            echo $order['status'] === 'delivered' ? 'success' :
                                ($order['status'] === 'cancelled' ? 'danger' :
                                    ($order['status'] === 'pending' ? 'warning' : 'info'));
                            ?> text-capitalize float-end">
                                <?php echo $order['status']; ?>
                            </span>
                        </div>

                        <div class="mb-3">
                            <strong>Order Date:</strong>
                            <span
                                class="float-end"><?php echo date('M j, Y g:i A', strtotime($order['created_at'])); ?></span>
                        </div>

                        <div class="mb-3">
                            <strong>Payment Method:</strong>
                            <span class="float-end text-capitalize">
                                <?php echo str_replace('_', ' ', $order['payment_method']); ?>
                            </span>
                        </div>

                        <hr>

                        <div class="mb-2">
                            <span>Subtotal:</span>
                            <span class="float-end">$<?php echo number_format($order['total_amount'] / 1.1, 2); ?></span>
                        </div>

                        <div class="mb-2">
                            <span>Tax (10%):</span>
                            <span
                                class="float-end">$<?php echo number_format($order['total_amount'] / 1.1 * 0.1, 2); ?></span>
                        </div>

                        <div class="mb-2">
                            <span>Shipping:</span>
                            <span class="float-end">$10.00</span>
                        </div>

                        <hr>

                        <div class="mb-3 fw-bold fs-5">
                            <span>Total:</span>
                            <span class="float-end">$<?php echo number_format($order['total_amount'], 2); ?></span>
                        </div>

                        <hr>

                        <h6>Shipping Address</h6>
                        <p class="small"><?php echo nl2br($order['shipping_address']); ?></p>
                    </div>
                </div>

                <?php if (isAdmin()): ?>
                    <div class="card mt-4">
                        <div class="card-header bg-warning">
                            <h6 class="mb-0">Admin Actions</h6>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="admin/update-order-status.php" class="mb-3">
                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                <div class="mb-2">
                                    <label class="form-label small">Update Status</label>
                                    <select name="status" class="form-select form-select-sm">
                                        <option value="pending" <?php echo $order['status'] === 'pending' ? 'selected' : ''; ?>>
                                            Pending</option>
                                        <option value="confirmed" <?php echo $order['status'] === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                        <option value="processing" <?php echo $order['status'] === 'processing' ? 'selected' : ''; ?>>Processing</option>
                                        <option value="shipped" <?php echo $order['status'] === 'shipped' ? 'selected' : ''; ?>>
                                            Shipped</option>
                                        <option value="delivered" <?php echo $order['status'] === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                        <option value="cancelled" <?php echo $order['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                    </select>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small">Tracking Number</label>
                                    <input type="text" name="tracking_number" class="form-control form-control-sm"
                                        value="<?php echo $order['tracking_number'] ?? ''; ?>">
                                </div>
                                <button type="submit" class="btn btn-warning btn-sm w-100">Update</button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<style>
    .timeline {
        position: relative;
        padding-left: 30px;
    }

    .timeline-item {
        position: relative;
        padding-bottom: 20px;
    }

    .timeline-item:last-child {
        padding-bottom: 0;
    }

    .timeline-marker {
        position: absolute;
        left: -30px;
        top: 0;
    }

    .timeline-item.completed .timeline-marker {
        color: #28a745;
    }

    .timeline-content {
        margin-left: 0;
    }
</style>

<?php include 'includes/footer.php'; ?>