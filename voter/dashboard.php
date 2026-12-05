
<?php
session_start();

require_once '../config/database.php';

// Check voter access
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'voter') {
    header('Location: ../auth/login.php');
    exit;
}

// Get voter information
$stmt = $pdo->prepare("
    SELECT *
    FROM voters
    WHERE user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$voter = $stmt->fetch(PDO::FETCH_ASSOC);

// Check voter profile
if (!$voter) {
    exit('Voter profile not found. Please contact the administrator.');
}

// Get current election
$stmt = $pdo->query("
    SELECT *
    FROM elections
    WHERE status = 'published'
    AND start_date <= NOW()
    AND end_date >= NOW()
    ORDER BY election_id DESC
    LIMIT 1
");
$election = $stmt->fetch(PDO::FETCH_ASSOC);

// Count votes submitted by this voter
$totalVotes = 0;

if ($election) {
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM votes
        WHERE voter_id = ?
        AND election_id = ?
    ");

    $stmt->execute([
        $voter['voter_id'],
        $election['election_id']
    ]);

    $totalVotes = $stmt->fetchColumn();
}

// Escape output
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Voter Dashboard</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<h1>Voter Dashboard</h1>

<p>Welcome, <?= e($voter['first_name']) ?>!</p>

<nav>
    <a href="dashboard.php">Dashboard</a> |
    <a href="vote.php">Vote</a> |
    <a href="../auth/logout.php">Logout</a>
</nav>

<hr>

<h2>My Information</h2>

<p>
    Voter Number:
    <?= e($voter['voter_number']) ?>
</p>

<p>
    Name:
    <?= e($voter['first_name'] . ' ' . $voter['last_name']) ?>
</p>

<p>
    Course:
    <?= e($voter['course']) ?>
</p>

<p>
    Year Level:
    <?= e($voter['year_level']) ?>
</p>

<hr>

<h2>Current Election</h2>

<?php if ($election): ?>

    <h3><?= e($election['election_name']) ?></h3>

    <p><?= e($election['description']) ?></p>

    <p>
        Election Ends:
        <?= e($election['end_date']) ?>
    </p>

    <p>
        Positions already voted for:
        <?= e($totalVotes) ?>
    </p>

    <a href="vote.php">Go to Voting Page</a>

<?php else: ?>

    <p>There is currently no active election.</p>

<?php endif; ?>

</body>
</html>
