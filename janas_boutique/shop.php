<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'customer') {
    header("Location: index.php");
    exit();
}

// --- HELPER FUNCTION TO MATCH ITEM TO IMAGE ---
function getItemImage($itemName) {
    $name = strtolower($itemName);
    if (strpos($name, 'earring') !== false) return 'earrings.jpg';
    if (strpos($name, 'bag') !== false) return 'black_bag.jpg';
    if (strpos($name, 'boot') !== false) return 'boots.jpg';
    if (strpos($name, 'beige') !== false) return 'beige_shoes.jpg';
    if (strpos($name, 'loafer') !== false) return 'loafers.jpg';
    if (strpos($name, 'necklace') !== false) return 'gold_necklace.jpg';
    if (strpos($name, 'legging') !== false) return 'leggings.jpg';
    if (strpos($name, 'pant') !== false) return 'pants.jpg';
    if (strpos($name, 'short') !== false) return 'shorts.jpg';
    if (strpos($name, 'dress') !== false) return 'summer_dress.jpg';
    if (strpos($name, 'shirt') !== false) return 'tshirt.jpg';
    if (strpos($name, 'heel') !== false) return 'heels.jpg';
    if (strpos($name, 'heel') !== false) return 'bracelet.jpg';
    return 'https://via.placeholder.com/250x250?text=No+Image'; 
}

$message = "";

// Handle Direct Checkout (Buy Now)
if (isset($_POST['checkout'])) {
    $itemNO = $_POST['itemNO'];
    $qty = (int)$_POST['qty']; 
    $custID = $_SESSION['user_id'];
    $adminID = 1; // Assuming Admin ID 1 is the default manager

    $stmt = $conn->prepare("CALL txn_process_order(?, ?, ?, ?)");
    $stmt->bind_param("iiii", $custID, $itemNO, $adminID, $qty);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result) {
        $row = $result->fetch_assoc();
        if (strpos($row['Message'], 'Successful') !== false) {
            $message = "<div class='alert success'>" . $row['Message'] . "</div>";
        } else {
            $message = "<div class='alert error'>" . $row['Message'] . "</div>";
        }
    }
    $conn->next_result(); 
}

// Category Filtering
$category_filter = isset($_GET['category']) ? $_GET['category'] : 'All';

if ($category_filter == 'All') {
    $items = $conn->query("SELECT itemNO, description, price, category, fn_get_item_stock(itemNO) as stock FROM item");
} else {
    $stmt = $conn->prepare("SELECT itemNO, description, price, category, fn_get_item_stock(itemNO) as stock FROM item WHERE category = ?");
    $stmt->bind_param("s", $category_filter);
    $stmt->execute();
    $items = $stmt->get_result();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Jana's Boutique - Shop</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600&family=Poppins:wght@300;400;500&display=swap');

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Poppins', sans-serif; background-color: #FDF8EE; color: #333; }
        
        /* Navbar */
        .navbar { display: flex; justify-content: space-between; align-items: center; padding: 20px 50px; background-color: #FDEBD0; }
        .logo { font-family: 'Playfair Display', serif; font-size: 24px; font-weight: bold; letter-spacing: 2px; cursor: pointer; text-decoration: none; color: #333;}
        .nav-links { display: flex; gap: 30px; font-size: 14px; font-weight: 500; }
        .nav-links a { text-decoration: none; color: #333; text-transform: uppercase; padding-bottom: 5px; }
        .nav-links a:hover, .nav-links a.active { border-bottom: 2px solid #333; }
        .icons { display: flex; gap: 15px; align-items: center; cursor: pointer; font-size: 20px; }
        .logout { text-decoration: none; color: #d9534f; font-size: 14px; font-weight: bold; margin-left: 15px;}

        /* Product Grid */
        .container { padding: 40px 50px; }
        .alert { padding: 15px; margin-bottom: 20px; border-radius: 5px; text-align: center; }
        .success { background: #dff0d8; color: #3c763d; }
        .error { background: #f2dede; color: #a94442; }

        .section-title { font-family: 'Playfair Display', serif; font-size: 28px; margin-bottom: 20px; text-align: center; }

        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 30px; }
        .card { background: transparent; text-align: center; }
        .product-img { background: #eee; height: 250px; width: 100%; object-fit: cover; border-radius: 5px; margin-bottom: 15px; }
        .card h3 { font-size: 16px; font-weight: 500; margin-bottom: 5px; }
        .price { font-weight: bold; margin-bottom: 10px; }
        .buy-btn { background: #000; color: #fff; border: none; padding: 10px 30px; border-radius: 20px; cursor: pointer; font-size: 14px; transition: 0.3s; }
        .buy-btn:hover { background: #333; }
        .buy-btn:disabled { background: #ccc; cursor: not-allowed; }

        /* Product Details Overlay */
        .overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); display: none; justify-content: center; align-items: center; z-index: 100; }
        .details-box { background: #A39D95; display: flex; gap: 20px; max-width: 700px; width: 100%; padding: 30px; border-radius: 10px; position: relative; }
        .details-img { width: 50%; height: 300px; object-fit: cover; border-radius: 5px; background: #eee; }
        .details-info { width: 50%; color: #333; display: flex; flex-direction: column; justify-content: center; }
        .details-info h2 { font-size: 20px; margin-bottom: 5px; }
        .details-info .price { font-size: 18px; margin-bottom: 20px; }
        .size-btn { background: #fff; border: 1px solid #ccc; padding: 5px 15px; margin-right: 5px; margin-bottom: 10px; cursor: pointer; border-radius: 3px; }
        .size-btn.active { background: #000; color: #fff; }
        .qty-control { display: flex; align-items: center; gap: 10px; margin-bottom: 20px; }
        .qty-control button { background: #fff; border: none; width: 30px; height: 30px; cursor: pointer; font-size: 18px; font-weight: bold; border-radius: 3px;}
        .qty-control input { width: 40px; text-align: center; border: none; background: transparent; font-size: 16px; font-weight: bold; }
        .checkout-btn { background: #000; color: #fff; border: none; padding: 12px 30px; cursor: pointer; width: 100%; border-radius: 3px; font-size: 16px; }
        .close-btn { position: absolute; top: -30px; right: 0px; font-size: 30px; color: #fff; cursor: pointer; text-decoration: none;}
    </style>
</head>
<body>

    <!-- Navbar -->
    <div class="navbar">
        <a href="shop.php" class="logo">JANA'S BOUTIQUE</a>
        <div class="nav-links">
            <a href="shop.php?category=All" class="<?= ($category_filter == 'All') ? 'active' : '' ?>">All</a>
            <a href="shop.php?category=Tops" class="<?= ($category_filter == 'Tops') ? 'active' : '' ?>">Tops</a>
            <a href="shop.php?category=Bottoms" class="<?= ($category_filter == 'Bottoms') ? 'active' : '' ?>">Bottoms</a>
            <a href="shop.php?category=Shoes" class="<?= ($category_filter == 'Shoes') ? 'active' : '' ?>">Shoes</a>
            <a href="shop.php?category=Accessories" class="<?= ($category_filter == 'Accessories') ? 'active' : '' ?>">Accessories</a>
        </div>
        <div class="icons">
            👤 
            <a href="logout.php" class="logout">Logout</a>
        </div>
    </div>

    <!-- Product Grid -->
    <div class="container">
        <?= $message ?>
        
        <h2 class="section-title"><?= ($category_filter == 'All') ? 'All Products' : htmlspecialchars($category_filter) ?></h2>

        <div class="grid">
            <?php if ($items->num_rows > 0): ?>
                <?php while($row = $items->fetch_assoc()): ?>
                    <?php $imgName = getItemImage($row['description']); ?>
                    <div class="card">
                        <img src="images/<?= $imgName ?>" alt="<?= htmlspecialchars($row['description']) ?>" class="product-img">
                        
                        <h3><?= htmlspecialchars($row['description']) ?></h3>
                        <p class="price">₱<?= htmlspecialchars($row['price']) ?></p>
                        
                        <input type="hidden" id="item_name_<?= $row['itemNO'] ?>" value="<?= htmlspecialchars($row['description']) ?>">
                        <input type="hidden" id="item_price_<?= $row['itemNO'] ?>" value="<?= htmlspecialchars($row['price']) ?>">
                        <input type="hidden" id="item_img_<?= $row['itemNO'] ?>" value="<?= $imgName ?>">
                        
                        <button class="buy-btn" onclick="openDetails(<?= $row['itemNO'] ?>)" <?= ($row['stock'] <= 0) ? 'disabled' : '' ?>>
                            <?= ($row['stock'] <= 0) ? 'Out of Stock' : 'Buy Now' ?>
                        </button>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="grid-column: 1/-1; text-align: center; color: #777;">No items found in this category.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Product Details Overlay -->
    <div class="overlay" id="detailsOverlay">
        <div class="details-box">
            <a href="#" class="close-btn" onclick="closeModal()">×</a>
            
            <img id="modalItemImg" src="" class="details-img">
            
            <div class="details-info">
                <h2 id="modalItemName">Item Name</h2>
                <p class="price" id="modalItemPrice">₱0</p>
                
                <p style="margin-bottom:10px; font-size:14px;">Size</p>
                <div>
                    <button type="button" class="size-btn active" onclick="selectSize(this)">Small</button>
                    <button type="button" class="size-btn" onclick="selectSize(this)">Medium</button>
                    <button type="button" class="size-btn" onclick="selectSize(this)">Large</button>
                </div>

                <p style="margin:20px 0 10px 0; font-size:14px;">Quantity</p>
                <div class="qty-control">
                    <button type="button" onclick="changeQty(-1)">-</button>
                    <input type="text" id="modalQty" value="1" readonly>
                    <button type="button" onclick="changeQty(1)">+</button>
                </div>

                <!-- Submit Form directly to process the Transaction -->
                <form method="POST">
                    <input type="hidden" name="itemNO" id="modalItemNo" value="">
                    <input type="hidden" name="qty" id="modalQtyInput" value="1">
                    <button type="submit" name="checkout" class="checkout-btn">Place Order</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        function openDetails(id) {
            let name = document.getElementById('item_name_' + id).value;
            let price = document.getElementById('item_price_' + id).value;
            let img = document.getElementById('item_img_' + id).value;
            
            document.getElementById('modalItemName').innerText = name;
            document.getElementById('modalItemPrice').innerText = '₱' + price;
            document.getElementById('modalItemImg').src = 'images/' + img;
            document.getElementById('modalItemNo').value = id;
            document.getElementById('modalQty').value = 1;
            document.getElementById('modalQtyInput').value = 1;
            
            document.getElementById('detailsOverlay').style.display = 'flex';
        }

        function closeModal() { 
            document.getElementById('detailsOverlay').style.display = 'none'; 
        }

        function selectSize(btn) {
            let btns = document.querySelectorAll('.size-btn');
            btns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
        }

        function changeQty(amount) {
            let qtyInput = document.getElementById('modalQty');
            let qtyHidden = document.getElementById('modalQtyInput');
            let currentQty = parseInt(qtyInput.value);
            let newQty = currentQty + amount;
            if (newQty >= 1) {
                qtyInput.value = newQty;
                qtyHidden.value = newQty;
            }
        }
    </script>
</body>
</html>