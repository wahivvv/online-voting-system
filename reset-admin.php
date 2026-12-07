
<?php
require_once "config/database.php";

$username = "admin";
$password = "Admin@12345";
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// Check if admin already exists
$stmt = $pdo->prepare("
    SELECT user_id FROM users
    WHERE username = ?
");
$stmt->execute([$username]);

$admin = $stmt->fetch(PDO::FETCH_ASSOC);

if ($admin) {

    // Update existing admin
    $stmt = $pdo->prepare("
        UPDATE users
        SET password = ?,
            role = 'admin',
            account_status = 'active'
        WHERE user_id = ?
    ");

    $stmt->execute([
        $hashedPassword,
        $admin['user_id']
    ]);

} else {

    // Create admin if it does not exist
    $stmt = $pdo->prepare("
        INSERT INTO users
        (username, email, password, role, account_status)
        VALUES (?, ?, ?, 'admin', 'active')
    ");

    $stmt->execute([
        $username,
        'admin@local.invalid',
        $hashedPassword
    ]);
}

echo "Admin account successfully created or updated!";
echo "<br>Username: admin";
echo "<br>Password: Admin@12345";
?>
