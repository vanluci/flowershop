<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

$featured_products = getProducts(null, true);
$categories = getCategories();
?>

<?php include 'includes/header.php'; ?>

<!-- Hero Section -->
<section class="hero-section text-center">
    <div class="container">
        <h1 class="display-4 fw-bold">Beautiful Flowers & Handcrafted Gifts</h1>
        <p class="lead">Spread love and happiness with our exquisite floral arrangements</p>
        <a href="products.php" class="btn btn-light btn-lg mt-3">Shop Now</a>
    </div>
</section>

<!-- Featured Products -->
<section class="py-5">
    <div class="container">
        <h2 class="text-center mb-5">Featured Products</h2>
        <div class="row">
            <?php foreach ($featured_products as $product): ?>
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="card product-card h-100">
                        <img src="assets/images/products/<?php echo $product['image']; ?>" class="card-img-top"
                            alt="<?php echo $product['name']; ?>" style="height: 200px; object-fit: cover;">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo $product['name']; ?></h5>
                            <p class="card-text">$<?php echo $product['price']; ?></p>
                            <a href="product-detail.php?id=<?php echo $product['id']; ?>"
                                class="btn btn-outline-success">View Details</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Categories -->
<section class="py-5 bg-light">
    <div class="container">
        <h2 class="text-center mb-5">Shop by Category</h2>
        <div class="row">
            <?php foreach ($categories as $category): ?>
                <div class="col-md-4 mb-4">
                    <div class="card category-card">
                        <img src="assets/images/categories/<?php echo $category['image']; ?>"
                            class="card-img-top category-img" alt="<?php echo $category['name']; ?>">
                        <div class="card-body text-center">
                            <h5 class="card-title"><?php echo $category['name']; ?></h5>
                            <a href="products.php?category=<?php echo $category['id']; ?>"
                                class="btn btn-success">Explore</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>