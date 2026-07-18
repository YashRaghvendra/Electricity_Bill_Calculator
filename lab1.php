<?php
// Database Configuration Settings
$env = parse_ini_file('.env');
$db_host = "localhost";
$db_user = "root";       // Change if your MySQL user is different
$db_pass = $env['DB_PASSWORD'];           // Add your MySQL password here if you have one
$db_name = "utility_db";

$bill_output = "";

// Check if the form is submitted via POST method
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['calculate-bill'])) {
    
    // Sanitize and collect user inputs
    $name = htmlspecialchars(trim($_POST['username']));
    $address = htmlspecialchars(trim($_POST['address']));
    $units = floatval($_POST['units']);

    // Validate that units are not negative
    if ($units < 0) {
        $bill_output = "<div class='error'>Units consumed cannot be negative.</div>";
    } else {
        // Calculate bill using the slab system
        $total_bill = calculate_electricity_bill($units);
        
        // --- DATABASE INSERTION LOGIC ---
        try {
            // Establish PDO database connection
            $conn = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
            $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            // Prepare SQL Insert Statement
            $sql = "INSERT INTO electricity_bills (customer_name, address, units_consumed, total_bill) 
                    VALUES (:name, :address, :units, :total_bill)";
            
            $stmt = $conn->prepare($sql);
            
            // Bind parameters to avoid SQL injection
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':address', $address);
            $stmt->bindParam(':units', $units);
            $stmt->bindParam(':total_bill', $total_bill);
            
            // Execute the statement
            $stmt->execute();
            
            $db_status_msg = "<p style='color: green; font-size: 12px;'>✓ Invoice saved successfully to database.</p>";
        } catch (PDOException $e) {
            $db_status_msg = "<p style='color: red; font-size: 12px;'>❌ Database Error: " . $e->getMessage() . "</p>";
        }
        // --------------------------------

        // Format the output display
        $bill_output = "
            <div class='invoice'>
                <h3>⚡ Electricity Bill Invoice</h3>
                <p><strong>Customer Name:</strong> $name</p>
                <p><strong>Service Address:</strong> $address</p>
                <p><strong>Units Consumed:</strong> " . number_format($units, 2) . " kWh</p>
                <hr>
                <p class='total'><strong>Total Amount Due:</strong> $" . number_format($total_bill, 2) . "</p>
                $db_status_msg
            </div>
        ";
    }
}

/**
 * Function to calculate electricity bill based on progressive unit slabs
 */
function calculate_electricity_bill($units) {
    $rate_slab_1 = 3.50; 
    $rate_slab_2 = 4.00; 
    $rate_slab_3 = 5.20; 
    $rate_slab_4 = 6.50; 

    $bill = 0.0;

    if ($units <= 50) {
        $bill = $units * $rate_slab_1;
    } 
    elseif ($units <= 150) {
        $bill = (50 * $rate_slab_1) + (($units - 50) * $rate_slab_2);
    } 
    elseif ($units <= 250) {
        $bill = (50 * $rate_slab_1) + (100 * $rate_slab_2) + (($units - 150) * $rate_slab_3);
    } 
    else {
        $bill = (50 * $rate_slab_1) + (100 * $rate_slab_2) + (100 * $rate_slab_3) + (($units - 250) * $rate_slab_4);
    }

    return $bill;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Electricity Bill Calculator & Database Saver</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f7f6; padding: 20px; }
        .container { max-width: 500px; background: #fff; padding: 25px; margin: 0 auto; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        h2 { text-align: center; color: #333; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; color: #555; }
        input[type="text"], input[type="number"], textarea { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        button { width: 100%; padding: 12px; background-color: #28a745; border: none; color: white; font-size: 16px; border-radius: 4px; cursor: pointer; }
        button:hover { background-color: #218838; }
        .invoice { margin-top: 20px; padding: 15px; background: #e9f7ef; border-left: 5px solid #28a745; border-radius: 4px; }
        .error { margin-top: 20px; padding: 15px; background: #fde8e8; border-left: 5px solid #e53e3e; color: #9b2c2c; border-radius: 4px; }
        .total { font-size: 18px; color: #1e7e34; margin-bottom: 5px;}
        .slab-table { width: 100%; margin-top: 20px; border-collapse: collapse; font-size: 12px; }
        .slab-table th, .slab-table td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        .slab-table th { background-color: #f2f2f2; }
    </style>
</head>
<body>

<div class="container">
    <h2>Electricity Bill Calculator</h2>
    
    <form action="" method="POST">
        <div class="form-group">
            <label for="username">Customer Name:</label>
            <input type="text" id="username" name="username" placeholder="Enter full name" required value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
        </div>
        
        <div class="form-group">
            <label for="address">Address:</label>
            <textarea id="address" name="address" rows="3" placeholder="Enter physical address" required><?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?></textarea>
        </div>
        
        <div class="form-group">
            <label for="units">Units Consumed (kWh):</label>
            <input type="number" id="units" name="units" min="0" step="0.01" placeholder="e.g. 250" required value="<?php echo isset($_POST['units']) ? htmlspecialchars($_POST['units']) : ''; ?>">
        </div>
        
        <button type="submit" name="calculate-bill">Calculate & Save Bill</button>
    </form>

    <?php echo $bill_output; ?>

    <table class="slab-table">
        <thead>
            <tr><th>Slab Range</th><th>Rate per Unit</th></tr>
        </thead>
        <tbody>
            <tr><td>First 50 Units (0 - 50)</td><td>$3.50</td></tr>
            <tr><td>Next 100 Units (51 - 150)</td><td>$4.00</td></tr>
            <tr><td>Next 100 Units (151 - 250)</td><td>$5.20</td></tr>
            <tr><td>Above 250 Units (251+)</td><td>$6.50</td></tr>
        </tbody>
    </table>
</div>

</body>
</html>
