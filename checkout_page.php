<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

// Include config file
require_once "config.php";

$user_id = $_SESSION["id"];
$cart_items = [];
$total_amount = 0;
$total_quantity = 0;

// Fetch cart items to display in order summary
$sql = "SELECT ci.id, ci.quantity, p.id as product_id, p.name, p.price, p.image_url 
        FROM cart_items ci 
        JOIN products p ON ci.product_id = p.id 
        WHERE ci.user_id = ?";

if ($stmt = mysqli_prepare($conn, $sql)) {
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    while ($row = mysqli_fetch_assoc($result)) {
        $row['subtotal'] = $row['price'] * $row['quantity'];
        $cart_items[] = $row;
        $total_amount += $row['subtotal'];
        $total_quantity += $row['quantity'];
    }
    mysqli_stmt_close($stmt);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - ChocoDeluxe</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/boxicons@latest/css/boxicons.min.css">
    
    <style>
        body {
            background-color: #FAF5EF; /* Light background for index flow, matching main pages */
        }
        
        .checkout-page-section {
            padding: 120px 7% 80px;
            min-height: 80vh;
        }

        .checkout-title {
            font-family: 'Playfair Display', serif !important;
            font-size: 2.2rem;
            color: #2b2421;
            margin-bottom: 30px;
            position: relative;
            display: inline-block;
        }

        .checkout-title::after {
            content: '';
            position: absolute;
            bottom: -8px;
            left: 0;
            width: 60px;
            height: 3px;
            background-color: var(--main-color);
        }

        .checkout-grid {
            display: grid;
            grid-template-columns: 1.2fr 0.8fr;
            gap: 40px;
            align-items: start;
            max-width: 1200px;
            margin: 0 auto;
        }

        /* Card panels */
        .checkout-card {
            background: #ffffff;
            border: 1px solid rgba(94, 67, 52, 0.08);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 35px;
        }

        .checkout-card h2 {
            font-family: 'Plus Jakarta Sans', sans-serif !important;
            font-size: 1.25rem;
            font-weight: 700;
            color: #2b2421;
            margin-bottom: 25px;
            border-bottom: 1px dashed rgba(94, 67, 52, 0.15);
            padding-bottom: 12px;
            text-align: left;
        }

        /* Step layout */
        .checkout-step {
            margin-bottom: 30px;
        }

        .checkout-step h3 {
            font-family: 'Plus Jakarta Sans', sans-serif !important;
            font-size: 1.05rem;
            font-weight: 600;
            color: var(--accent-color);
            margin-bottom: 18px;
            border-left: 3px solid var(--main-color);
            padding-left: 10px;
            text-align: left;
        }

        .form-row {
            margin-bottom: 18px;
        }

        .form-row-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 18px;
        }

        .form-group-checkout {
            display: flex;
            flex-direction: column;
            text-align: left;
        }

        .form-group-checkout label {
            font-size: 0.8rem;
            font-weight: 600;
            color: #5e4334;
            margin-bottom: 6px;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .form-group-checkout input,
        .form-group-checkout textarea {
            padding: 12px 15px;
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 10px;
            color: #2b2421;
            font-size: 0.95rem;
            outline: none;
            transition: all 0.3s;
        }

        .form-group-checkout input:focus,
        .form-group-checkout textarea:focus {
            border-color: var(--main-color);
            box-shadow: 0 0 8px rgba(212, 163, 93, 0.2);
        }

        .form-group-checkout textarea {
            height: 80px;
            resize: none;
        }

        .input-icon-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon-wrapper input {
            padding-left: 42px;
            width: 100%;
        }

        .card-input-icon {
            position: absolute;
            left: 15px;
            font-size: 1.25rem;
            color: var(--accent-color);
        }

        /* Payment option cards */
        .payment-options {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin-bottom: 20px;
        }

        .payment-option {
            display: block;
            cursor: pointer;
            border: 1px solid #ddd;
            border-radius: 12px;
            padding: 16px;
            background: #fbfbfb;
            transition: all 0.3s ease;
            position: relative;
        }

        .payment-option input[type="radio"] {
            position: absolute;
            opacity: 0;
        }

        .option-content {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .option-icon {
            font-size: 2rem;
            color: var(--accent-color);
            transition: color 0.3s;
        }

        .option-details {
            display: flex;
            flex-direction: column;
            text-align: left;
        }

        .option-title {
            font-size: 0.98rem;
            font-weight: 600;
            color: #2b2421;
        }

        .option-desc {
            font-size: 0.8rem;
            color: #777;
            margin-top: 2px;
        }

        .payment-option:hover {
            border-color: var(--main-color);
            background: rgba(212, 163, 93, 0.02);
        }

        .payment-option.active {
            border-color: var(--main-color);
            background: rgba(212, 163, 93, 0.06);
            box-shadow: 0 4px 12px rgba(212, 163, 93, 0.1);
        }

        .payment-option.active .option-icon {
            color: var(--main-color);
        }

        /* Payment details panels */
        .payment-details-panel {
            background: #fdfcfb;
            border: 1px solid rgba(212, 163, 93, 0.15);
            border-radius: 12px;
            padding: 22px;
            margin-top: 15px;
            animation: slideDownPanel 0.3s ease;
        }

        @keyframes slideDownPanel {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .hidden {
            display: none !important;
        }

        .bank-info-box {
            text-align: left;
            font-size: 0.9rem;
            line-height: 1.6;
            color: #5e4334;
        }

        .bank-info-box p {
            margin-bottom: 6px;
        }

        .bank-info-box p strong {
            color: #2b2421;
        }

        .bank-info-box .note {
            font-size: 0.82rem;
            color: #777;
            margin-top: 12px;
            border-top: 1px solid rgba(94, 67, 52, 0.1);
            padding-top: 10px;
            display: flex;
            gap: 6px;
            align-items: flex-start;
        }

        .bank-info-box .note i {
            font-size: 1.1rem;
            color: var(--main-color);
            margin-top: 1px;
        }

        /* Right Summary Column */
        .summary-items {
            list-style: none;
            padding: 0;
            margin-bottom: 25px;
            max-height: 300px;
            overflow-y: auto;
            padding-right: 5px;
        }

        /* Custom scrollbar for summary items list */
        .summary-items::-webkit-scrollbar {
            width: 4px;
        }
        .summary-items::-webkit-scrollbar-thumb {
            background: #ddd;
            border-radius: 2px;
        }

        .summary-item {
            display: flex;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #eee;
        }

        .summary-item-img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            margin-right: 15px;
            border: 1px solid #eee;
        }

        .summary-item-details {
            flex: 1;
            text-align: left;
        }

        .summary-item-details h4 {
            font-family: 'Plus Jakarta Sans', sans-serif !important;
            font-size: 0.95rem;
            font-weight: 600;
            color: #2b2421;
            margin: 0 0 4px 0;
        }

        .summary-item-details p {
            font-size: 0.85rem;
            color: #777;
            margin: 0;
        }

        .summary-item-price {
            font-weight: 600;
            color: var(--accent-color);
            font-size: 0.95rem;
        }

        .summary-price-breakdown {
            border-top: 1px solid #eee;
            padding-top: 15px;
            margin-bottom: 25px;
        }

        .summary-line {
            display: flex;
            justify-content: space-between;
            font-size: 0.92rem;
            color: #555;
            margin-bottom: 8px;
        }

        .summary-line.total {
            border-top: 1px solid #eee;
            padding-top: 12px;
            font-size: 1.25rem;
            font-weight: 700;
            color: #2b2421;
            margin-top: 8px;
        }

        .summary-line.total .price {
            color: var(--accent-color);
        }

        .btn-checkout-page {
            background: linear-gradient(135deg, #ffe3b3 0%, var(--main-color) 60%, #a37432 100%);
            color: #161210;
            border: none;
            padding: 15px;
            border-radius: 12px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s;
            width: 100%;
            box-shadow: 0 4px 15px rgba(212, 163, 93, 0.3);
        }

        .btn-checkout-page:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(212, 163, 93, 0.45);
            filter: brightness(1.05);
        }

        .empty-state {
            padding: 50px 20px;
            text-align: center;
        }

        .empty-state i {
            font-size: 4rem;
            color: #ddd;
            margin-bottom: 20px;
        }

        .empty-state p {
            font-size: 1.1rem;
            color: #777;
            margin-bottom: 25px;
        }

        @media (max-width: 991px) {
            .checkout-grid {
                grid-template-columns: 1fr;
                gap: 30px;
            }
            .checkout-page-section {
                padding: 100px 4% 60px;
            }
        }
    </style>
</head>
<body>

<?php include 'header.php'; ?>

<section class="checkout-page-section">
    <div class="checkout-grid">
        
        <?php if (empty($cart_items)): ?>
            <div class="checkout-card" style="grid-column: 1/-1;">
                <div class="empty-state">
                    <i class='bx bx-shopping-bag'></i>
                    <h2>Your Cart is Empty</h2>
                    <p>Add some delicious chocolates to your cart before checking out.</p>
                    <a href="products.php" class="btn">View Products</a>
                </div>
            </div>
        <?php else: ?>
            
            <!-- Left Column: Checkout Details Form -->
            <form id="checkout-page-form" class="checkout-card">
                <h1 class="checkout-title">Checkout</h1>
                
                <div class="checkout-step">
                    <h3>1. Shipping Details</h3>
                    
                    <div class="form-row">
                        <div class="form-group-checkout">
                            <label for="shipping-name">Full Name</label>
                            <input type="text" id="shipping-name" required placeholder="John Doe">
                        </div>
                    </div>
                    
                    <div class="form-row-grid">
                        <div class="form-group-checkout">
                            <label for="shipping-phone">Phone Number</label>
                            <input type="tel" id="shipping-phone" required placeholder="e.g. +94 77 123 4567">
                        </div>
                        <div class="form-group-checkout">
                            <label for="shipping-city">City</label>
                            <input type="text" id="shipping-city" required placeholder="Colombo">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group-checkout">
                            <label for="shipping-address">Delivery Address</label>
                            <textarea id="shipping-address" required placeholder="Street address, apartment, suite, etc."></textarea>
                        </div>
                    </div>
                </div>

                <div class="checkout-step">
                    <h3>2. Payment Method</h3>
                    
                    <div class="payment-options">
                        <label class="payment-option active">
                            <input type="radio" name="payment_method" value="Cash on Delivery" checked>
                            <div class="option-content">
                                <i class='bx bx-money option-icon'></i>
                                <div class="option-details">
                                    <span class="option-title">Cash on Delivery (COD)</span>
                                    <span class="option-desc">Pay with cash upon delivery</span>
                                </div>
                            </div>
                        </label>

                        <label class="payment-option">
                            <input type="radio" name="payment_method" value="Credit/Debit Card">
                            <div class="option-content">
                                <i class='bx bx-credit-card option-icon'></i>
                                <div class="option-details">
                                    <span class="option-title">Credit or Debit Card</span>
                                    <span class="option-desc">Pay securely with Visa or Mastercard</span>
                                </div>
                            </div>
                        </label>

                        <label class="payment-option">
                            <input type="radio" name="payment_method" value="Bank Transfer">
                            <div class="option-content">
                                <i class='bx bx-transfer option-icon'></i>
                                <div class="option-details">
                                    <span class="option-title">Bank Transfer</span>
                                    <span class="option-desc">Transfer directly to our bank account</span>
                                </div>
                            </div>
                        </label>
                    </div>

                    <!-- Card Details -->
                    <div id="card-details-form" class="payment-details-panel hidden">
                        <div class="form-row">
                            <div class="form-group-checkout">
                                <label for="card-number">Card Number</label>
                                <div class="input-icon-wrapper">
                                    <i class='bx bx-credit-card card-input-icon'></i>
                                    <input type="text" id="card-number" placeholder="4111 2222 3333 4444" pattern="[0-9\s]{13,19}" maxlength="19">
                                </div>
                            </div>
                        </div>
                        <div class="form-row-grid">
                            <div class="form-group-checkout">
                                <label for="card-expiry">Expiry Date</label>
                                <input type="text" id="card-expiry" placeholder="MM/YY" maxlength="5">
                            </div>
                            <div class="form-group-checkout">
                                <label for="card-cvv">CVV</label>
                                <input type="password" id="card-cvv" placeholder="123" maxlength="4">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group-checkout">
                                <label for="card-name">Cardholder Name</label>
                                <input type="text" id="card-name" placeholder="John Doe">
                            </div>
                        </div>
                    </div>

                    <!-- Bank Transfer Details -->
                    <div id="bank-details-panel" class="payment-details-panel hidden">
                        <div class="bank-info-box">
                            <p><strong>Bank:</strong> Ceylon National Bank</p>
                            <p><strong>Account Name:</strong> ChocoDeluxe Pvt Ltd</p>
                            <p><strong>Account Number:</strong> 1200 4567 8901</p>
                            <p><strong>Branch:</strong> Colombo Fort</p>
                            <p class="note"><i class='bx bx-info-circle'></i> Please send your transfer receipt to WhatsApp (+94 77 123 4567) indicating your Order ID.</p>
                        </div>
                    </div>
                </div>
            </form>

            <!-- Right Column: Order Summary -->
            <div class="checkout-card">
                <h2>Order Summary</h2>
                
                <ul class="summary-items">
                    <?php foreach ($cart_items as $item): ?>
                        <li class="summary-item">
                            <img src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="summary-item-img">
                            <div class="summary-item-details">
                                <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                                <p>Qty: <?php echo $item['quantity']; ?></p>
                            </div>
                            <div class="summary-item-price">
                                Rs. <?php echo number_format($item['subtotal']); ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <div class="summary-price-breakdown">
                    <div class="summary-line">
                        <span>Items Subtotal</span>
                        <span>Rs. <?php echo number_format($total_amount); ?></span>
                    </div>
                    <div class="summary-line">
                        <span>Delivery Fee</span>
                        <span>Free</span>
                    </div>
                    <div class="summary-line total">
                        <span>Order Total</span>
                        <span class="price">Rs. <?php echo number_format($total_amount); ?></span>
                    </div>
                </div>

                <button type="button" id="btn-submit-order" class="btn-checkout-page">Place Order</button>
            </div>
            
        <?php endif; ?>
        
    </div>
</section>

<?php include 'footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const checkoutForm = document.getElementById('checkout-page-form');
    const submitOrderBtn = document.getElementById('btn-submit-order');
    const paymentOptions = document.querySelectorAll('input[name="payment_method"]');
    const cardDetailsForm = document.getElementById('card-details-form');
    const bankDetailsPanel = document.getElementById('bank-details-panel');
    
    // Toggle active state for payment cards and subpanels
    paymentOptions.forEach(option => {
        option.addEventListener('change', (e) => {
            paymentOptions.forEach(opt => {
                opt.closest('.payment-option').classList.remove('active');
            });
            e.target.closest('.payment-option').classList.add('active');
            
            const value = e.target.value;
            if (value === 'Credit/Debit Card') {
                cardDetailsForm.classList.remove('hidden');
                bankDetailsPanel.classList.add('hidden');
                document.getElementById('card-number').required = true;
                document.getElementById('card-expiry').required = true;
                document.getElementById('card-cvv').required = true;
            } else if (value === 'Bank Transfer') {
                cardDetailsForm.classList.add('hidden');
                bankDetailsPanel.classList.remove('hidden');
                document.getElementById('card-number').required = false;
                document.getElementById('card-expiry').required = false;
                document.getElementById('card-cvv').required = false;
            } else {
                cardDetailsForm.classList.add('hidden');
                bankDetailsPanel.classList.add('hidden');
                document.getElementById('card-number').required = false;
                document.getElementById('card-expiry').required = false;
                document.getElementById('card-cvv').required = false;
            }
        });
    });

    // Format credit card input format (xxxx xxxx xxxx xxxx)
    const cardNumberInput = document.getElementById('card-number');
    if (cardNumberInput) {
        cardNumberInput.addEventListener('input', (e) => {
            let value = e.target.value.replace(/\s+/g, '').replace(/[^0-9]/gi, '');
            let formattedValue = '';
            for (let i = 0; i < value.length; i++) {
                if (i > 0 && i % 4 === 0) {
                    formattedValue += ' ';
                }
                formattedValue += value[i];
            }
            e.target.value = formattedValue;
        });
    }

    // Format card expiry input (MM/YY)
    const cardExpiryInput = document.getElementById('card-expiry');
    if (cardExpiryInput) {
        cardExpiryInput.addEventListener('input', (e) => {
            let value = e.target.value.replace(/\s+/g, '').replace(/[^0-9]/gi, '');
            if (value.length > 2) {
                e.target.value = value.substring(0, 2) + '/' + value.substring(2, 4);
            } else {
                e.target.value = value;
            }
        });
    }

    // Submit order action triggers form validation and fetch post
    if (submitOrderBtn && checkoutForm) {
        submitOrderBtn.addEventListener('click', function(e) {
            // Trigger browser form validation
            if (!checkoutForm.reportValidity()) {
                return;
            }
            
            const shipping_address = document.getElementById('shipping-address').value;
            const shipping_city = document.getElementById('shipping-city').value;
            const phone_number = document.getElementById('shipping-phone').value;
            const payment_method = document.querySelector('input[name="payment_method"]:checked').value;
            
            const orderData = {
                shipping_address,
                shipping_city,
                phone_number,
                payment_method
            };
            
            submitOrderBtn.disabled = true;
            submitOrderBtn.innerText = 'Processing Order...';
            
            fetch('checkout.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(orderData)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Order placed successfully!');
                    window.location.href = `order_confirmation.php?order_id=${data.order_id}`;
                } else {
                    alert(data.message);
                    submitOrderBtn.disabled = false;
                    submitOrderBtn.innerText = 'Place Order';
                }
            })
            .catch(error => {
                console.error('Error during checkout:', error);
                alert('Error processing your order. Please try again.');
                submitOrderBtn.disabled = false;
                submitOrderBtn.innerText = 'Place Order';
            });
        });
    }
});
</script>

</body>
</html>
