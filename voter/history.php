
<?php
session_start();

require_once '../config/database.php';

// Check voter login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'voter') {
    header("Location: ../auth/login.php");
    exit();
}

// Get voter ID
$stmt = $pdo->prepare("
    SELECT voter_id, first_name, last_name
    FROM voters
    WHERE user_id = ?
");

$stmt->execute([$_SESSION['user_id']]);
$voter = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$voter) {
    die("Voter record not found.");
}

// Get voting history
$stmt = $pdo->prepare("
    SELECT
        e.election_name,
        p.position_name,
        v.voted_at
    FROM votes v
    INNER JOIN elections e
        ON v.election_id = e.election_id
    INNER JOIN positions p
        ON v.position_id = p.position_id
    WHERE v.voter_id = ?
    ORDER BY v.voted_at DESC
");

$stmt->execute([$voter['voter_id']]);
$history = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voting History</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>

<body>

<div class="container">

    <h1>My Voting History</h1>

    <p>
        Voter:
        <strong>
            <?= htmlspecialchars($voter['first_name'] . ' ' . $voter['last_name']) ?>
        </strong>
    </p>

    <a href="dashboard.php">Back to Dashboard</a>

    <hr>

    <?php if (empty($history)): ?>

        <p>You have no voting history yet.</p>

    <?php else: ?>

        <table border="1" cellpadding="10" cellspacing="0" width="100%">

            <thead>
                <tr>
                    <th>Election</th>
                    <th>Position</th>
                    <th>Date Voted</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($history as $record): ?>

                    <tr>
                        <td>
                            <?= htmlspecialchars($record['election_name']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($record['position_name']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($record['voted_at']) ?>
                        </td>
                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    <?php endif; ?>

</div>

</body>
</html>
