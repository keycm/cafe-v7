<?php
include 'session_check.php';

// --- Database Connection ---
$conn = new mysqli("localhost", "root", "", "addproduct");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// --- Dynamic Metrics ---
$total_orders_result = $conn->query("SELECT COUNT(*) as count FROM cart");
$total_orders = $total_orders_result->fetch_assoc()['count'];

$total_delivered_result = $conn->query("SELECT COUNT(*) as count FROM cart WHERE status = 'Completed'");
$total_delivered = $total_delivered_result->fetch_assoc()['count'];

$total_revenue_result = $conn->query("SELECT SUM(total) as sum FROM cart WHERE status = 'Completed'");
$total_revenue = $total_revenue_result->fetch_assoc()['sum'];

$total_canceled_result = $conn->query("SELECT COUNT(*) as count FROM cart WHERE status = 'Cancelled'");
$total_canceled = $total_canceled_result->fetch_assoc()['count'];

// --- Fetch All Orders ---
$all_orders_result = $conn->query("SELECT * FROM cart ORDER BY id DESC");
$all_orders = [];
while ($row = $all_orders_result->fetch_assoc()) {
    $all_orders[] = $row;
}

// --- Fetch Latest Order for Details View ---
$latest_order_result = $conn->query("SELECT * FROM cart ORDER BY id DESC LIMIT 1");
$latest_order = $latest_order_result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Dashboard - Saplot de Manila</title>
  <link rel="stylesheet" href="CSS/admin.css"/> 
  <link href='https://fonts.googleapis.com/css?family=Poppins' rel='stylesheet'>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <style>
    :root {
        --primary-color: #556ee6;
        --background-color: #f8f8fb;
        --card-background: #ffffff;
        --text-color: #343a40;
        --subtle-text: #74788d;
        --border-color: #eff2f7;
        --green-accent: #34c38f;
        --red-accent: #f46a6a;
        --yellow-accent: #f1b44c;
    }
    .main-content { background-color: var(--background-color); padding: 25px; }
    .main-header { padding: 0; margin-bottom: 25px; border: none; }
    .main-header h1 { font-size: 1.5rem; font-weight: 600; color: var(--text-color); }
    .header-icons { display: flex; align-items: center; gap: 1.5rem; }
    .header-icons i { font-size: 1.2rem; color: var(--subtle-text); cursor: pointer; }
    .header-icons img { width: 40px; height: 40px; border-radius: 50%; cursor: pointer; }

    /* Metrics Cards */
    .dashboard-metrics { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; margin-bottom: 25px; }
    .metric { background: var(--card-background); padding: 25px; border-radius: 8px; box-shadow: 0 1px 2px rgba(0,0,0,0.05); }
    .metric-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; }
    .metric-header p { margin: 0; color: var(--subtle-text); font-weight: 500; }
    .metric-header .icon-wrapper { width: 44px; height: 44px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; }
    .metric-header .icon-orders { background-color: #e8f0fe; color: #556ee6; }
    .metric-header .icon-delivered { background-color: #eaf7f3; color: var(--green-accent); }
    .metric-header .icon-revenue { background-color: #fef8ec; color: var(--yellow-accent); }
    .metric-header .icon-canceled { background-color: #fdeeee; color: var(--red-accent); }
    .metric-body h3 { font-size: 1.8rem; margin: 0; color: var(--text-color); }
    .metric-body span { font-size: 0.9rem; }
    .metric-body .increase { color: var(--green-accent); }
    .metric-body .decrease { color: var(--red-accent); }
    
    /* Main Content Layout */
    .dashboard-main-content { display: grid; grid-template-columns: 3fr 2fr; gap: 25px; align-items: flex-start; }
    
    /* All Orders Column */
    .all-orders-card { background: var(--card-background); border-radius: 8px; padding: 25px; }
    .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
    .card-header h2 { font-size: 1.1rem; font-weight: 600; margin: 0; }
    .filters-btn { background: #f8f8fb; border: 1px solid var(--border-color); padding: 6px 12px; border-radius: 6px; cursor: pointer; }
    .search-bar { position: relative; margin-bottom: 20px; }
    .search-bar i { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: var(--subtle-text); }
    .search-bar input { width: 100%; padding: 10px 15px 10px 40px; border-radius: 6px; border: 1px solid var(--border-color); }
    .orders-list { max-height: 500px; overflow-y: auto; padding-right: 10px; }
    .order-card { border: 1px solid var(--border-color); padding: 15px; border-radius: 8px; margin-bottom: 15px; }
    .order-card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
    .order-id { font-weight: 600; }
    .status-tag { padding: 4px 8px; border-radius: 4px; font-size: 0.8rem; font-weight: 500; }
    .status-pending { background-color: #fef8ec; color: var(--yellow-accent); }
    .status-completed { background-color: #eaf7f3; color: var(--green-accent); }
    .status-cancelled { background-color: #fdeeee; color: var(--red-accent); }
    .customer-name { font-weight: 600; font-size: 1.1rem; }
    .order-time { font-size: 0.9rem; color: var(--subtle-text); }
    .order-items { font-size: 0.9rem; margin-top: 10px; }
    .order-footer { display: flex; align-items: center; margin-top: 15px; gap: 10px; color: var(--subtle-text); }
    .order-footer i { color: var(--primary-color); }
    
    /* Order Details Column */
    .order-details-card { background: var(--card-background); border-radius: 8px; padding: 25px; position: sticky; top: 20px; }
    .timeline { list-style: none; padding-left: 15px; }
    .timeline li { position: relative; padding: 10px 0 20px 25px; border-left: 2px solid var(--border-color); }
    .timeline li::before { content: ''; width: 12px; height: 12px; border-radius: 50%; background: var(--white); border: 2px solid var(--primary-color); position: absolute; left: -8px; top: 12px; }
    .timeline li:last-child { border-left: 2px solid transparent; }
    .timeline strong { display: block; }
    .timeline small { color: var(--subtle-text); }
    .bill-details { margin-top: 20px; }
    .bill-row { display: flex; justify-content: space-between; padding: 8px 0; font-size: 0.9rem; }
    .total-bill { border-top: 1px solid var(--border-color); margin-top: 10px; padding-top: 10px; font-weight: 600; font-size: 1rem; }

    @media (max-width: 1200px) { .dashboard-main-content { grid-template-columns: 1fr; } }
  </style>
</head>
<body>
  <div class="admin-container">
    <?php include 'admin_sidebar.php'; ?>
    <main class="main-content">
      <header class="main-header">
        <h1>Dashboard</h1>
        <div class="header-icons">
            <i class="fas fa-envelope"></i><i class="fas fa-bell"></i>
            <img src="logo.png" alt="Admin Profile">
        </div>
      </header>

      <section class="dashboard-metrics">
        <div class="metric"><div class="metric-header"><p>Total Orders</p><div class="icon-wrapper icon-orders"><i class="fas fa-box"></i></div></div><div class="metric-body"><h3><?php echo number_format($total_orders); ?></h3></div></div>
        <div class="metric"><div class="metric-header"><p>Total Delivered</p><div class="icon-wrapper icon-delivered"><i class="fas fa-truck-fast"></i></div></div><div class="metric-body"><h3><?php echo number_format($total_delivered); ?></h3></div></div>
        <div class="metric"><div class="metric-header"><p>Total Revenue</p><div class="icon-wrapper icon-revenue"><i class="fas fa-peso-sign"></i></div></div><div class="metric-body"><h3><?php echo number_format($total_revenue, 2); ?></h3></div></div>
        <div class="metric"><div class="metric-header"><p>Total Canceled</p><div class="icon-wrapper icon-canceled"><i class="fas fa-ban"></i></div></div><div class="metric-body"><h3><?php echo number_format($total_canceled); ?></h3></div></div>
      </section>  

      <div class="dashboard-main-content">
        <div class="all-orders-card">
            <div class="card-header">
                <h2>All Orders</h2>
                <button class="filters-btn"><i class="fas fa-filter"></i> Filters</button>
            </div>
            <div class="search-bar">
                <i class="fas fa-search"></i>
                <input type="text" placeholder="Search Order ID...">
            </div>
            <div class="orders-list">
                <?php foreach ($all_orders as $order): 
                    $cart_items = json_decode($order['cart'], true);
                    $status_class = strtolower($order['status']);
                ?>
                <div class="order-card">
                    <div class="order-card-header">
                        <span class="order-id">Order ID #<?php echo $order['id']; ?></span>
                        <span class="status-tag status-<?php echo $status_class; ?>"><?php echo htmlspecialchars($order['status']); ?></span>
                    </div>
                    <p class="customer-name"><?php echo htmlspecialchars($order['fullname']); ?></p>
                    <p class="order-time"><?php echo date("h:iA | d M Y", strtotime($order['created_at'])); ?></p>
                    <div class="order-items">
                        <?php 
                            if ($cart_items && is_array($cart_items)) {
                                $item_names = [];
                                foreach($cart_items as $item) {
                                    $item_names[] = $item['quantity'] . ' x ' . $item['name'];
                                }
                                echo implode('<br>', $item_names);
                            }
                        ?>
                    </div>
                    <div class="order-footer">
                        <i class="fas fa-map-marker-alt"></i>
                        <span><?php echo htmlspecialchars($order['address']); ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="order-details-card">
            <?php if ($latest_order): 
                $latest_cart_items = json_decode($latest_order['cart'], true);
                $first_item_name = $latest_cart_items[0]['name'] ?? 'Order Item';
            ?>
            <div class="card-header">
                <h2>Order Details</h2>
            </div>
            <div class="order-card-header">
                <span class="order-id">Order ID #<?php echo $latest_order['id']; ?></span>
                <span class="status-tag status-<?php echo strtolower($latest_order['status']); ?>"><?php echo htmlspecialchars($latest_order['status']); ?></span>
            </div>
            <p class="customer-name"><?php echo htmlspecialchars($first_item_name); ?></p>
            <p class="order-time"><?php echo date("h:iA | d M Y", strtotime($latest_order['created_at'])); ?></p>
            
            <ul class="timeline">
                <li><strong>Order Accepted</strong><small>By 10:45 AM</small></li>
                <li><strong>Food Preparing Done</strong><small>By 10:50 AM</small></li>
                <li><strong>Out for delivery</strong><small>By 11:05 AM</small></li>
            </ul>

            <div class="bill-details">
                <div class="bill-row">
                    <span>Subtotal</span>
                    <span>₱<?php echo number_format($latest_order['total'] - 30, 2); // Example calculation ?></span>
                </div>
                <div class="bill-row">
                    <span>Handling Charge</span>
                    <span>₱5.00</span>
                </div>
                <div class="bill-row">
                    <span>Delivery Fee</span>
                    <span>₱25.00</span>
                </div>
                <div class="bill-row total-bill">
                    <span>Total Bill</span>
                    <span>₱<?php echo number_format($latest_order['total'], 2); ?></span>
                </div>
            </div>
            <?php else: ?>
                <p>No orders found.</p>
            <?php endif; ?>
        </div>
      </div>
    </main>
  </div>
</body>
</html>