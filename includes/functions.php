<?php
require_once 'config.php';

function getProducts($category_id = null, $featured = false, $limit = null)
{
    global $pdo;

    $sql = "SELECT p.*, c.name as category_name FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE 1=1";
    $params = [];

    if ($category_id) {
        $sql .= " AND p.category_id = ?";
        $params[] = $category_id;
    }

    if ($featured) {
        $sql .= " AND p.is_featured = 1";
    }

    $sql .= " ORDER BY p.created_at DESC";

    if ($limit) {
        $sql .= " LIMIT ?";
        $params[] = (int) $limit;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getProduct($id)
{
    global $pdo;

    $stmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM products p 
                          LEFT JOIN categories c ON p.category_id = c.id 
                          WHERE p.id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getCategories()
{
    global $pdo;

    $stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function addToCart($user_id, $product_id, $quantity = 1)
{
    global $pdo;

    // Check if item already in cart
    $stmt = $pdo->prepare("SELECT * FROM cart WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$user_id, $product_id]);
    $existing = $stmt->fetch();

    if ($existing) {
        $stmt = $pdo->prepare("UPDATE cart SET quantity = quantity + ? WHERE user_id = ? AND product_id = ?");
        return $stmt->execute([$quantity, $user_id, $product_id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
        return $stmt->execute([$user_id, $product_id, $quantity]);
    }
}

function getCartItems($user_id)
{
    global $pdo;

    $stmt = $pdo->prepare("SELECT c.*, p.name, p.price, p.image, p.stock_quantity 
                          FROM cart c 
                          JOIN products p ON c.product_id = p.id 
                          WHERE c.user_id = ?");
    $stmt->execute([$user_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getCartTotal($user_id)
{
    $items = getCartItems($user_id);
    $total = 0;

    foreach ($items as $item) {
        $total += $item['price'] * $item['quantity'];
    }

    return $total;
}

function getProductReviews($product_id)
{
    global $pdo;

    $stmt = $pdo->prepare("SELECT pr.*, u.username, u.full_name 
                          FROM product_reviews pr 
                          JOIN users u ON pr.user_id = u.id 
                          WHERE pr.product_id = ? 
                          ORDER BY pr.created_at DESC");
    $stmt->execute([$product_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getAverageRating($product_id)
{
    global $pdo;

    $stmt = $pdo->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as review_count 
                          FROM product_reviews 
                          WHERE product_id = ?");
    $stmt->execute([$product_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function addProductReview($product_id, $user_id, $rating, $review_text)
{
    global $pdo;

    // Check if user already reviewed this product
    $stmt = $pdo->prepare("SELECT id FROM product_reviews WHERE product_id = ? AND user_id = ?");
    $stmt->execute([$product_id, $user_id]);

    if ($stmt->fetch()) {
        return false; // User already reviewed
    }

    $stmt = $pdo->prepare("INSERT INTO product_reviews (product_id, user_id, rating, review_text) 
                          VALUES (?, ?, ?, ?)");
    return $stmt->execute([$product_id, $user_id, $rating, $review_text]);
}

function getOrderTracking($order_id)
{
    global $pdo;

    $stmt = $pdo->prepare("SELECT * FROM order_tracking 
                          WHERE order_id = ? 
                          ORDER BY created_at DESC");
    $stmt->execute([$order_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function updateOrderStatus($order_id, $status, $description = '')
{
    global $pdo;

    // Update order status
    $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->execute([$status, $order_id]);

    // Add tracking entry
    $stmt = $pdo->prepare("INSERT INTO order_tracking (order_id, status, description) 
                          VALUES (?, ?, ?)");
    return $stmt->execute([$order_id, $status, $description]);
}

function getUserAddresses($user_id)
{
    global $pdo;

    $stmt = $pdo->prepare("SELECT * FROM user_addresses 
                          WHERE user_id = ? 
                          ORDER BY is_default DESC, created_at DESC");
    $stmt->execute([$user_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function addUserAddress($user_id, $address_data)
{
    global $pdo;

    // If this is set as default, remove default from other addresses
    if ($address_data['is_default']) {
        $stmt = $pdo->prepare("UPDATE user_addresses SET is_default = FALSE WHERE user_id = ?");
        $stmt->execute([$user_id]);
    }

    $stmt = $pdo->prepare("INSERT INTO user_addresses 
                          (user_id, address_type, street_address, city, state, zip_code, country, is_default) 
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?)");

    return $stmt->execute([
        $user_id,
        $address_data['address_type'],
        $address_data['street_address'],
        $address_data['city'],
        $address_data['state'],
        $address_data['zip_code'],
        $address_data['country'],
        $address_data['is_default']
    ]);
}

function updateInventory($product_id, $change_quantity, $reason, $notes = '')
{
    global $pdo;

    // Get current quantity
    $stmt = $pdo->prepare("SELECT stock_quantity FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product)
        return false;

    $new_quantity = $product['stock_quantity'] + $change_quantity;

    // Update product stock
    $stmt = $pdo->prepare("UPDATE products SET stock_quantity = ? WHERE id = ?");
    $stmt->execute([$new_quantity, $product_id]);

    // Log inventory change
    $stmt = $pdo->prepare("INSERT INTO inventory_logs 
                          (product_id, change_quantity, new_quantity, reason, notes) 
                          VALUES (?, ?, ?, ?, ?)");
    return $stmt->execute([$product_id, $change_quantity, $new_quantity, $reason, $notes]);
}

function subscribeToNewsletter($email)
{
    global $pdo;

    try {
        $stmt = $pdo->prepare("INSERT INTO newsletter_subscriptions (email) VALUES (?) 
                              ON DUPLICATE KEY UPDATE is_active = TRUE");
        return $stmt->execute([$email]);
    } catch (PDOException $e) {
        return false;
    }
}

function getRelatedProducts($product_id, $category_id, $limit = 4)
{
    global $pdo;

    try {
        $stmt = $pdo->prepare("SELECT * FROM products 
                              WHERE category_id = ? AND id != ? AND status = 'active' 
                              ORDER BY RAND() 
                              LIMIT ?");
        $stmt->execute([$category_id, $product_id, (int) $limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Related products error: " . $e->getMessage());
        return []; // Return empty array on error
    }
}

function getBestSellingProducts($limit = 8)
{
    global $pdo;

    try {
        $stmt = $pdo->prepare("SELECT p.*, SUM(oi.quantity) as total_sold 
                              FROM products p 
                              JOIN order_items oi ON p.id = oi.product_id 
                              JOIN orders o ON oi.order_id = o.id 
                              WHERE o.status != 'cancelled' 
                              GROUP BY p.id 
                              ORDER BY total_sold DESC 
                              LIMIT ?");
        $stmt->execute([(int) $limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Best selling products error: " . $e->getMessage());
        return [];
    }
}

function getNewArrivals($limit = 8)
{
    global $pdo;

    try {
        $stmt = $pdo->prepare("SELECT * FROM products 
                              ORDER BY created_at DESC 
                              LIMIT ?");
        $stmt->execute([(int) $limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("New arrivals error: " . $e->getMessage());
        return [];
    }
}

function searchProducts($query, $category_id = null, $min_price = null, $max_price = null, $sort = 'name')
{
    global $pdo;

    try {
        $sql = "SELECT p.*, c.name as category_name FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE (p.name LIKE ? OR p.description LIKE ? OR p.tags LIKE ?)";
        $params = ["%$query%", "%$query%", "%$query%"];

        if ($category_id) {
            $sql .= " AND p.category_id = ?";
            $params[] = $category_id;
        }

        if ($min_price !== null) {
            $sql .= " AND p.price >= ?";
            $params[] = $min_price;
        }

        if ($max_price !== null) {
            $sql .= " AND p.price <= ?";
            $params[] = $max_price;
        }

        // Sorting
        $sort_options = [
            'name' => 'p.name ASC',
            'name_desc' => 'p.name DESC',
            'price' => 'p.price ASC',
            'price_desc' => 'p.price DESC',
            'newest' => 'p.created_at DESC',
            'rating' => '(SELECT AVG(rating) FROM product_reviews WHERE product_id = p.id) DESC'
        ];

        $sql .= " ORDER BY " . ($sort_options[$sort] ?? 'p.name ASC');

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Search products error: " . $e->getMessage());
        return [];
    }
}

// Helper function to check if user is logged in
function isLoggedIn()
{
    return isset($_SESSION['user_id']);
}

// Helper function to check if user is admin
function isAdmin()
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// Helper function to redirect
function redirect($url)
{
    header("Location: $url");
    exit();
}

// Helper function to display price format
function formatPrice($price)
{
    return '$' . number_format($price, 2);
}

// Helper function to get cart item count
function getCartItemCount($user_id)
{
    global $pdo;

    try {
        $stmt = $pdo->prepare("SELECT SUM(quantity) as total FROM cart WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result['total'] ?? 0;
    } catch (PDOException $e) {
        error_log("Cart item count error: " . $e->getMessage());
        return 0;
    }
}

// Helper function to check if product exists
function productExists($product_id)
{
    global $pdo;

    try {
        $stmt = $pdo->prepare("SELECT id FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        return $stmt->fetch() !== false;
    } catch (PDOException $e) {
        error_log("Product exists check error: " . $e->getMessage());
        return false;
    }
}

// Helper function to get category name
function getCategoryName($category_id)
{
    global $pdo;

    try {
        $stmt = $pdo->prepare("SELECT name FROM categories WHERE id = ?");
        $stmt->execute([$category_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['name'] ?? 'Unknown Category';
    } catch (PDOException $e) {
        error_log("Get category name error: " . $e->getMessage());
        return 'Unknown Category';
    }
}
?>