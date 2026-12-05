
<?php
session_start();

require_once '../config/database.php';

// Check voter login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'voter') {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get voter information
$stmt = $pdo->prepare("
    SELECT *
    FROM voters
    WHERE user_id = ?
");

$stmt->execute([$user_id]);
$voter = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$voter) {
    die("Voter information not found.");
}

// Get active election
$stmt = $pdo->query("
    SELECT *
    FROM elections
    WHERE status = 'published'
    AND NOW() BETWEEN start_date AND end_date
    ORDER BY election_id DESC
    LIMIT 1
");

$election = $stmt->fetch(PDO::FETCH_ASSOC);

// Count total positions
$total_positions = 0;
$votes_cast = 0;

if ($election) {

    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT position_id)
        FROM candidates
        WHERE election_id = ?
    ");

    $stmt->execute([$election['election_id']]);
    $total_positions = (int) $stmt->fetchColumn();

    // Count positions already voted for
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT position_id)
        FROM votes
        WHERE voter_id = ?
        AND election_id = ?
    ");

    $stmt->execute([
        $voter['voter_id'],
        $election['election_id']
    ]);

    $votes_cast = (int) $stmt->fetchColumn();
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Voter Dashboard</title>

    <link rel="stylesheet" href="../assets/style.css">
</head>

<body>

<div class="container">

    <h1>Voter Dashboard</h1>

    <p>
        Welcome,
        <strong>
            <?= htmlspecialchars($voter['first_name'] . ' ' . $voter['last_name']) ?>
        </strong>
    </p>

    <hr>

    <h2>My Information</h2>

    <p>
        <strong>Voter Number:</strong>
        <?= htmlspecialchars($voter['voter_number']) ?>
    </p>

    <p>
        <strong>Name:</strong>
        <?= htmlspecialchars($voter['first_name'] . ' ' . $voter['last_name']) ?>
    </p>

    <p>
        <strong>Age:</strong>
        <?= htmlspecialchars($voter['age'] ?? '') ?>
    </p>

    <p>
        <strong>Address:</strong>
        <?= htmlspecialchars($voter['address'] ?? '') ?>
    </p>

    <p>
        <strong>Civil Status:</strong>
        <?= htmlspecialchars($voter['civil_status'] ?? '') ?>
    </p>

    <p>
        <strong>Course:</strong>
        <?= htmlspecialchars($voter['course']) ?>
    </p>

    <p>
        <strong>Year Level:</strong>
        <?= htmlspecialchars($voter['year_level']) ?>
    </p>

    <hr>

    <h2>Election Information</h2>

    <?php if ($election): ?>

        <h3>
            <?= htmlspecialchars($election['election_name']) ?>
        </h3>

        <p>
            <strong>Status:</strong> Published
        </p>

        <p>
            <strong>Start:</strong>
            <?= htmlspecialchars($election['start_date']) ?>
        </p>

        <p>
            <strong>End:</strong>
            <?= htmlspecialchars($election['end_date']) ?>
        </p>

        <hr>

        <h2>Voting Progress</h2>

        <p>
            Votes Submitted:
            <?= $votes_cast ?> / <?= $total_positions ?>
        </p>

        <?php if ($total_positions > 0 && $votes_cast >= $total_positions): ?>

            <p style="color: green;">
                You have completed voting for all positions.
            </p>

        <?php else: ?>

            <p>
                You still have positions to vote for.
            </p>

            <a href="vote.php">
                <button type="button">Vote Now</button>
            </a>

        <?php endif; ?>

    <?php else: ?>

        <p>No active election is currently available.</p>

    <?php endif; ?>

    <hr>

    <h2>Navigation</h2>

    <p>
        <a href="dashboard.php">Dashboard</a>
    </p>

    <p>
        <a href="vote.php">Voting Page</a>
    </p>

    <p>
        <a href="../auth/logout.php">Logout</a>
    </p>

    <p>
    <a href="history.php">Voting History</a>

    <p><a href="../auth/change-password.php">Change Password</a></p>
</p>

</div>

</body>
</html>
