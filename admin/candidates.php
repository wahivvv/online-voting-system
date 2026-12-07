
<?php
session_start();

require_once '../config/database.php';

// Check administrator access
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'admin'
) {
    header('Location: ../auth/login.php');
    exit;
}

// Create CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$error = '';

// Escape output
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !hash_equals(
            $_SESSION['csrf_token'],
            $_POST['csrf_token'] ?? ''
        )
    ) {
        exit('Invalid request. Please refresh the page.');
    }

    $action = $_POST['action'] ?? '';

    // ADD OR UPDATE CANDIDATE
    if ($action === 'save') {

        $candidateId = filter_var(
            $_POST['candidate_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        $electionId = filter_var(
            $_POST['election_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        $positionId = filter_var(
            $_POST['position_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $partyName = trim($_POST['party_name'] ?? '');
        $biography = trim($_POST['biography'] ?? '');

        if (
            !$electionId ||
            !$positionId ||
            $firstName === '' ||
            $lastName === ''
        ) {
            $error = 'Please complete all required fields.';
        } else {

            try {

                if ($candidateId) {

                    $stmt = $pdo->prepare("
                        UPDATE candidates
                        SET election_id = ?,
                            position_id = ?,
                            first_name = ?,
                            last_name = ?,
                            party_name = ?,
                            biography = ?
                        WHERE candidate_id = ?
                    ");

                    $stmt->execute([
                        $electionId,
                        $positionId,
                        $firstName,
                        $lastName,
                        $partyName,
                        $biography,
                        $candidateId
                    ]);

                    $message = 'Candidate updated successfully!';

                } else {

                    $stmt = $pdo->prepare("
                        INSERT INTO candidates
                        (
                            election_id,
                            position_id,
                            first_name,
                            last_name,
                            party_name,
                            biography
                        )
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");

                    $stmt->execute([
                        $electionId,
                        $positionId,
                        $firstName,
                        $lastName,
                        $partyName,
                        $biography
                    ]);

                    logActivity(
    $pdo,
    "Added Candidate",
    "Administrator added a new candidate."
);

                    $message = 'Candidate added successfully!';
                }

            } catch (PDOException $e) {
                $error = 'Unable to save candidate. Check the selected election and position.';
            }
        }
    }


    // DELETE CANDIDATE
    if ($action === 'delete') {

        $candidateId = filter_var(
            $_POST['candidate_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        if ($candidateId) {

            try {
                $stmt = $pdo->prepare("
                    DELETE FROM candidates
                    WHERE candidate_id = ?
                ");

                $stmt->execute([$candidateId]);

                $message = 'Candidate deleted successfully!';

            } catch (PDOException $e) {
                $error = 'Cannot delete this candidate because votes may already be recorded.';
            }

        } else {
            $error = 'Invalid candidate.';
        }
    }
}

// Get candidate information for editing
$editCandidate = null;

if (isset($_GET['edit'])) {

    $editId = filter_var(
        $_GET['edit'],
        FILTER_VALIDATE_INT
    );

    if ($editId) {
        $stmt = $pdo->prepare("
            SELECT *
            FROM candidates
            WHERE candidate_id = ?
        ");

        $stmt->execute([$editId]);
        $editCandidate = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

// Get elections
$elections = $pdo->query("
    SELECT election_id, election_name
    FROM elections
    ORDER BY election_id DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Get positions
$positions = $pdo->query("
    SELECT position_id, position_name
    FROM positions
    ORDER BY position_id ASC
")->fetchAll(PDO::FETCH_ASSOC);

// Get all candidates
$candidates = $pdo->query("
    SELECT
        c.*,
        e.election_name,
        p.position_name
    FROM candidates c
    INNER JOIN elections e
        ON c.election_id = e.election_id
    INNER JOIN positions p
        ON c.position_id = p.position_id
    ORDER BY c.candidate_id DESC
")->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Candidates</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<h1>Candidate Management</h1>

<p>Welcome, <?= e($_SESSION['username'] ?? 'Admin') ?>!</p>

<nav>
    <a href="dashboard.php">Dashboard</a> |
    <a href="candidates.php">Candidates</a> |
    <a href="voters.php">Voters</a> |
    <a href="results.php">Results</a> |
    <a href="../auth/logout.php">Logout</a>
</nav>

<hr>

<?php if ($message): ?>
    <p style="color: green;">
        <?= e($message) ?>
    </p>
<?php endif; ?>

<?php if ($error): ?>
    <p style="color: red;">
        <?= e($error) ?>
    </p>
<?php endif; ?>

<h2>
    <?= $editCandidate ? 'Edit Candidate' : 'Add Candidate' ?>
</h2>

<?php if (empty($elections) || empty($positions)): ?>

    <p>
        Please create an election and positions before adding candidates.
    </p>

<?php else: ?>

<form method="POST" action="candidates.php">

    <input type="hidden" name="csrf_token"
           value="<?= e($_SESSION['csrf_token']) ?>">

    <input type="hidden" name="action" value="save">

    <input type="hidden" name="candidate_id"
           value="<?= e($editCandidate['candidate_id'] ?? '') ?>">

    <label>First Name:</label><br>
    <input type="text" name="first_name"
           value="<?= e($editCandidate['first_name'] ?? '') ?>"
           required><br><br>

    <label>Last Name:</label><br>
    <input type="text" name="last_name"
           value="<?= e($editCandidate['last_name'] ?? '') ?>"
           required><br><br>

    <label>Election:</label><br>
    <select name="election_id" required>
        <option value="">Select Election</option>

        <?php foreach ($elections as $election): ?>
            <option
                value="<?= e($election['election_id']) ?>"
                <?= (
                    isset($editCandidate['election_id']) &&
                    $editCandidate['election_id'] == $election['election_id']
                ) ? 'selected' : '' ?>
            >
                <?= e($election['election_name']) ?>
            </option>
        <?php endforeach; ?>

    </select><br><br>

    <label>Position:</label><br>
    <select name="position_id" required>
        <option value="">Select Position</option>

        <?php foreach ($positions as $position): ?>
            <option
                value="<?= e($position['position_id']) ?>"
                <?= (
                    isset($editCandidate['position_id']) &&
                    $editCandidate['position_id'] == $position['position_id']
                ) ? 'selected' : '' ?>
            >
                <?= e($position['position_name']) ?>
            </option>
        <?php endforeach; ?>

    </select><br><br>

    <label>Party Name:</label><br>
    <input type="text" name="party_name"
           value="<?= e($editCandidate['party_name'] ?? '') ?>"><br><br>

    <label>Biography:</label><br>
    <textarea name="biography" rows="4" cols="40"><?= e($editCandidate['biography'] ?? '') ?></textarea><br><br>

    <button type="submit">
        <?= $editCandidate ? 'Update Candidate' : 'Add Candidate' ?>
    </button>

    <?php if ($editCandidate): ?>
        <a href="candidates.php">Cancel</a>
    <?php endif; ?>

</form>

<?php endif; ?>

<hr>

<h2>Candidate List</h2>

<table border="1" cellpadding="8">
    <tr>
        <th>ID</th>
        <th>Name</th>
        <th>Position</th>
        <th>Election</th>
        <th>Party</th>
        <th>Actions</th>
    </tr>

    <?php foreach ($candidates as $candidate): ?>

        <tr>
            <td><?= e($candidate['candidate_id']) ?></td>

            <td>
                <?= e(
                    $candidate['first_name'] . ' ' .
                    $candidate['last_name']
                ) ?>
            </td>

            <td><?= e($candidate['position_name']) ?></td>

            <td><?= e($candidate['election_name']) ?></td>

            <td><?= e($candidate['party_name']) ?></td>

            <td>
                <a href="candidates.php?edit=<?= e($candidate['candidate_id']) ?>">
                    Edit
                </a>

                <form method="POST"
                      action="candidates.php"
                      style="display:inline;"
                      onsubmit="return confirm('Delete this candidate?');">

                    <input type="hidden" name="csrf_token"
                           value="<?= e($_SESSION['csrf_token']) ?>">

                    <input type="hidden" name="action"
                           value="delete">

                    <input type="hidden" name="candidate_id"
                           value="<?= e($candidate['candidate_id']) ?>">

                    <button type="submit">Delete</button>
                </form>
            </td>
        </tr>

    <?php endforeach; ?>

    <?php if (empty($candidates)): ?>
        <tr>
            <td colspan="6">No candidates found.</td>
        </tr>
    <?php endif; ?>

</table>

</body>
</html>
