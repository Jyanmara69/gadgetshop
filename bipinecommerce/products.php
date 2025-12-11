<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get filter parameters
$category = $_GET['category'] ?? null;
$min_price = $_GET['min_price'] ?? null;
$max_price = $_GET['max_price'] ?? null;
$brand = $_GET['brand'] ?? null;

// Get products with filters
$products = getProducts($category, $min_price, $max_price, $brand);

// Get unique brands and categories for filters
$stmt = $pdo->query("SELECT DISTINCT brand FROM products WHERE brand IS NOT NULL");
$brands = $stmt->fetchAll(PDO::FETCH_COLUMN);

$stmt = $pdo->query("SELECT DISTINCT category FROM products WHERE category IS NOT NULL");
$categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GadgetShop - Products</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <div class="dashboard-container">
        <header class="dashboard-header">
            <h1>GadgetShop</h1>
            <nav>
                <ul>
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="products.php" class="active">Products</a></li>
                    <li><a href="cart.php">Cart</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </nav>
        </header>
        
        <main class="products-main">
            <aside class="filters">
                <h2>Filters</h2>
                <form method="GET" action="">
                    <div class="filter-group">
                        <label>Category</label>
                        <select name="category">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat; ?>" <?php echo $category == $cat ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label>Brand</label>
                        <select name="brand">
                            <option value="">All Brands</option>
                            <?php foreach ($brands as $br): ?>
                                <option value="<?php echo $br; ?>" <?php echo $brand == $br ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($br); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label>Price Range</label>
                        <div class="price-range">
                            <input type="number" name="min_price" placeholder="Min" value="<?php echo $min_price; ?>">
                            <span>to</span>
                            <input type="number" name="max_price" placeholder="Max" value="<?php echo $max_price; ?>">
                        </div>
                    </div>
                    
                    <button type="submit" class="btn">Apply Filters</button>
                    <a href="products.php" class="btn btn-secondary">Clear Filters</a>
                </form>
            </aside>
            
            <section class="products-grid">
                <h2>Products (<?php echo count($products); ?>)</h2>
                
                <?php if (empty($products)): ?>
                    <p class="no-products">No products found matching your criteria.</p>
                <?php else: ?>
                    <div class="grid">
                        <?php foreach ($products as $product): ?>
                            <div class="product-card">
                                <div class="product-image">
                                    <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                                </div>
                                <div class="product-info">
                                    <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                                    <p class="category"><?php echo htmlspecialchars($product['category']); ?></p>
                                    <p class="brand"><?php echo htmlspecialchars($product['brand']); ?></p>
                                    
                                    <div class="price">
                                        <?php if ($product['discount_price']): ?>
                                            <span class="original-price">Rs.<?php echo number_format($product['price'], 2); ?></span>
                                            <span class="discount-price">Rs.<?php echo number_format($product['discount_price'], 2); ?></span>
                                        <?php else: ?>
                                            <span class="current-price">Rs.<?php echo number_format($product['price'], 2); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <p class="stock">Stock: <?php echo $product['stock']; ?> items</p>
                                    
                                    <form method="POST" action="cart.php">
                                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                        <input type="number" name="quantity" value="1" min="1" max="<?php echo $product['stock']; ?>">
                                        <button type="submit" class="btn btn-add">Add to Cart</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </main>
    </div>
</body>
</html>