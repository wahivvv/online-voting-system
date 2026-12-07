
<?php
session_start();

require_once "../config/database.php";

// ADMIN ACCESS
if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "admin"
) {
    header("Location: ../auth/login.php");
    exit;
}

$message = "";
$error = "";

// CSRF TOKEN
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// SAVE SETTINGS
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals(
        $_SESSION["csrf_token"],
        $_POST["csrf_token"] ?? ""
    )) {
        exit("Invalid request.");
    }

    $systemName = trim($_POST["system_name"] ?? "");
    $schoolName = trim($_POST["school_name"] ?? "");
    $description = trim($_POST["system_description"] ?? "");
    $contactEmail = trim($_POST["contact_email"] ?? "");

    if (
        $systemName === "" ||
        $schoolName === "" ||
        $description === "" ||
        !filter_var($contactEmail, FILTER_VALIDATE_EMAIL)
    ) {
        $error = "Please complete all fields correctly.";
    } else {

        try {
            $pdo->beginTransaction();

            $settings = [
                "system_name" => $systemName,
                "school_name" => $schoolName,
                "system_description" => $description,
                "contact_email" => $contactEmail
            ];

            $stmt = $pdo->prepare("
                INSERT INTO system_settings
                    (setting_key, setting_value)
                VALUES (?, ?)
                ON DUPLICATE KEY UPDATE
                    setting_value = VALUES(setting_value)
            ");

            foreach ($settings as $key => $value) {
                $stmt->execute([$key, $value]);
            }

            $pdo->commit();

            $message = "System settings updated successfully!";

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = "Unable to save system settings.";
        }
    }
}

// GET SETTINGS
$stmt = $pdo->query("
    SELECT setting_key, setting_value
    FROM system_settings
");

$settings = [];

foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $settings[$row["setting_key"]] = $row["setting_value"];
}

function e($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>System Settings</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>

<body>

<h1>System Settings</h1>

<nav>
    <a href="dashboard.php">Dashboard</a> |
    <a href="voters.php">Voters</a> |
    <a href="candidates.php">Candidates</a> |
    <a href="elections.php">Elections</a> |
    <a href="activity-logs.php">Activity Logs</a> |
    <a href="../auth/logout.php">Logout</a>
</nav>

<hr>

<?php if ($message): ?>
    <p style="color:green;">
        <?= e($message) ?>
    </p>
<?php endif; ?>

<?php if ($error): ?>
    <p style="color:red;">
        <?= e($error) ?>
    </p>
<?php endif; ?>

<h2>General Settings</h2>

<form method="POST">

    <input
        type="hidden"
        name="csrf_token"
        value="<?= e($_SESSION["csrf_token"]) ?>"
    >

    <label>System Name:</label><br>
    <input
        type="text"
        name="system_name"
        value="<?= e($settings["system_name"] ?? "") ?>"
        required
    >
    <br><br>

    <label>School Name:</label><br>
    <input
        type="text"
        name="school_name"
        value="<?= e($settings["school_name"] ?? "") ?>"
        required
    >
    <br><br>

    <label>System Description:</label><br>
    <textarea
        name="system_description"
        required
    ><?= e($settings["system_description"] ?? "") ?></textarea>
    <br><br>

    <label>Contact Email:</label><br>
    <input
        type="email"
        name="contact_email"
        value="<?= e($settings["contact_email"] ?? "") ?>"
        required
    >
    <br><br>

    <button type="submit">Save Settings</button>

</form>

<hr>

<h2>Current System Information</h2>

<p>
    <strong>System Name:</strong>
    <?= e($settings["system_name"] ?? "") ?>
</p>

<p>
    <strong>School Name:</strong>
    <?= e($settings["school_name"] ?? "") ?>
</p>

<p>
    <strong>Description:</strong>
    <?= e($settings["system_description"] ?? "") ?>
</p>

<p>
    <strong>Contact Email:</strong>
    <?= e($settings["contact_email"] ?? "") ?>
</p>

</body>
</html>
