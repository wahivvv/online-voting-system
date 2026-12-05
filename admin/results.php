
<?php
session_start();

require_once '../config/database.php';

// Admin access protection
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// Get elections
$stmt = $pdo->query("
    SELECT election_id, election_name, status
    FROM elections
    ORDER BY election_id DESC
");

$elections = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Selected election
$election_id = filter_input(INPUT_GET, 'election_id', FILTER_VALIDATE_INT);

if (!$election_id && !empty($elections)) {
    $election_id = $elections[0]['election_id'];
}

// Verify selected election
$selected_election = null;

foreach ($elections as $election) {
    if ($election['election_id'] == $election_id) {
        $selected_election = $election;
        break;
    }
}

$results = [];

if ($selected_election) {
    $stmt = $pdo->prepare("
        SELECT
            p.position_id,
            p.position_name,
            c.candidate_id,
            c.first_name,
            c.last_name,
            c.party_name,
            COUNT(v.vote_id) AS total_votes
        FROM positions p
        LEFT JOIN candidates c
            ON c.position_id = p.position_id
            AND c.election_id = ?
        LEFT JOIN votes v
            ON v.candidate_id = c.candidate_id
            AND v.election_id = ?
            AND v.position_id = p.position_id
        GROUP BY
            p.position_id,
            p.position_name,
            c.candidate_id,
            c.first_name,
            c.last_name,
            c.party_name
        ORDER BY
            p.position_id,
            total_votes DESC,
            c.last_name ASC
    ");

    $stmt->execute([$election_id, $election_id]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Count all submitted votes
$total_stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM votes
    WHERE election_id = ?
");

$total_stmt->execute([$election_id]);
$total_votes = $selected_election ? $total_stmt->fetchColumn() : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Election Results</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>

<body>

<div class="container">

    <h1>Election Results</h1>

    <a href="dashboard.php">Back to Dashboard</a>

    <hr>

    <?php if (empty($elections)): ?>

        <p>No elections available.</p>

    <?php else: ?>

        <form method="GET">

            <label>Select Election:</label>

            <select name="election_id" onchange="this.form.submit()">

                <?php foreach ($elections as $election): ?>

                    <option
                        value="<?= (int)$election['election_id'] ?>"
                        <?= $election['election_id'] == $election_id ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($election['election_name']) ?>
                    </option>

                <?php endforeach; ?>

            </select>

        </form>

        <?php if ($selected_election): ?>

            <h2>
                <?= htmlspecialchars($selected_election['election_name']) ?>
            </h2>

            <p>
                Election Status:
                <?= htmlspecialchars(ucfirst($selected_election['status'])) ?>
            </p>

            <h3>Total Votes: <?= (int)$total_votes ?></h3>

            <?php
            $current_position = null;
            ?>

            <?php foreach ($results as $result): ?>

                <?php if ($current_position !== $result['position_id']): ?>

                    <?php if ($current_position !== null): ?>
                        </tbody>
                        </table>
                    <?php endif; ?>

                    <h3>
                        <?= htmlspecialchars($result['position_name']) ?>
                    </h3>

                    <table border="1" cellpadding="10" cellspacing="0" width="100%">

                        <thead>
                            <tr>
                                <th>Candidate</th>
                                <th>Party</th>
                                <th>Total Votes</th>
                            </tr>
                        </thead>

                        <tbody>

                    <?php $current_position = $result['position_id']; ?>

                <?php endif; ?>

                <?php if ($result['candidate_id']): ?>

                    <tr>
                        <td>
                            <?= htmlspecialchars(
                                $result['first_name'] . ' ' . $result['last_name']
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($result['party_name'] ?? 'Independent') ?>
                        </td>

                        <td>
                            <?= (int)$result['total_votes'] ?>
                        </td>
                    </tr>

                <?php else: ?>

                    <tr>
                        <td colspan="3">No candidates available.</td>
                    </tr>

                <?php endif; ?>

            <?php endforeach; ?>

            <?php if ($current_position !== null): ?>
                </tbody>
                </table>
            <?php endif; ?>

        <?php else: ?>

            <p>Selected election was not found.</p>

        <?php endif; ?>

    <?php endif; ?>

</div>

</body>
</html>
