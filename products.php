<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

$category_id = isset($_GET['category']) ? $_GET['category'] : null;
$search = isset($_GET['search']) ? $_GET['search'] : '';

$products = getProducts($category_id);
$categories = getCategories();

if ($search) {
    $stmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM products p 
                          LEFT JOIN categories c ON p.category_id = c.id 
                          WHERE p.name LIKE ? OR p.description LIKE ?");
    $stmt->execute(["%$search%", "%$search%"]);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<?php include 'includes/header.php'; ?>

<div class="container py-5">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-lg-3">
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">Categories</h5>
                </div>
                <div class="list-group list-group-flush">
                    <a href="products.php" class="list-group-item list-group-item-action 
                       <?php echo !$category_id ? 'active' : ''; ?>">All Products</a>
                    <?php foreach ($categories as $cat): ?>
                        <a href="products.php?category=<?php echo $cat['id']; ?>" class="list-group-item list-group-item-action 
                       <?php echo $category_id == $cat['id'] ? 'active' : ''; ?>">
                            <?php echo $cat['name']; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Products -->
        <div class="col-lg-9">
            <!-- Search Bar -->
            <form method="GET" class="mb-4">
                <div class="input-group">
                    <input type="text" name="search" class="form-control" placeholder="Search products..."
                        value="<?php echo $search; ?>">
                    <button class="btn btn-success" type="submit">Search</button>
                </div>
            </form>

            <div class="row">
                <?php if (empty($products)): ?>
                    <div class="col-12 text-center">
                        <p class="lead">No products found.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($products as $product): ?>
                        <div class="col-lg-4 col-md-6 mb-4">
                            <div class="card product-card h-100">
                                <img src="flowershop/assets/images/products/<?php echo $product['image']; ?>"
                                    class="card-img-top" alt="<?php echo $product['name']; ?>"
                                    style="height: 200px; object-fit: cover;">
                                <div class="card-body">
                                    <h5 class="card-title"><?php echo $product['name']; ?></h5>
                                    <p class="card-text text-muted"><?php echo $product['category_name']; ?></p>
                                    <p class="card-text">$<?php echo $product['price']; ?></p>
                                    <p class="card-text small"><?php echo substr($product['description'], 0, 100); ?>...</p>

                                    <?php if (isLoggedIn()): ?>
                                        <form method="POST" action="add-to-cart.php">
                                            <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                            <div class="input-group mb-2">
                                                <input type="number" name="quantity" class="form-control" value="1" min="1"
                                                    max="<?php echo $product['stock_quantity']; ?>">
                                                <button type="submit" class="btn btn-success">Add to Cart</button>
                                            </div>
                                        </form>
                                    <?php endif; ?>

                                    <a href="product-detail.php?id=<?php echo $product['id']; ?>"
                                        class="btn btn-outline-success w-100">View Details</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>