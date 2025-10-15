<?php
include 'header.php'; 

// --- Database Connection ---
$conn = new mysqli("localhost", "root", "", "addproduct");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// --- Fetch Products from Database ---
$products = [];
$result = $conn->query("SELECT * FROM products WHERE stock > 0 ORDER BY category, name");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}
$conn->close();
?>

<style>
    body { background-color: #fff; }
    .container { max-width: 1140px; margin: 0 auto; padding: 0 20px; }
    .section-title { font-family: 'Playfair Display', serif; text-align: center; font-size: 2.8rem; color: #1F1F1F; margin-bottom: 1rem; }
    .section-subtitle { text-align: center; max-width: 650px; margin: 0 auto 3.5rem auto; color: #666; font-size: 1.1rem; }
    .menu-page-section { padding-top: 4rem; padding-bottom: 6rem; }
    .menu-filters { display: flex; flex-wrap: wrap; justify-content: center; gap: 1rem; margin-bottom: 3rem; }
    .filter-btn { font-family: 'Lato', sans-serif; background-color: #f0f0f0; color: #555; border: none; padding: 10px 25px; border-radius: 50px; cursor: pointer; font-weight: bold; font-size: 0.95rem; transition: all 0.3s ease; text-decoration: none; }
    .filter-btn:hover { background-color: #ddd; }
    .filter-btn.active { background-color: #B95A4B; color: #fff; box-shadow: 0 4px 10px rgba(185, 90, 75, 0.3); }
    .menu-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 2rem; }
    .menu-item-card { background-color: #fff; border-radius: 16px; overflow: hidden; box-shadow: 0 5px 20px rgba(0,0,0,0.1); transition: transform 0.3s ease; display: flex; flex-direction: column; height: 400px; cursor: pointer; }
    .menu-item-card:hover { transform: translateY(-8px); }
    .card-img-wrapper { width: 100%; height: 70%; overflow: hidden; position: relative; background-color: #f0f0f0; }
    .card-img-wrapper img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.4s ease; }
    .menu-item-card:hover .card-img-wrapper img { transform: scale(1.05); }
    .card-info-overlay { background-color: #2b3542; color: #fff; padding: 1rem 1.5rem; height: 30%; display: flex; flex-direction: column; justify-content: center; position: relative; }
    .card-info-overlay h3 { font-family: 'Playfair Display', serif; color: #fff; font-size: 1.4rem; margin-bottom: 0.5rem; line-height: 1.2; }
    .card-info-overlay .price { font-size: 1.1rem; color: #FFC94A; font-weight: bold; }
    .cart-btn { position: absolute; bottom: 1rem; right: 1.5rem; background-color: #B95A4B; color: #fff; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; text-decoration: none; font-size: 1rem; transition: background-color 0.3s ease, transform 0.3s ease; z-index: 3; border: none; cursor: pointer; }
    .cart-btn:hover { background-color: #a14436; transform: scale(1.1); }
</style>

<main>
    <section class="menu-page-section">
        <div class="container">
            <h2 class="section-title">Our Menu</h2>
            <p class="section-subtitle">Discover our carefully curated selection of artisanal coffee, fresh food, and delicious treats.</p>
            
            <div class="menu-filters">
                <button class="filter-btn active" data-filter="all">All</button>
                <button class="filter-btn" data-filter="burger">Burger</button>
                <button class="filter-btn" data-filter="pizza">Pizza</button>
                <button class="filter-btn" data-filter="pasta">Pasta</button>
                <button class="filter-btn" data-filter="coffee">Coffee</button>
                <button class="filter-btn" data-filter="dessert">Dessert</button>
            </div>

            <div class="menu-grid">
                <?php
                    foreach ($products as $product) {
                        $product_data = htmlspecialchars(json_encode($product), ENT_QUOTES, 'UTF-8');

                        $onclick_action = isset($_SESSION['user_id'])
                            ? "viewProduct(" . $product_data . ")"
                            : "document.getElementById('loginModal').style.display='flex'";
                        
                        echo '
                        <div class="menu-item-card" data-category="'. htmlspecialchars($product['category']) .'" onclick="'. $onclick_action .'">
                            <div class="card-img-wrapper">
                                <img src="' . htmlspecialchars($product['image']) . '" alt="' . htmlspecialchars($product['name']) . '">
                            </div>
                            <div class="card-info-overlay">
                                <h3>' . htmlspecialchars($product['name']) . '</h3>
                                <p class="price">₱' . number_format($product['price'], 2) . '</p>
                                <button class="cart-btn"><i class="fas fa-shopping-cart"></i></button>
                            </div>
                        </div>';
                    }
                ?>
            </div>
        </div>
    </section>
</main>

<script>
    function viewProduct(productData) {
      localStorage.setItem('selectedProduct', JSON.stringify(productData));
      window.location.href = 'quantity.php';
    }

    document.addEventListener("DOMContentLoaded", function() {
        const navLinks = document.querySelectorAll('.nav-link');
        navLinks.forEach(link => {
            link.classList.remove('active'); // Remove active from all
            if (link.getAttribute('href') === 'product.php') {
                link.classList.add('active'); // Add active to the current page link
            }
        });

        const filterButtons = document.querySelectorAll('.filter-btn');
        const menuItems = document.querySelectorAll('.menu-item-card');

        filterButtons.forEach(button => {
            button.addEventListener('click', () => {
                filterButtons.forEach(btn => btn.classList.remove('active'));
                button.classList.add('active');

                const filterValue = button.getAttribute('data-filter');

                menuItems.forEach(item => {
                    if (filterValue === 'all' || item.getAttribute('data-category') === filterValue) {
                        item.style.display = 'flex';
                    } else {
                        item.style.display = 'none';
                    }
                });
            });
        });
    });
</script>

</body>
</html>