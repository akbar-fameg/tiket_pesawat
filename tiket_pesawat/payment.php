<?php
require_once 'config.php';

// Cek login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Cek apakah ada booking_code
if (!isset($_GET['booking_code']) || empty($_GET['booking_code'])) {
    header('Location: index.php');
    exit();
}

$booking_code = mysqli_real_escape_string($conn, $_GET['booking_code']);

// Query dengan prepared statement untuk menghindari SQL injection
$query = "SELECT b.*, f.*, u.full_name as user_full_name, u.email, u.phone 
          FROM bookings b 
          JOIN flights f ON b.flight_id = f.id 
          JOIN users u ON b.user_id = u.id 
          WHERE b.booking_code = ? AND b.user_id = ?";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "si", $booking_code, $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$booking = mysqli_fetch_assoc($result);

// Jika booking tidak ditemukan
if (!$booking) {
    $_SESSION['error'] = "Data booking tidak ditemukan!";
    header('Location: index.php');
    exit();
}

// Proses konfirmasi pembayaran
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['confirm_payment'])) {
    // Cek apakah booking masih pending
    if ($booking['payment_status'] == 'pending') {
        // Update status pembayaran
        $update = "UPDATE bookings SET payment_status = 'paid', payment_date = NOW() WHERE booking_code = ?";
        $stmt_update = mysqli_prepare($conn, $update);
        mysqli_stmt_bind_param($stmt_update, "s", $booking_code);
        
        if (mysqli_stmt_execute($stmt_update)) {
            // Redirect ke halaman tiket
            header("Location: ticket.php?booking_code=" . urlencode($booking_code));
            exit();
        } else {
            $error = "Gagal mengkonfirmasi pembayaran: " . mysqli_error($conn);
        }
    } else {
        $error = "Booking sudah " . $booking['payment_status'];
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Pembayaran - Airline Ticket System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 700px;
            margin: 30px auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            overflow: hidden;
            animation: slideIn 0.5s ease;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            text-align: center;
        }
        
        .header h2 {
            font-size: 24px;
            margin-bottom: 5px;
        }
        
        .header p {
            opacity: 0.9;
        }
        
        .content {
            padding: 30px;
        }
        
        .payment-details {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
        }
        
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .detail-row:last-child {
            border-bottom: none;
        }
        
        .detail-label {
            font-weight: 600;
            color: #555;
        }
        
        .detail-value {
            color: #333;
            font-weight: 500;
        }
        
        .total {
            font-size: 24px;
            font-weight: bold;
            color: #e53e3e;
            text-align: center;
            margin: 20px 0;
            padding: 15px;
            background: #fff5f5;
            border-radius: 10px;
        }
        
        .bank-info {
            background: #e6f7ff;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
            border-left: 4px solid #1890ff;
        }
        
        .bank-info h3 {
            color: #1890ff;
            margin-bottom: 15px;
        }
        
        .bank-item {
            padding: 10px;
            margin: 10px 0;
            background: white;
            border-radius: 8px;
        }
        
        .bank-name {
            font-weight: bold;
            color: #333;
        }
        
        .bank-account {
            font-family: monospace;
            font-size: 16px;
            color: #1890ff;
            margin-top: 5px;
        }
        
        .warning {
            background: #fff3e0;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            border-left: 4px solid #ff9800;
            font-size: 14px;
        }
        
        .btn-confirm {
            background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            width: 100%;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .btn-confirm:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(72, 187, 120, 0.4);
        }
        
        .btn-confirm:active {
            transform: translateY(0);
        }
        
        .btn-back {
            background: #e0e0e0;
            color: #333;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            width: 100%;
            margin-top: 10px;
            transition: background 0.2s;
        }
        
        .btn-back:hover {
            background: #d0d0d0;
        }
        
        .error {
            background: #fed7d7;
            color: #c53030;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #c53030;
        }
        
        .success {
            background: #c6f6d5;
            color: #22543d;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #38a169;
        }
        
        .booking-code {
            font-size: 20px;
            font-weight: bold;
            text-align: center;
            color: #667eea;
            margin: 10px 0;
        }
        
        @media (max-width: 600px) {
            .content {
                padding: 20px;
            }
            
            .detail-row {
                flex-direction: column;
                gap: 5px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>💳 Konfirmasi Pembayaran</h2>
            <p>Silakan lakukan pembayaran dan konfirmasi</p>
        </div>
        
        <div class="content">
            <?php if (isset($error)): ?>
                <div class="error">
                    <strong>❌ Error:</strong><br>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($booking['payment_status'] == 'paid'): ?>
                <div class="success">
                    <strong>✅ Tiket sudah dibayar!</strong><br>
                    Silakan lihat tiket Anda.
                </div>
                <a href="ticket.php?booking_code=<?php echo urlencode($booking_code); ?>">
                    <button class="btn-confirm">Lihat Tiket</button>
                </a>
            <?php elseif ($booking['payment_status'] == 'cancelled'): ?>
                <div class="error">
                    <strong>❌ Booking dibatalkan!</strong><br>
                    Booking ini sudah dibatalkan.
                </div>
                <a href="index.php">
                    <button class="btn-confirm">Kembali ke Beranda</button>
                </a>
            <?php else: ?>
                <div class="payment-details">
                    <div class="detail-row">
                        <span class="detail-label">Kode Booking:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($booking['booking_code']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Nama Penumpang:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($booking['passenger_name']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Penerbangan:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($booking['airline']); ?> (<?php echo htmlspecialchars($booking['flight_code']); ?>)</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Rute:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($booking['origin']); ?> → <?php echo htmlspecialchars($booking['destination']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Tanggal Keberangkatan:</span>
                        <span class="detail-value"><?php echo date('d/m/Y H:i', strtotime($booking['departure_time'])); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Nomor Kursi:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($booking['seat_number']); ?></span>
                    </div>
                </div>
                
                <div class="total">
                    Total Pembayaran: Rp <?php echo number_format($booking['total_price'], 0, ',', '.'); ?>
                </div>
                
                <div class="bank-info">
                    <h3>🏦 Transfer ke rekening berikut:</h3>
                    <div class="bank-item">
                        <div class="bank-name">Bank BCA</div>
                        <div class="bank-account">1234567890</div>
                        <div style="font-size: 12px; color: #666;">a.n Airline Ticket System</div>
                    </div>
                    <div class="bank-item">
                        <div class="bank-name">Bank Mandiri</div>
                        <div class="bank-account">9876543210</div>
                        <div style="font-size: 12px; color: #666;">a.n Airline Ticket System</div>
                    </div>
                    <div class="bank-item">
                        <div class="bank-name">Bank BRI</div>
                        <div class="bank-account">555111222333</div>
                        <div style="font-size: 12px; color: #666;">a.n Airline Ticket System</div>
                    </div>
                </div>
                
                <div class="warning">
                    <strong>⚠️ Petunjuk:</strong><br>
                    1. Transfer sesuai dengan total pembayaran<br>
                    2. Gunakan kode booking sebagai referensi<br>
                    3. Klik konfirmasi setelah melakukan transfer<br>
                    4. Tiket akan langsung terbit setelah konfirmasi
                </div>
                
                <form method="POST" action="" id="paymentForm">
                    <button type="submit" name="confirm_payment" class="btn-confirm" id="confirmBtn">
                        <span id="btnText">✅ Konfirmasi Pembayaran</span>
                        <span id="btnLoading" style="display: none;">⏳ Memproses...</span>
                    </button>
                </form>
            <?php endif; ?>
            
            <button class="btn-back" onclick="window.location.href='index.php'">
                ← Kembali ke Beranda
            </button>
        </div>
    </div>
    
    <script>
        // Prevent double submission
        document.getElementById('paymentForm')?.addEventListener('submit', function(e) {
            const confirmBtn = document.getElementById('confirmBtn');
            const btnText = document.getElementById('btnText');
            const btnLoading = document.getElementById('btnLoading');
            
            if (confirmBtn) {
                confirmBtn.disabled = true;
                if (btnText) btnText.style.display = 'none';
                if (btnLoading) btnLoading.style.display = 'inline';
            }
        });
    </script>
</body>
</html>