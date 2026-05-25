<?php
require_once 'config.php';

// Cek login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Validasi flight_id
if (!isset($_GET['flight_id']) || empty($_GET['flight_id'])) {
    header('Location: index.php');
    exit();
}

$flight_id = mysqli_real_escape_string($conn, $_GET['flight_id']);

// Gunakan prepared statement untuk keamanan
$query = "SELECT * FROM flights WHERE id = ? AND status = 'active' AND departure_time > NOW()";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $flight_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$flight = mysqli_fetch_assoc($result);

if (!$flight || $flight['available_seats'] <= 0) {
    $_SESSION['error'] = "Penerbangan tidak tersedia atau kursi habis!";
    header('Location: index.php');
    exit();
}

// Proses booking
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validasi input
    $errors = [];
    
    $passenger_name = trim(mysqli_real_escape_string($conn, $_POST['passenger_name']));
    if (empty($passenger_name)) {
        $errors[] = "Nama penumpang harus diisi";
    }
    
    $passenger_age = (int)$_POST['passenger_age'];
    if ($passenger_age < 1 || $passenger_age > 120) {
        $errors[] = "Usia harus antara 1-120 tahun";
    }
    
    $passenger_gender = $_POST['passenger_gender'];
    if (!in_array($passenger_gender, ['L', 'P'])) {
        $errors[] = "Jenis kelamin tidak valid";
    }
    
    // Jika tidak ada error, proses booking
    if (empty($errors)) {
        $seat_number = "A" . rand(1, 30) . rand(1, 9);
        $total_price = $flight['price'];
        $booking_code = "BK" . date('Ymd') . strtoupper(uniqid());
        
        // Mulai transaction
        mysqli_begin_transaction($conn);
        
        try {
            // Insert booking dengan prepared statement
            $query = "INSERT INTO bookings (booking_code, user_id, flight_id, passenger_name, passenger_age, passenger_gender, seat_number, total_price, payment_status) 
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "siisissd", $booking_code, $_SESSION['user_id'], $flight_id, $passenger_name, $passenger_age, $passenger_gender, $seat_number, $total_price);
            
            if (mysqli_stmt_execute($stmt)) {
                // Update kursi tersedia
                $update = "UPDATE flights SET available_seats = available_seats - 1 WHERE id = ? AND available_seats > 0";
                $stmt_update = mysqli_prepare($conn, $update);
                mysqli_stmt_bind_param($stmt_update, "i", $flight_id);
                
                if (mysqli_stmt_execute($stmt_update) && mysqli_affected_rows($conn) > 0) {
                    mysqli_commit($conn);
                    header("Location: payment.php?booking_code=" . urlencode($booking_code));
                    exit();
                } else {
                    throw new Exception("Gagal update kursi");
                }
            } else {
                throw new Exception("Gagal menyimpan booking");
            }
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error = "Gagal melakukan booking: " . $e->getMessage();
        }
    } else {
        $error = implode("<br>", $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Tiket - Airline System</title>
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
            max-width: 650px;
            margin: 30px auto;
            background: white;
            border-radius: 15px;
            padding: 35px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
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
        
        h2 {
            color: #333;
            margin-bottom: 10px;
            text-align: center;
        }
        
        .subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .flight-info {
            background: linear-gradient(135deg, #667eea15 0%, #764ba215 100%);
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            border-left: 4px solid #667eea;
        }
        
        .flight-title {
            font-size: 18px;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 10px;
        }
        
        .flight-detail {
            display: flex;
            justify-content: space-between;
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid #e0e0e0;
        }
        
        .detail-item {
            text-align: center;
            flex: 1;
        }
        
        .detail-label {
            font-size: 12px;
            color: #999;
            margin-bottom: 5px;
        }
        
        .detail-value {
            font-size: 14px;
            font-weight: bold;
            color: #333;
        }
        
        .price {
            color: #e53e3e;
            font-size: 20px;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 600;
            font-size: 14px;
        }
        
        label span {
            color: #e53e3e;
        }
        
        input, select {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s;
        }
        
        input:focus, select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        button {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 14px 28px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            width: 100%;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        button:active {
            transform: translateY(0);
        }
        
        .error {
            background: #fed7d7;
            color: #c53030;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #c53030;
        }
        
        .warning {
            background: #fef5e7;
            color: #d68910;
            padding: 10px;
            border-radius: 8px;
            margin-top: 20px;
            font-size: 13px;
            text-align: center;
        }
        
        .back-link {
            display: inline-block;
            margin-top: 20px;
            text-align: center;
            width: 100%;
            color: #667eea;
            text-decoration: none;
        }
        
        .back-link:hover {
            text-decoration: underline;
        }
        
        @media (max-width: 600px) {
            .container {
                padding: 20px;
                margin: 15px;
            }
            
            .flight-detail {
                flex-direction: column;
                gap: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>✈️ Pemesanan Tiket</h2>
        <div class="subtitle">Isi data penumpang dengan benar</div>
        
        <div class="flight-info">
            <div class="flight-title">
                <?php echo htmlspecialchars($flight['airline']); ?> 
                (<?php echo htmlspecialchars($flight['flight_code']); ?>)
            </div>
            <div class="flight-detail">
                <div class="detail-item">
                    <div class="detail-label">Dari</div>
                    <div class="detail-value"><?php echo htmlspecialchars($flight['origin']); ?></div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Ke</div>
                    <div class="detail-value"><?php echo htmlspecialchars($flight['destination']); ?></div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Tanggal</div>
                    <div class="detail-value"><?php echo date('d/m/Y', strtotime($flight['departure_time'])); ?></div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Waktu</div>
                    <div class="detail-value"><?php echo date('H:i', strtotime($flight['departure_time'])); ?></div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Harga</div>
                    <div class="detail-value price">Rp <?php echo number_format($flight['price'], 0, ',', '.'); ?></div>
                </div>
            </div>
        </div>
        
        <?php if (isset($error)): ?>
            <div class="error">
                <strong>❌ Error:</strong><br>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" id="bookingForm">
            <div class="form-group">
                <label>Nama Lengkap Penumpang <span>*</span></label>
                <input type="text" 
                       name="passenger_name" 
                       required 
                       placeholder="Contoh: John Doe"
                       pattern="[A-Za-z\s]{3,}"
                       title="Nama harus minimal 3 karakter dan hanya huruf"
                       value="<?php echo isset($_POST['passenger_name']) ? htmlspecialchars($_POST['passenger_name']) : ''; ?>">
                <small style="color: #999; font-size: 12px;">Nama sesuai KTP/Paspor</small>
            </div>
            
            <div class="form-group">
                <label>Usia <span>*</span></label>
                <input type="number" 
                       name="passenger_age" 
                       required 
                       min="1" 
                       max="120"
                       placeholder="Masukkan usia dalam tahun"
                       value="<?php echo isset($_POST['passenger_age']) ? $_POST['passenger_age'] : ''; ?>">
            </div>
            
            <div class="form-group">
                <label>Jenis Kelamin <span>*</span></label>
                <select name="passenger_gender" required>
                    <option value="">Pilih jenis kelamin</option>
                    <option value="L" <?php echo (isset($_POST['passenger_gender']) && $_POST['passenger_gender'] == 'L') ? 'selected' : ''; ?>>Laki-laki</option>
                    <option value="P" <?php echo (isset($_POST['passenger_gender']) && $_POST['passenger_gender'] == 'P') ? 'selected' : ''; ?>>Perempuan</option>
                </select>
            </div>
            
            <button type="submit" id="submitBtn">
                <span id="btnText">Lanjutkan ke Pembayaran</span>
                <span id="btnLoading" style="display: none;">Memproses...</span>
            </button>
        </form>
        
        <a href="index.php" class="back-link">← Kembali ke Daftar Penerbangan</a>
        
        <div class="warning">
            ⚠️ Pastikan data yang diisi benar. Tiket tidak dapat diubah setelah pembayaran.
        </div>
    </div>
    
    <script>
        // Prevent double submission
        document.getElementById('bookingForm').addEventListener('submit', function(e) {
            const submitBtn = document.getElementById('submitBtn');
            const btnText = document.getElementById('btnText');
            const btnLoading = document.getElementById('btnLoading');
            
            // Disable button and show loading
            submitBtn.disabled = true;
            btnText.style.display = 'none';
            btnLoading.style.display = 'inline';
            
            // Re-enable button after 5 seconds if something wrong
            setTimeout(function() {
                if (submitBtn.disabled) {
                    submitBtn.disabled = false;
                    btnText.style.display = 'inline';
                    btnLoading.style.display = 'none';
                }
            }, 5000);
        });
        
        // Real-time validation for name
        document.querySelector('input[name="passenger_name"]').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^A-Za-z\s]/g, '');
        });
        
        // Age validation
        document.querySelector('input[name="passenger_age"]').addEventListener('input', function(e) {
            let value = parseInt(this.value);
            if (value < 1) this.value = 1;
            if (value > 120) this.value = 120;
        });
    </script>
</body>
</html>