
<?php
session_start();

require_once '../config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'voter') {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get voter information
$stmt = $pdo->prepare("
    SELECT voter_id, first_name, last_name
    FROM voters
    WHERE user_id = ?
");
$stmt->execute([$user_id]);
$voter = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$voter) {
    die("Voter record not found.");
}

$voter_id = $voter['voter_id'];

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

$message = "";

// Submit votes
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $election) {

    // Verify CSRF token
    if (
        !isset($_POST['csrf_token'], $_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Invalid request.");
    }

    $selected_votes = $_POST['votes'] ?? [];

    if (!is_array($selected_votes) || empty($selected_votes)) {
        $message = "Please select a candidate for each position.";
    } else {
        try {
            $pdo->beginTransaction();

            foreach ($selected_votes as $position_id => $candidate_id) {

                $position_id = filter_var($position_id, FILTER_VALIDATE_INT);
                $candidate_id = filter_var($candidate_id, FILTER_VALIDATE_INT);

                if (!$position_id || !$candidate_id) {
                    throw new Exception("Invalid candidate selection.");
                }

                // Check if candidate belongs to this election and position
                $check = $pdo->prepare("
                    SELECT candidate_id
                    FROM candidates
                    WHERE candidate_id = ?
                    AND position_id = ?
                    AND election_id = ?
                ");

                $check->execute([
                    $candidate_id,
                    $position_id,
                    $election['election_id']
                ]);

                if (!$check->fetch()) {
                    throw new Exception("Invalid candidate selection.");
                }

                // Save vote
                $insert = $pdo->prepare("
                    INSERT INTO votes (
                        election_id,
                        position_id,
                        candidate_id,
                        voter_id,
                        voted_at
                    )
                    VALUES (?, ?, ?, ?, NOW())
                ");

                $insert->execute([
                    $election['election_id'],
                    $position_id,
                    $candidate_id,
                    $voter_id
                ]);
            }

            $pdo->commit();

            unset($_SESSION['csrf_token']);

            header("Location: vote.php?success=1");
            exit();

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $message = "Unable to submit votes. You may have already voted for one or more positions.";
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $message = $e->getMessage();
        }
    }
}

// Generate CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Check if voter has already voted
$already_voted = [];

if ($election) {
    $stmt = $pdo->prepare("
        SELECT position_id
        FROM votes
        WHERE voter_id = ?
        AND election_id = ?
    ");

    $stmt->execute([
        $voter_id,
        $election['election_id']
    ]);

    $already_voted = $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// Get positions and candidates
$positions = [];

if ($election) {
    $stmt = $pdo->prepare("
        SELECT
            p.position_id,
            p.position_name,
            c.candidate_id,
            c.first_name,
            c.last_name,
            c.party_name,
            c.biography
        FROM positions p
        LEFT JOIN candidates c
            ON p.position_id = c.position_id
            AND c.election_id = ?
        ORDER BY p.position_id, c.last_name
    ");

    $stmt->execute([$election['election_id']]);

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $positions[$row['position_id']]['name'] = $row['position_name'];

        if ($row['candidate_id']) {
            $positions[$row['position_id']]['candidates'][] = $row;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cast Your Vote</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<div class="container">

    <h1>Cast Your Vote</h1>

    <p>
        Welcome,
        <?= htmlspecialchars($voter['first_name'] . ' ' . $voter['last_name']) ?>
    </p>

    <a href="dashboard.php">Back to Dashboard</a>

    <?php if (isset($_GET['success'])): ?>
        <p style="color: green;">
            Your votes were submitted successfully.
        </p>
    <?php endif; ?>

    <?php if ($message): ?>
        <p style="color: red;">
            <?= htmlspecialchars($message) ?>
        </p>
    <?php endif; ?>

    <?php if (!$election): ?>

        <p>No active election is currently available.</p>

    <?php else: ?>

        <h2>
            <?= htmlspecialchars($election['election_name']) ?>
        </h2>

        <?php if (count($already_voted) === count($positions) && count($positions) > 0): ?>

            <p>You have already submitted your votes for all positions.</p>

        <?php else: ?>

            <form method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
                >

                <?php foreach ($positions as $position_id => $position): ?>

                    <section class="position">

                        <h3>
                            <?= htmlspecialchars($position['name']) ?>
                        </h3>

                        <?php if (in_array($position_id, $already_voted)): ?>

                            <p>You have already voted for this position.</p>

                        <?php elseif (!empty($position['candidates'])): ?>

                            <?php foreach ($position['candidates'] as $candidate): ?>

                                <div class="candidate">

                                    <label>
                                        <input
                                            type="radio"
                                            name="votes[<?= (int)$position_id ?>]"
                                            value="<?= (int)$candidate['candidate_id'] ?>"
                                            required
                                        >

                                        <strong>
                                            <?= htmlspecialchars(
                                                $candidate['first_name'] . ' ' .
                                                $candidate['last_name']
                                            ) ?>
                                        </strong>

                                        <br>

                                        Party:
                                        <?= htmlspecialchars($candidate['party_name'] ?? 'Independent') ?>

                                        <br>

                                        <?= htmlspecialchars($candidate['biography'] ?? '') ?>

                                    </label>

                                </div>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <p>No candidates available for this position.</p>

                        <?php endif; ?>

                    </section>

                    <hr>

                <?php endforeach; ?>

                <button type="submit">
                    Submit Votes
                </button>

            </form>

        <?php endif; ?>

    <?php endif; ?>
                                
</div>

</body>
</html>
