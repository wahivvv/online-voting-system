
<?php
session_start();

require_once '../config/database.php';

// Admin access protection
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";

// Update account status
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Invalid request.");
    }

    $user_id = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
    $status = $_POST['account_status'] ?? '';

    if (
        !$user_id ||
        !in_array($status, ['active', 'inactive'], true)
    ) {
        $message = "Invalid account information.";
    } else {

        $stmt = $pdo->prepare("
            UPDATE users
            SET account_status = ?
            WHERE user_id = ?
            AND role = 'voter'
        ");

        $stmt->execute([$status, $user_id]);

        $message = "Voter account status updated successfully.";
    }
}

// Get voter accounts
$stmt = $pdo->query("
    SELECT
        u.user_id,
        u.username,
        u.account_status,
        v.voter_number,
        v.first_name,
        v.last_name,
        v.course,
        v.year_level
    FROM users u
    INNER JOIN voters v
        ON u.user_id = v.user_id
    WHERE u.role = 'voter'
    ORDER BY v.last_name ASC
");

$voters = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Voter Account Management</title>

    <link rel="stylesheet" href="../assets/style.css">
</head>

<body>

<div class="container">

    <h1>Voter Account Management</h1>

    <a href="dashboard.php">Back to Dashboard</a>

    <hr>

    <?php if ($message): ?>
        <p><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>

    <h2>Voter Accounts</h2>

    <?php if (empty($voters)): ?>

        <p>No voter accounts found.</p>

    <?php else: ?>

        <table border="1" cellpadding="10" cellspacing="0" width="100%">

            <thead>
                <tr>
                    <th>Voter Number</th>
                    <th>Name</th>
                    <th>Course</th>
                    <th>Year Level</th>
                    <th>Account Status</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($voters as $voter): ?>

                    <tr>

                        <td>
                            <?= htmlspecialchars($voter['voter_number']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $voter['first_name'] . ' ' . $voter['last_name']
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($voter['course']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($voter['year_level']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(ucfirst($voter['account_status'])) ?>
                        </td>

                        <td>

                            <form method="POST">

                                <input type="hidden" name="csrf_token"
                                    value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                <input type="hidden" name="user_id"
                                    value="<?= (int)$voter['user_id'] ?>">

                                <select name="account_status">

                                    <option value="active"
                                        <?= $voter['account_status'] === 'active' ? 'selected' : '' ?>>
                                        Active
                                    </option>

                                    <option value="inactive"
                                        <?= $voter['account_status'] === 'inactive' ? 'selected' : '' ?>>
                                        Inactive
                                    </option>

                                </select>

                                <button type="submit">
                                    Update Status
                                </button>

                            </form>

                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    <?php endif; ?>

</div>

</body>
</html>
