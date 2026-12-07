
<?php
session_start();

require_once '../config/database.php';

// Admin access protection
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// Count voters
$total_voters = $pdo->query("
    SELECT COUNT(*) FROM voters
")->fetchColumn();

// Count candidates
$total_candidates = $pdo->query("
    SELECT COUNT(*) FROM candidates
")->fetchColumn();

// Count elections
$total_elections = $pdo->query("
    SELECT COUNT(*) FROM elections
")->fetchColumn();

// Count votes
$total_votes = $pdo->query("
    SELECT COUNT(*) FROM votes
")->fetchColumn();

// Get elections
$stmt = $pdo->query("
    SELECT *
    FROM elections
    ORDER BY election_id DESC
");

$elections = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard</title>

    <link rel="stylesheet" href="../assets/style.css">
</head>

<body>

<div class="container">

    <h1>Admin Dashboard</h1>

    <p>
        Welcome,
        <strong>
            <?= htmlspecialchars($_SESSION['username']) ?>
        </strong>
    </p>

    <hr>

    <h2>System Overview</h2>

    <div class="dashboard-stats">

        <div class="stat-card">
            <h3>Total Voters</h3>
            <p><?= (int)$total_voters ?></p>
        </div>

        <div class="stat-card">
            <h3>Total Candidates</h3>
            <p><?= (int)$total_candidates ?></p>
        </div>

        <div class="stat-card">
            <h3>Total Elections</h3>
            <p><?= (int)$total_elections ?></p>
        </div>

        <div class="stat-card">
            <h3>Total Votes</h3>
            <p><?= (int)$total_votes ?></p>
        </div>

    </div>

    <hr>

    <h2>Management</h2>

    <p><a href="voters.php">Manage Voters</a></p>

    <p><a href="candidates.php">Manage Candidates</a></p>

    <p><a href="results.php">View Election Results</a></p>

    <p><a href="elections.php">Manage Elections</a></p>

    <p><a href="positions.php">Manage Positions</a></p>

    <p><a href="account-status.php">Manage Voter Accounts</a></p>

    <p><a href="../auth/change-password.php">Change Password</a></p>

    <p><a href="settings.php">System Settings</a></p>

    <hr>

    <h2>Election List</h2>

    <?php if (empty($elections)): ?>

        <p>No elections have been created.</p>

    <?php else: ?>

        <table border="1" cellpadding="10" cellspacing="0" width="100%">

            <thead>
                <tr>
                    <th>Election Name</th>
                    <th>Start Date</th>
                    <th>End Date</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($elections as $election): ?>

                    <tr>

                        <td>
                            <?= htmlspecialchars($election['election_name']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($election['start_date']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($election['end_date']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(ucfirst($election['status'])) ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    <?php endif; ?>

    <hr>

    <p>
        <a href="../auth/logout.php">Logout</a>
    </p>

</div>

</body>
</html>
