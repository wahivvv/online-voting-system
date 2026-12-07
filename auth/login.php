
<?php
session_start();

require_once "../config/database.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    try {

        // Check which database is being used
        $databaseName = $pdo->query("SELECT DATABASE()")->fetchColumn();

        // Find user
        $stmt = $pdo->prepare("
            SELECT
                user_id,
                username,
                password,
                role,
                account_status
            FROM users
            WHERE username = ?
            LIMIT 1
        ");

        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {

            $error = "Username not found in database: " . $databaseName;

        } elseif (!password_verify($password, $user["password"])) {

            $error = "Password does not match the stored password.";

        } elseif ($user["account_status"] !== "active") {

            $error = "Your account is inactive.";

        } elseif (!in_array($user["role"], ["admin", "voter"], true)) {

            $error = "Invalid account role.";

        } else {

            session_regenerate_id(true);

            $_SESSION["user_id"] = $user["user_id"];
            $_SESSION["username"] = $user["username"];
            $_SESSION["role"] = $user["role"];

            if ($user["role"] === "admin") {
                header("Location: ../admin/dashboard.php");
                exit;
            }

            if ($user["role"] === "voter") {
                header("Location: ../voter/dashboard.php");
                exit;
            }
        }

    } catch (PDOException $e) {

        $error = "Database error: " . $e->getMessage();

    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Online Voting Login</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<div class="login-box">

    <h2>Online Voting System</h2>

    <?php if ($error !== ""): ?>
        <p style="color:red;">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endif; ?>

    <form method="POST" action="">

        <input
            type="text"
            name="username"
            placeholder="Username"
            required
        >

        <input
            type="password"
            name="password"
            placeholder="Password"
            required
        >

        <button type="submit">Login</button>

    </form>

</div>

</body>
</html>
