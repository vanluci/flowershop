<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$cart_items = getCartItems($_SESSION['user_id']);
$cart_total = getCartTotal($_SESSION['user_id']);

if (empty($cart_items)) {
    redirect('cart.php');
}

$user_addresses = getUserAddresses($_SESSION['user_id']);

// Handle address submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['place_order'])) {
        $shipping_address_id = $_POST['shipping_address'];
        $payment_method = $_POST['payment_method'];
        
        // Get selected address
        $stmt = $pdo->prepare("SELECT * FROM user_addresses WHERE id = ? AND user_id = ?");
        $stmt->execute([$shipping_address_id, $_SESSION['user_id']]);
        $address = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($address) {
            $shipping_address = "{$address['street_address']}, {$address['city']}, {$address['state']} {$address['zip_code']}, {$address['country']}";
            
            // Create order
            $stmt = $pdo->prepare("INSERT INTO orders (user_id, total_amount, shipping_address, payment_method) 
                                  VALUES (?, ?, ?, ?)");
            $stmt->execute([$_SESSION['user_id'], $cart_total + 10 + ($cart_total * 0.1), $shipping_address, $payment_method]);
            $order_id = $pdo->lastInsertId();
            
            // Add order items and update inventory
            foreach ($cart_items as $item) {
                $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) 
                                      VALUES (?, ?, ?, ?)");
                $stmt->execute([$order_id, $item['product_id'], $item['quantity'], $item['price']]);
                
                // Update inventory
                updateInventory($item['product_id'], -$item['quantity'], 'purchase', "Order #$order_id");
            }
            
            // Clear cart
            $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            
            // Add initial tracking
            updateOrderStatus($order_id, 'pending', 'Order placed successfully');
            
            $_SESSION['order_success'] = $order_id;
            redirect('order-success.php');
        }
    } elseif (isset($_POST['add_address'])) {
        $address_data = [
            'address_type' => $_POST['address_type'],
            'street_address' => $_POST['street_address'],
            'city' => $_POST['city'],
            'state' => $_POST['state'],
            'zip_code' => $_POST['zip_code'],
            'country' => $_POST['country'],
            'is_default' => isset($_POST['is_default'])
        ];
        
        if (addUserAddress($_SESSION['user_id'], $address_data)) {
            $_SESSION['success'] = "Address added successfully!";
            redirect('checkout.php');
        } else {
            $_SESSION['error'] = "Failed to add address.";
        }
    }
}
?>

<?php include 'includes/header.php'; ?>

<div class="container py-5">
    <h2 class="mb-4">Checkout</h2>
    
    <div class="row">
        <div class="col-lg-8">
            <!-- Shipping Address -->
            <div class="card mb-4">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">Shipping Address</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($user_addresses)): ?>
                        <div class="alert alert-info">
                            <p>No addresses found. Please add a shipping address.</p>
                        </div>
                    <?php else: ?>
                        <form method="POST">
                            <?php foreach ($user_addresses as $address): ?>
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="radio" 
                                       name="shipping_address" 
                                       id="address<?php echo $address['id']; ?>" 
                                       value="<?php echo $address['id']; ?>" 
                                       <?php echo $address['is_default'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="address<?php echo $address['id']; ?>">
                                    <strong><?php echo ucfirst($address['address_type']); ?> Address</strong><br>
                                    <?php echo $address['street_address']; ?>, <?php echo $address['city']; ?>, 
                                    <?php echo $address['state']; ?> <?php echo $address['zip_code']; ?>, 
                                    <?php echo $address['country']; ?>
                                </label>
                            </div>
                            <?php endforeach; ?>
                    <?php endif; ?>
                    
                    <!-- Add New Address Form -->
                    <div class="mt-4">
                        <h6>Add New Address</h6>
                        <form method="POST">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Address Type</label>
                                    <select name="address_type" class="form-select" required>
                                        <option value="home">Home</option>
                                        <option value="work">Work</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="form-check mt-4">
                                        <input class="form-check-input" type="checkbox" name="is_default" id="is_default">
                                        <label class="form-check-label" for="is_default">
                                            Set as default address
                                        </label>
                                    </div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Street Address</label>
                                <input type="text" name="street_address" class="form-control" required>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">City</label>
                                    <input type="text" name="city" class="form-control" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">State</label>
                                    <input type="text" name="state" class="form-control" required>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">ZIP Code</label>
                                    <input type="text" name="zip_code" class="form-control" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Country</label>
                                    <input type="text" name="country" class="form-control" value="USA" required>
                                </div>
                            </div>
                            <button type="submit" name="add_address" class="btn btn-outline-success">
                                Add Address
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Payment Method -->
            <div class="card mb-4">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">Payment Method</h5>
                </div>
                <div class="card-body">
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="radio" name="payment_method" 
                               id="credit_card" value="credit_card" checked>
                        <label class="form-check-label" for="credit_card">
                            <i class="fas fa-credit-card me-2"></i>Credit Card
                        </label>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="radio" name="payment_method" 
                               id="paypal" value="paypal">
                        <label class="form-check-label" for="paypal">
                            <i class="fab fa-paypal me-2"></i>PayPal
                        </label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="payment_method" 
                               id="cod" value="cash_on_delivery">
                        <label class="form-check-label" for="cod">
                            <i class="fas fa-money-bill-wave me-2"></i>Cash on Delivery
                        </label>
                    </div>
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
                    <?php foreach ($cart_items as $item): ?>
                    <div class="d-flex justify-content-between mb-2">
                        <div>
                            <h6 class="mb-0"><?php echo $item['name']; ?></h6>
                            <small class="text-muted">Qty: <?php echo $item['quantity']; ?></small>
                        </div>
                        <span>$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
                    </div>
                    <?php endforeach; ?>
                    
                    <hr>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Subtotal:</span>
                        <span>$<?php echo number_format($cart_total, 2); ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Shipping:</span>
                        <span>$10.00</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Tax:</span>
                        <span>$<?php echo number_format($cart_total * 0.1, 2); ?></span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between mb-3 fw-bold fs-5">
                        <span>Total:</span>
                        <span>$<?php echo number_format($cart_total + 10 + ($cart_total * 0.1), 2); ?></span>
                    </div>
                    
                    <?php if (!empty($user_addresses)): ?>
                    <button type="submit" name="place_order" class="btn btn-success w-100 btn-lg">
                        Place Order
                    </button>
                    <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>