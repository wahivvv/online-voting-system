


<?php
session_start();

require_once '../config/database.php';

// Check admin access
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

// Get dashboard statistics
$totalVoters = $pdo->query(
    "SELECT COUNT(*) FROM voters"
)->fetchColumn();

$totalCandidates = $pdo->query(
    "SELECT COUNT(*) FROM candidates"
)->fetchColumn();

$totalElections = $pdo->query(
    "SELECT COUNT(*) FROM elections"
)->fetchColumn();

$totalVotes = $pdo->query(
    "SELECT COUNT(*) FROM votes"
)->fetchColumn();

// Get elections
$stmt = $pdo->query(
    "SELECT * FROM elections ORDER BY election_id DESC"
);
$elections = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Escape output
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<h1>Admin Dashboard</h1>

<p>Welcome, <?= e($_SESSION['username']) ?>!</p>

<nav>
    <a href="dashboard.php">Dashboard</a> |
    <a href="voters.php">Manage Voters</a> |
    <a href="candidates.php">Manage Candidates</a> |
    <a href="results.php">Election Results</a> |
    <a href="../auth/logout.php">Logout</a>
</nav>

<hr>

<h2>System Overview</h2>

<p>Total Voters: <?= e($totalVoters) ?></p>
<p>Total Candidates: <?= e($totalCandidates) ?></p>
<p>Total Elections: <?= e($totalElections) ?></p>
<p>Total Votes: <?= e($totalVotes) ?></p>

<hr>

<h2>Election List</h2>

<table border="1" cellpadding="8">
    <tr>
        <th>Election Name</th>
        <th>Start Date</th>
        <th>End Date</th>
        <th>Status</th>
    </tr>

    <?php foreach ($elections as $election): ?>
        <tr>
            <td><?= e($election['election_name']) ?></td>
            <td><?= e($election['start_date']) ?></td>
            <td><?= e($election['end_date']) ?></td>
            <td><?= e($election['status']) ?></td>
        </tr>
    <?php endforeach; ?>

    <?php if (empty($elections)): ?>
        <tr>
            <td colspan="4">No elections available.</td>
        </tr>
    <?php endif; ?>
</table>

</body>
</html>
