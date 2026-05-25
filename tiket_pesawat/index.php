<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Ambil data penerbangan
$query = "SELECT * FROM flights WHERE departure_time > NOW() AND status = 'active' ORDER BY departure_time ASC";
$flights = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Tiket Pesawat</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .user-info {
            display: flex;
            gap: 20px;
            align-items: center;
        }
        .logout {
            background: rgba(255,255,255,0.2);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
        }
        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }
        .flight-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        .flight-card:hover {
            transform: translateY(-5px);
        }
        .flight-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
        }
        .airline {
            font-size: 20px;
            font-weight: bold;
            color: #667eea;
        }
        .flight-code {
            color: #999;
        }
        .flight-details {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 20px 0;
        }
        .route {
            display: flex;
            align-items: center;
            gap: 30px;
        }
        .origin, .destination {
            text-align: center;
        }
        .city {
            font-size: 18px;
            font-weight: bold;
        }
        .time {
            color: #666;
            margin-top: 5px;
        }
        .arrow {
            font-size: 24px;
            color: #667eea;
        }
        .price {
            font-size: 24px;
            font-weight: bold;
            color: #e53e3e;
        }
        .seats {
            color: #666;
            margin-top: 10px;
        }
        .book-btn {
            background: #667eea;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            transition: background 0.3s;
        }
        .book-btn:hover {
            background: #5a67d8;
        }
        .book-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
        }
        @media (max-width: 768px) {
            .flight-details {
                flex-direction: column;
                gap: 15px;
            }
            .route {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>✈️ Airline Ticket System</h1>
        <div class="user-info">
            <span>Halo, <?php echo $_SESSION['full_name']; ?></span>
            <a href="my_bookings.php" class="logout" style="background: #48bb78;">Tiket Saya</a>
            <a href="logout.php" class="logout">Logout</a>
        </div>
    </div>
    
    <div class="container">
        <h2>Daftar Penerbangan Tersedia</h2>
        <br>
        <?php if (mysqli_num_rows($flights) > 0): ?>
            <?php while($flight = mysqli_fetch_assoc($flights)): ?>
                <div class="flight-card">
                    <div class="flight-header">
                        <div>
                            <span class="airline"><?php echo $flight['airline']; ?></span>
                            <span class="flight-code"> (<?php echo $flight['flight_code']; ?>)</span>
                        </div>
                        <div class="seats">
                            Kursi tersedia: <?php echo $flight['available_seats']; ?>/<?php echo $flight['total_seats']; ?>
                        </div>
                    </div>
                    <div class="flight-details">
                        <div class="route">
                            <div class="origin">
                                <div class="city"><?php echo $flight['origin']; ?></div>
                                <div class="time"><?php echo date('d/m/Y H:i', strtotime($flight['departure_time'])); ?></div>
                            </div>
                            <div class="arrow">→</div>
                            <div class="destination">
                                <div class="city"><?php echo $flight['destination']; ?></div>
                                <div class="time"><?php echo date('d/m/Y H:i', strtotime($flight['arrival_time'])); ?></div>
                            </div>
                        </div>
                        <div class="price">
                            Rp <?php echo number_format($flight['price'], 0, ',', '.'); ?>
                        </div>
                        <button class="book-btn" onclick="bookFlight(<?php echo $flight['id']; ?>, '<?php echo $flight['flight_code']; ?>')" <?php echo $flight['available_seats'] <= 0 ? 'disabled' : ''; ?>>
                            <?php echo $flight['available_seats'] > 0 ? 'Pesan Tiket' : 'Habis'; ?>
                        </button>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p>Tidak ada penerbangan tersedia saat ini.</p>
        <?php endif; ?>
    </div>

    <script>
        function bookFlight(flightId, flightCode) {
            window.location.href = `booking.php?flight_id=${flightId}&code=${flightCode}`;
        }
    </script>
</body>
</html>