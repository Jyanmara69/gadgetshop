<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

require_once 'config/database.php';

// Handle product addition
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_product'])) {
    $name = $_POST['name'] ?? '';
    $description = $_POST['description'] ?? '';
    $category = $_POST['category'] ?? '';
    $brand = $_POST['brand'] ?? '';
    $price = $_POST['price'] ?? '';
    $discount_price = $_POST['discount_price'] ?? '';
    $stock = $_POST['stock'] ?? '';
    $image_url = $_POST['image_url'] ?? '';

    // Validate required fields
    if (empty($name) || empty($price) || empty($category)) {
        $error = "Please fill in all required fields (Name, Price, Category)";
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO products (name, description, category, brand, price, discount_price, stock, image_url) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $name,
                $description,
                $category,
                $brand,
                $price,
                !empty($discount_price) ? $discount_price : null,
                !empty($stock) ? $stock : 0,
                $image_url
            ]);
            
            $success = "Product added successfully!";
            
            // Clear form
            $_POST = array();
            
        } catch (PDOException $e) {
            $error = "Error adding product: " . $e->getMessage();
        }
    }
}

// Handle product deletion
if (isset($_GET['delete'])) {
    $product_id = $_GET['delete'];
    
    try {
        // Check if product exists in any orders
        $check_stmt = $pdo->prepare("
            SELECT COUNT(*) as count FROM order_items WHERE product_id = ?
        ");
        $check_stmt->execute([$product_id]);
        $in_orders = $check_stmt->fetch()['count'];
        
        if ($in_orders > 0) {
            $error = "Cannot delete product that is part of existing orders";
        } else {
            $delete_stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            $delete_stmt->execute([$product_id]);
            $success = "Product deleted successfully!";
        }
    } catch (PDOException $e) {
        $error = "Error deleting product: " . $e->getMessage();
    }
}

// Handle product update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_product'])) {
    $product_id = $_POST['product_id'] ?? '';
    $name = $_POST['name'] ?? '';
    $description = $_POST['description'] ?? '';
    $category = $_POST['category'] ?? '';
    $brand = $_POST['brand'] ?? '';
    $price = $_POST['price'] ?? '';
    $discount_price = $_POST['discount_price'] ?? '';
    $stock = $_POST['stock'] ?? '';
    $image_url = $_POST['image_url'] ?? '';

    if (empty($name) || empty($price) || empty($category)) {
        $error = "Please fill in all required fields";
    } else {
        try {
            $stmt = $pdo->prepare("
                UPDATE products SET 
                name = ?, description = ?, category = ?, brand = ?, 
                price = ?, discount_price = ?, stock = ?, image_url = ?
                WHERE id = ?
            ");
            
            $stmt->execute([
                $name,
                $description,
                $category,
                $brand,
                $price,
                !empty($discount_price) ? $discount_price : null,
                $stock,
                $image_url,
                $product_id
            ]);
            
            $success = "Product updated successfully!";
            
        } catch (PDOException $e) {
            $error = "Error updating product: " . $e->getMessage();
        }
    }
}

// Get all products
$products = $pdo->query("
    SELECT * FROM products")->fetchAll();

// Get unique categories and brands for filters
$categories = $pdo->query("SELECT DISTINCT category FROM products WHERE category IS NOT NULL")->fetchAll();
$brands = $pdo->query("SELECT DISTINCT brand FROM products WHERE brand IS NOT NULL")->fetchAll();

// Get product for editing
$edit_product = null;
if (isset($_GET['edit'])) {
    $product_id = $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $edit_product = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Manage Products</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
            color: #333;
        }

        .admin-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Header */
        .admin-header {
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            color: white;
            padding: 25px 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .admin-header h1 {
            font-size: 32px;
            margin-bottom: 10px;
        }

        .admin-header p {
            opacity: 0.9;
        }

        .header-actions {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        /* Navigation */
        .admin-nav {
            background: white;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        .admin-nav-links {
            display: flex;
            gap: 10px;
            list-style: none;
            justify-content: center;
            flex-wrap: wrap;
        }

        .admin-nav-links a {
            color: #2c3e50;
            text-decoration: none;
            padding: 12px 25px;
            border-radius: 8px;
            background: #f8f9fa;
            transition: all 0.3s;
            font-weight: 500;
            min-width: 120px;
            text-align: center;
        }

        .admin-nav-links a:hover {
            background: #3498db;
            color: white;
        }

        .admin-nav-links a.active {
            background: #3498db;
            color: white;
            box-shadow: 0 4px 12px rgba(52, 152, 219, 0.3);
        }

        /* Alerts */
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .alert.error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }

        .alert.success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }

        /* Main Content */
        .admin-main {
            display: grid;
            grid-template-columns: 1fr 1.5fr;
            gap: 30px;
        }

        @media (max-width: 1024px) {
            .admin-main {
                grid-template-columns: 1fr;
            }
        }

        /* Product Form */
        .product-form-container {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        }

        .form-title {
            font-size: 22px;
            color: #2c3e50;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f8f9fa;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #2c3e50;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e6ed;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #3498db;
        }

        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }

        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: #3498db;
            color: white;
        }

        .btn-primary:hover {
            background: #2980b9;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #545b62;
        }

        .btn-danger {
            background: #e74c3c;
            color: white;
        }

        .btn-danger:hover {
            background: #c0392b;
        }

        /* Products List */
        .products-container {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f8f9fa;
        }

        .section-header h2 {
            font-size: 22px;
            color: #2c3e50;
        }

        .products-count {
            background: #3498db;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
        }

        /* Products Table */
        .products-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .products-table th {
            text-align: left;
            padding: 15px;
            background: #f8f9fa;
            color: #2c3e50;
            font-weight: 600;
            border-bottom: 2px solid #e0e6ed;
        }

        .products-table td {
            padding: 15px;
            border-bottom: 1px solid #e0e6ed;
            vertical-align: top;
        }

        .product-image {
            width: 80px;
            height: 80px;
            background: linear-gradient(45deg, #e0e6ed, #f5f7fa);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: #7f8c8d;
        }

        .product-info {
            min-width: 200px;
        }

        .product-name {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .product-category {
            color: #7f8c8d;
            font-size: 14px;
            margin-bottom: 5px;
        }

        .product-brand {
            color: #3498db;
            font-size: 14px;
            font-weight: 500;
        }

        .price {
            font-weight: 600;
            color: #2c3e50;
        }

        .original-price {
            text-decoration: line-through;
            color: #95a5a6;
            font-size: 14px;
            margin-right: 8px;
        }

        .current-price {
            color: #27ae60;
            font-size: 16px;
        }

        .stock {
            font-weight: 500;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 14px;
            display: inline-block;
        }

        .stock.in-stock {
            background: #d4edda;
            color: #155724;
        }

        .stock.out-of-stock {
            background: #f8d7da;
            color: #721c24;
        }

        .stock.low-stock {
            background: #fff3cd;
            color: #856404;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
        }

        .btn-sm {
            padding: 8px 15px;
            font-size: 14px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #7f8c8d;
        }

        .empty-state i {
            font-size: 60px;
            margin-bottom: 20px;
            color: #ddd;
            display: block;
        }

        .empty-state p {
            font-size: 18px;
            margin-bottom: 20px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .admin-header {
                flex-direction: column;
                text-align: center;
                gap: 20px;
            }
            
            .admin-nav-links {
                flex-direction: column;
                gap: 8px;
            }
            
            .admin-nav-links a {
                width: 100%;
                min-width: auto;
            }
            
            .products-table {
                display: block;
                overflow-x: auto;
            }
            
            .action-buttons {
                flex-direction: column;
                gap: 5px;
            }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Header -->
        <div class="admin-header">
            <div>
                <h1>Admin Panel</h1>
                <p>Manage Products</p>
            </div>
            <div class="header-actions">
                <span>Welcome, <?php echo $_SESSION['admin_username']; ?></span>
                <a href="admin_logout.php" class="btn btn-danger btn-sm">Logout</a>
            </div>
        </div>

        <!-- Navigation -->
        <nav class="admin-nav">
            <ul class="admin-nav-links">
                <li><a href="admin_dashboard.php">Dashboard</a></li>
                <li><a href="admin_products.php" class="active">Products</a></li>
                <li><a href="admin_orders.php">Orders</a></li>
                <li><a href="admin_users.php">Users</a></li>
            </ul>
        </nav>

        <?php if($error): ?>
            <div class="alert error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if($success): ?>
            <div class="alert success"><?php echo $success; ?></div>
        <?php endif; ?>

        <div class="admin-main">
            <!-- Add/Edit Product Form -->
            <div class="product-form-container">
                <h2 class="form-title">
                    <?php echo $edit_product ? 'Edit Product' : 'Add New Product'; ?>
                </h2>
                
                <form method="POST" action="">
                    <?php if($edit_product): ?>
                        <input type="hidden" name="product_id" value="<?php echo $edit_product['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label for="name">Product Name *</label>
                        <input type="text" id="name" name="name" required 
                               value="<?php echo $edit_product ? $edit_product['name'] : ($_POST['name'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description"><?php 
                            echo $edit_product ? $edit_product['description'] : ($_POST['description'] ?? '');
                        ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="category">Category *</label>
                        <select id="category" name="category" required>
                            <option value="">Select Category</option>
                            <option value="Smartphones" <?php echo ($edit_product['category'] ?? '') == 'Smartphones' ? 'selected' : ''; ?>>Smartphones</option>
                            <option value="Laptops" <?php echo ($edit_product['category'] ?? '') == 'Laptops' ? 'selected' : ''; ?>>Laptops</option>
                            <option value="Tablets" <?php echo ($edit_product['category'] ?? '') == 'Tablets' ? 'selected' : ''; ?>>Tablets</option>
                            <option value="Smart Watches" <?php echo ($edit_product['category'] ?? '') == 'Smart Watches' ? 'selected' : ''; ?>>Smart Watches</option>
                            <option value="Headphones" <?php echo ($edit_product['category'] ?? '') == 'Headphones' ? 'selected' : ''; ?>>Headphones</option>
                            <option value="Cameras" <?php echo ($edit_product['category'] ?? '') == 'Cameras' ? 'selected' : ''; ?>>Cameras</option>
                            <option value="Gaming" <?php echo ($edit_product['category'] ?? '') == 'Gaming' ? 'selected' : ''; ?>>Gaming</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="brand">Brand</label>
                        <input type="text" id="brand" name="brand" 
                               value="<?php echo $edit_product ? $edit_product['brand'] : ($_POST['brand'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="price">Price (Rs.) *</label>
                        <input type="number" id="price" name="price" step="0.01" min="0" required 
                               value="<?php echo $edit_product ? $edit_product['price'] : ($_POST['price'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="discount_price">Discount Price ($)</label>
                        <input type="number" id="discount_price" name="discount_price" step="0.01" min="0"
                               value="<?php echo $edit_product ? $edit_product['discount_price'] : ($_POST['discount_price'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="stock">Stock Quantity</label>
                        <input type="number" id="stock" name="stock" min="0" 
                               value="<?php echo $edit_product ? $edit_product['stock'] : ($_POST['stock'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="image_url">Image URL</label>
                        <input type="text" id="image_url" name="image_url" 
                               value="<?php echo $edit_product ? $edit_product['image_url'] : ($_POST['image_url'] ?? ''); ?>"
                               placeholder="https://example.com/image.jpg">
                    </div>
                    
                    <div class="form-group">
                        <?php if($edit_product): ?>
                            <button type="submit" name="update_product" class="btn btn-primary">
                                <i class="fas fa-save"></i> Update Product
                            </button>
                            <a href="admin_products.php" class="btn btn-secondary">Cancel</a>
                        <?php else: ?>
                            <button type="submit" name="add_product" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Add Product
                            </button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Products List -->
            <div class="products-container">
                <div class="section-header">
                    <h2>All Products</h2>
                    <span class="products-count"><?php echo count($products); ?> Products</span>
                </div>
                
                <?php if(empty($products)): ?>
                    <div class="empty-state">
                        <i class="fas fa-box-open"></i>
                        <p>No products found</p>
                        <p>Add your first product using the form</p>
                    </div>
                <?php else: ?>
                    <table class="products-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($products as $product): ?>
                            <tr>
                                <td>
                                    <div style="display: flex; gap: 15px; align-items: center;">
                                        <div class="product-image">
                                            <?php 
                                            $icons = [
                                                'Smartphones' => '📱',
                                                'Laptops' => '💻',
                                                'Tablets' => '📱',
                                                'Smart Watches' => '⌚',
                                                'Headphones' => '🎧',
                                                'Cameras' => '📷',
                                                'Gaming' => '🎮'
                                            ];
                                            echo $icons[$product['category']] ?? '📦';
                                            ?>
                                        </div>
                                        <div class="product-info">
                                            <div class="product-name"><?php echo htmlspecialchars($product['name']); ?></div>
                                            <div class="product-category"><?php echo htmlspecialchars($product['category']); ?></div>
                                            <div class="product-brand"><?php echo htmlspecialchars($product['brand']); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="price">
                                        <?php if($product['discount_price']): ?>
                                            <span class="original-price">$<?php echo number_format($product['price'], 2); ?></span>
                                            <span class="current-price">$<?php echo number_format($product['discount_price'], 2); ?></span>
                                        <?php else: ?>
                                            <span class="current-price">$<?php echo number_format($product['price'], 2); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <?php
                                    $stock_class = 'in-stock';
                                    if($product['stock'] == 0) {
                                        $stock_class = 'out-of-stock';
                                    } elseif($product['stock'] < 10) {
                                        $stock_class = 'low-stock';
                                    }
                                    ?>
                                    <span class="stock <?php echo $stock_class; ?>">
                                        <?php echo $product['stock']; ?> units
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="admin_products.php?edit=<?php echo $product['id']; ?>" 
                                           class="btn btn-primary btn-sm">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        <a href="admin_products.php?delete=<?php echo $product['id']; ?>" 
                                           class="btn btn-danger btn-sm"
                                           onclick="return confirm('Are you sure you want to delete this product?')">
                                            <i class="fas fa-trash"></i> Delete
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // Stock status indicator
        document.addEventListener('DOMContentLoaded', function() {
            const stockElements = document.querySelectorAll('.stock');
            stockElements.forEach(element => {
                const stockText = element.textContent;
                const stockValue = parseInt(stockText);
                
                if(stockValue === 0) {
                    element.classList.add('out-of-stock');
                } else if(stockValue < 10) {
                    element.classList.add('low-stock');
                } else {
                    element.classList.add('in-stock');
                }
            });
            
            // Confirm before delete
            const deleteLinks = document.querySelectorAll('a[href*="delete"]');
            deleteLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    if(!confirm('Are you sure you want to delete this product?')) {
                        e.preventDefault();
                    }
                });
            });
        });
    </script>
</body>
</html>