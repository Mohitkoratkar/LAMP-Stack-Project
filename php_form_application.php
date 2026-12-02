<?php
// Replace with your actual AWS RDS MySQL credentials before deploying on EC2
$db_host = "YOUR_RDS_ENDPOINT";
$db_name = "pocdb";
$db_user = "YOUR_RDS_USERNAME";
$db_pass = "YOUR_RDS_PASSWORD";
$db_port = 3306;

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$status = "";
$records = [];

try {
    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name, $db_port);
    $conn->set_charset("utf8mb4");

    $conn->query("
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email_id VARCHAR(150) NOT NULL,
            phone_no VARCHAR(20) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $stmt = $conn->prepare("INSERT INTO users (name, email_id, phone_no) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $_POST["name"], $_POST["email_id"], $_POST["phone_no"]);
        if ($stmt->execute()) {
            $status = "SUCCESS: Data inserted into RDS MySQL successfully.";
        }
        $stmt->close();
    }

    $result = $conn->query("SELECT * FROM users ORDER BY id DESC LIMIT 10");
    while ($row = $result->fetch_assoc()) {
        $records[] = $row;
    }
    $conn->close();
} catch (Exception $e) {
    $status = "ERROR: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>AWS EC2 to RDS MySQL POC</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f4; margin: 40px; }
        .box { background: white; padding: 25px; max-width: 700px; margin: auto; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        input { width: 100%; padding: 10px; margin: 8px 0; box-sizing: border-box; }
        button { padding: 10px 20px; background: #ff9900; color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: bold; }
        button:hover { background: #e68a00; }
        .msg { margin-top: 15px; font-weight: bold; }
        .msg.success { color: green; }
        .msg.error { color: red; }
        table { width: 100%; margin-top: 20px; border-collapse: collapse; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background: #232f3e; color: white; }
    </style>
</head>
<body>
<div class="box">
    <h2>AWS EC2 to RDS MySQL POC</h2>
    <form method="POST">
        <label>Name</label>
        <input type="text" name="name" placeholder="Enter Name" required>
        <label>Email ID</label>
        <input type="email" name="email_id" placeholder="Enter Email" required>
        <label>Phone Number</label>
        <input type="text" name="phone_no" placeholder="Enter Phone Number" required>
        <button type="submit">Submit Data to RDS</button>
    </form>

    <?php if ($status): ?>
        <p class="msg <?php echo strpos($status, 'SUCCESS') === 0 ? 'success' : 'error'; ?>">
            <?php echo htmlspecialchars($status); ?>
        </p>
    <?php endif; ?>

    <h3>Latest Data from RDS MySQL</h3>
    <table>
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Email ID</th>
            <th>Phone No</th>
            <th>Created At</th>
        </tr>
        <?php foreach ($records as $row): ?>
        <tr>
            <td><?php echo (int)$row["id"]; ?></td>
            <td><?php echo htmlspecialchars($row["name"]); ?></td>
            <td><?php echo htmlspecialchars($row["email_id"]); ?></td>
            <td><?php echo htmlspecialchars($row["phone_no"]); ?></td>
            <td><?php echo htmlspecialchars($row["created_at"]); ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>
</body>
</html>