<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$booking_code = $_GET['booking_code'];
$query = "SELECT b.*, f.*, u.full_name, u.email, u.phone 
          FROM bookings b 
          JOIN flights f ON b.flight_id = f.id 
          JOIN users u ON b.user_id = u.id 
          WHERE b.booking_code = '$booking_code'";
$result = mysqli_query($conn, $query);
$ticket = mysqli_fetch_assoc($result);

if (!$ticket || $ticket['payment_status'] != 'paid') {
    header('Location: index.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Ticket Penerbangan</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
            padding: 40px 20px;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .ticket {
            max-width: 800px;
            width: 100%;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            overflow: hidden;
        }
        .ticket-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            text-align: center;
        }
        .ticket-header h1 {
            font-size: 24px;
        }
        .ticket-header p {
            margin-top: 5px;
            opacity: 0.9;
        }
        .ticket-body {
            padding: 30px;
        }
        .section {
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 1px dashed #e0e0e0;
        }
        .section-title {
            font-size: 14px;
            color: #999;
            margin-bottom: 10px;
            text-transform: uppercase;
        }
        .passenger-info {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }
        .info-item {
            margin-bottom: 10px;
        }
        .info-label {
            font-size: 12px;
            color: #999;
        }
        .info-value {
            font-size: 18px;
            font-weight: bold;
            color: #333;
        }
        .flight-route {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 20px 0;
        }
        .airport {
            text-align: center;
            flex: 1;
        }
        .airport-code {
            font-size: 20px;
            font-weight: bold;
            color: #667eea;
        }
        .airport-name {
            font-size: 14px;
            color: #666;
            margin-top: 5px;
        }
        .flight-time {
            font-size: 12px;
            color: #999;
            margin-top: 5px;
        }
        .flight-arrow {
            font-size: 24px;
            color: #667eea;
            margin: 0 20px;
        }
        .barcode {
            text-align: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #e0e0e0;
        }
        .booking-code {
            font-size: 24px;
            font-weight: bold;
            letter-spacing: 3px;
            color: #333;
            text-align: center;
            margin: 10px 0;
        }
        .btn-print {
            background: #667eea;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            margin-top: 20px;
            width: 100%;
        }
        .btn-print:hover {
            background: #5a67d8;
        }
        @media print {
            body {
                background: white;
                padding: 0;
            }
            .btn-print {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="ticket" id="ticket">
        <div class="ticket-header">
            <h1>✈️ E-TICKET BOARDING PASS</h1>
            <p><?php echo $ticket['airline']; ?></p>
        </div>
        <div class="ticket-body">
            <div class="section">
                <div class="section-title">INFORMASI PENUMPANG</div>
                <div class="passenger-info">
                    <div class="info-item">
                        <div class="info-label">Nama Lengkap</div>
                        <div class="info-value"><?php echo $ticket['passenger_name']; ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Kode Booking</div>
                        <div class="info-value"><?php echo $ticket['booking_code']; ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Nomor Kursi</div>
                        <div class="info-value"><?php echo $ticket['seat_number']; ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Usia</div>
                        <div class="info-value"><?php echo $ticket['passenger_age']; ?> tahun</div>
                    </div>
                </div>
            </div>
            
            <div class="section">
                <div class="section-title">INFORMASI PENERBANGAN</div>
                <div class="flight-route">
                    <div class="airport">
                        <div class="airport-code"><?php echo explode(' ', $ticket['origin'])[0]; ?></div>
                        <div class="airport-name"><?php echo $ticket['origin']; ?></div>
                        <div class="flight-time"><?php echo date('d/m/Y H:i', strtotime($ticket['departure_time'])); ?></div>
                    </div>
                    <div class="flight-arrow">✈️</div>
                    <div class="airport">
                        <div class="airport-code"><?php echo explode(' ', $ticket['destination'])[0]; ?></div>
                        <div class="airport-name"><?php echo $ticket['destination']; ?></div>
                        <div class="flight-time"><?php echo date('d/m/Y