
<?php
session_start();

require_once '../config/database.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$message = "";
$success = false;

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Process password change
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Invalid request.");
    }

    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (
        $current_password === '' ||
        $new_password === '' ||
        $confirm_password === ''
    ) {
        $message = "Please complete all fields.";
    } elseif (strlen($new_password) < 8) {
        $message = "New password must be at least 8 characters.";
    } elseif ($new_password !== $confirm_password) {
        $message = "New passwords do not match.";
    } else {

        // Get current password
        $stmt = $pdo->prepare("
            SELECT password
            FROM users
            WHERE user_id = ?
        ");

        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($current_password, $user['password'])) {

            $message = "Current password is incorrect.";

        } else {

            // Hash new password
            $hashed_password = password_hash(
                $new_password,
                PASSWORD_DEFAULT
            );

            // Update password
            $stmt = $pdo->prepare("
                UPDATE users
                SET password = ?
                WHERE user_id = ?
            ");

            $stmt->execute([
                $hashed_password,
                $_SESSION['user_id']
            ]);

            $message = "Password changed successfully.";
            $success = true;

            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Change Password</title>

    <link rel="stylesheet" href="../assets/style.css">
</head>

<body>

<div class="container">

    <h1>Change Password</h1>

    <?php if ($message): ?>

        <p style="color: <?= $success ? 'green' : 'red' ?>;">
            <?= htmlspecialchars($message) ?>
        </p>

    <?php endif; ?>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
        >

        <label>Current Password:</label><br>

        <input
            type="password"
            name="current_password"
            required
        >

        <br><br>

        <label>New Password:</label><br>

        <input
            type="password"
            name="new_password"
            minlength="8"
            required
        >

        <br><br>

        <label>Confirm New Password:</label><br>

        <input
            type="password"
            name="confirm_password"
            minlength="8"
            required
        >

        <br><br>

        <button type="submit">
            Change Password
        </button>

    </form>

    <hr>

    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>

        <a href="../admin/dashboard.php">Back to Dashboard</a>

    <?php else: ?>

        <a href="../voter/dashboard.php">Back to Dashboard</a>

    <?php endif; ?>

</div>

</body>
</html>
