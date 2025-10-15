<?php
include 'session_check.php';
$conn = new mysqli("localhost", "root", "", "addproduct");
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}
$sql = "SELECT * FROM cart ORDER BY id DESC";
$result = $conn->query($sql);

function getInitials($name) {
    $words = explode(" ", $name);
    $initials = "";
    foreach ($words as $w) { if (!empty($w)) { $initials .= strtoupper($w[0]); } }
    return substr($initials, 0, 2);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Orders Dashboard</title>
<link rel="stylesheet" href="CSS/admin.css"/>
<link href="https://fonts.googleapis.com/css?family=Poppins" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
<style>
    :root {
        --primary-color: #556ee6; --main-bg: #f8f8fb; --card-bg: #ffffff;
        --text-color: #495057; --subtle-text: #74788d; --border-color: #eff2f7;
        --green-accent: #34c38f; --red-accent: #f46a6a; --yellow-accent: #f1b44c;
    }
    .main-content { background-color: var(--main-bg); }
    .table-card { background: var(--card-bg); padding: 25px; border-radius: 8px; box-shadow: 0 1px 2px rgba(0,0,0,0.05); }
    .card-header { margin-bottom: 20px; }
    .card-header h1 { font-size: 1.5rem; color: var(--text-color); margin: 0; }
    .table-responsive { overflow-x: auto; }
    .orders-table { width: 100%; border-collapse: collapse; }
    .orders-table th, .orders-table td {
        padding: 12px 15px; text-align: left; border-bottom: 1px solid var(--border-color);
        vertical-align: middle; white-space: nowrap; font-size: 0.9rem;
    }
    .orders-table th { font-weight: 600; color: var(--subtle-text); text-transform: uppercase; }
    .customer-cell { display: flex; align-items: center; gap: 10px; }
    .avatar { flex-shrink: 0; width: 36px; height: 36px; border-radius: 50%; background-color: #e8f0fe; color: var(--primary-color); display: flex; align-items: center; justify-content: center; font-weight: 600; }
    .item-tags { white-space: normal; min-width: 250px; }
    .item-tag { display: block; margin-bottom: 4px; }
    .item-price { color: var(--subtle-text); font-size: 0.85rem; }
    .status-pill { padding: 5px 10px; border-radius: 20px; font-weight: 500; display: inline-flex; align-items: center; gap: 5px; }
    .status-pill::before { content: ''; display: inline-block; width: 6px; height: 6px; border-radius: 50%; }
    .status-pill.pending { background-color: #fef8ec; color: var(--yellow-accent); }
    .status-pill.pending::before { background-color: var(--yellow-accent); }
    .status-pill.completed { background-color: #eaf7f3; color: var(--green-accent); }
    .status-pill.completed::before { background-color: var(--green-accent); }
    .status-pill.cancelled { background-color: #fdeeee; color: var(--red-accent); }
    .status-pill.cancelled::before { background-color: var(--red-accent); }
    .action-icons { display: flex; gap: 12px; }
    .action-icons form { margin: 0; }
    .action-btn { background: none; border: none; cursor: pointer; font-size: 1.2rem; color: var(--subtle-text); transition: color 0.2s; padding: 0; }
    .action-btn.view:hover { color: var(--primary-color); }
    .action-btn.complete:hover { color: var(--green-accent); }
    .action-btn.cancel:hover { color: var(--yellow-accent); }
    .action-btn.delete:hover { color: var(--red-accent); }

    /* Modal Styles */
    .modal { display: none; position: fixed; z-index: 1001; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.5); align-items: center; justify-content: center; }
    .modal-content { background-color: var(--card-bg); padding: 30px; border-radius: 8px; width: 90%; max-width: 500px; position: relative; }
    .modal-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-color); padding-bottom: 15px; margin-bottom: 20px; }
    .modal-header h2 { margin: 0; font-size: 1.3rem; }
    .close-btn { font-size: 1.8rem; color: var(--subtle-text); cursor: pointer; }
    .modal-body .info-group { margin-bottom: 15px; }
    .modal-body .info-group strong { display: block; color: var(--subtle-text); font-size: 0.8rem; margin-bottom: 5px; }
    .modal-body .info-group p { margin: 0; font-size: 1rem; }
    .modal-items-table { width: 100%; margin-top: 20px; border-top: 1px solid var(--border-color); }
    .modal-items-table th, .modal-items-table td { padding: 10px 0; border-bottom: 1px solid var(--border-color); text-align: left; }
    .modal-items-table .total-row { font-weight: bold; font-size: 1.1rem; }
</style>
</head>
<body>
<div class="admin-container">
  
  <?php include 'admin_sidebar.php'; ?>

  <main class="main-content">
    <div class="card-header">
        <h1>Orders</h1>
    </div>

    <div class="table-card">
        <div class="table-responsive">
            <table class="orders-table">
              <thead>
                <tr>
                  <th>Order ID</th> <th>Customer</th> <th>Contact</th>
                  <th>Items Ordered</th> <th>Total</th> <th>Status</th> <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php while ($row = $result->fetch_assoc()) : ?>
                  <?php
                    $cart_items = json_decode($row['cart'], true);
                    $status_class = strtolower($row['status'] ?? 'pending');
                    $row_data = htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8');
                  ?>
                  <tr>
                    <td><strong>ORD-00<?php echo $row['id']; ?></strong><br><small><?php echo date("d M Y, h:i A", strtotime($row['created_at'])); ?></small></td>
                    <td>
                        <div class="customer-cell">
                            <div class="avatar"><?php echo getInitials($row['fullname']); ?></div>
                            <span><?php echo htmlspecialchars($row['fullname']); ?></span>
                        </div>
                    </td>
                    <td><?php echo htmlspecialchars($row['contact']); ?></td>
                    <td class="item-tags">
                        <?php
                            if ($cart_items && is_array($cart_items)) {
                                foreach ($cart_items as $item) {
                                    echo '<span class="item-tag">' . ($item['quantity'] ?? 1) . ' x ' . htmlspecialchars($item['name'] ?? 'N/A') . ' <span class="item-price">(₱' . number_format($item['price'] ?? 0, 2) . ' each)</span></span>';
                                }
                            }
                        ?>
                    </td>
                    <td><strong>₱<?php echo number_format($row['total'], 2); ?></strong></td>
                    <td><div class="status-pill <?php echo $status_class; ?>"><?php echo ucfirst($status_class); ?></div></td>
                    <td>
                      <div class="action-icons">
                        <button class="action-btn view view-btn" title="View Details" data-order='<?php echo $row_data; ?>'><i class="fas fa-eye"></i></button>
                        
                        <?php if ($status_class === 'pending') : ?>
                            <form method="POST" action="update_order.php" onsubmit="return confirm('Mark this order as complete?');">
                                <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                <input type="hidden" name="action" value="completed">
                                <button type="submit" class="action-btn complete" title="Mark as Complete"><i class="fas fa-check-circle"></i></button>
                            </form>
                             <form method="POST" action="update_order.php" onsubmit="return confirm('Cancel this order? This will restock items.');">
                                <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                <input type="hidden" name="action" value="cancel">
                                <button type="submit" class="action-btn cancel" title="Cancel Order"><i class="fas fa-times-circle"></i></button>
                            </form>
                        <?php endif; ?>

                        <form method="POST" action="update_order.php" onsubmit="return confirm('Move this order to the recycle bin?');">
                            <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                            <input type="hidden" name="action" value="delete">
                            <button type="submit" class="action-btn delete" title="Delete Order"><i class="fas fa-trash-alt"></i></button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
        </div>
    </div>
  </main>
</div>

<div id="orderDetailsModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 id="modalOrderId">Order Details</h2>
            <span class="close-btn">&times;</span>
        </div>
        <div class="modal-body">
            <div class="info-group">
                <strong>CUSTOMER</strong>
                <p id="modalCustomerName"></p>
            </div>
            <div class="info-group">
                <strong>CONTACT</strong>
                <p id="modalCustomerContact"></p>
            </div>
            <div class="info-group">
                <strong>DELIVERY ADDRESS</strong>
                <p id="modalCustomerAddress"></p>
            </div>
            <table class="modal-items-table">
                <thead><tr><th>Item</th><th>Qty</th><th>Price</th><th>Total</th></tr></thead>
                <tbody id="modalItemsTbody"></tbody>
                <tfoot>
                    <tr class="total-row">
                        <td colspan="3">Grand Total</td>
                        <td id="modalGrandTotal"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const modal = document.getElementById('orderDetailsModal');
    const closeBtn = modal.querySelector('.close-btn');
    const viewBtns = document.querySelectorAll('.view-btn');

    viewBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const orderData = JSON.parse(this.getAttribute('data-order'));
            const cartItems = JSON.parse(orderData.cart);
            
            document.getElementById('modalOrderId').innerText = `Order #ORD-00${orderData.id}`;
            document.getElementById('modalCustomerName').innerText = orderData.fullname;
            document.getElementById('modalCustomerContact').innerText = orderData.contact;
            document.getElementById('modalCustomerAddress').innerText = orderData.address;

            const itemsTbody = document.getElementById('modalItemsTbody');
            itemsTbody.innerHTML = ''; // Clear previous items
            cartItems.forEach(item => {
                const itemTotal = (item.price || 0) * (item.quantity || 0);
                const row = `
                    <tr>
                        <td>${item.name}</td>
                        <td>${item.quantity}</td>
                        <td>₱${Number(item.price).toFixed(2)}</td>
                        <td>₱${itemTotal.toFixed(2)}</td>
                    </tr>`;
                itemsTbody.innerHTML += row;
            });

            document.getElementById('modalGrandTotal').innerText = `₱${Number(orderData.total).toFixed(2)}`;
            
            modal.style.display = 'flex';
        });
    });

    closeBtn.onclick = () => modal.style.display = 'none';
    window.onclick = (event) => {
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    }
});
</script>
</body>
</html>
<?php $conn->close(); ?>