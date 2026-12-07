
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

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Invalid request.");
    }

    $action = $_POST['action'] ?? '';

    // ADD ELECTION
    if ($action === 'add') {

        $name = trim($_POST['election_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $start_date = $_POST['start_date'] ?? '';
        $end_date = $_POST['end_date'] ?? '';

        if ($name === '' || $start_date === '' || $end_date === '') {
            $message = "Please complete all required fields.";
        } elseif (strtotime($end_date) <= strtotime($start_date)) {
            $message = "End date must be later than start date.";
        } else {

            $stmt = $pdo->prepare("
                INSERT INTO elections (
                    election_name,
                    description,
                    start_date,
                    end_date,
                    status
                )
                VALUES (?, ?, ?, ?, 'draft')
            ");

            $stmt->execute([
                $name,
                $description,
                $start_date,
                $end_date
            ]);

            $message = "Election added successfully.";
        }
    }

    // UPDATE ELECTION
    elseif ($action === 'update') {

        $id = filter_var($_POST['election_id'] ?? null, FILTER_VALIDATE_INT);
        $name = trim($_POST['election_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $start_date = $_POST['start_date'] ?? '';
        $end_date = $_POST['end_date'] ?? '';

        if (!$id || $name === '' || $start_date === '' || $end_date === '') {
            $message = "Please complete all required fields.";
        } elseif (strtotime($end_date) <= strtotime($start_date)) {
            $message = "End date must be later than start date.";
        } else {

            $stmt = $pdo->prepare("
                UPDATE elections
                SET election_name = ?,
                    description = ?,
                    start_date = ?,
                    end_date = ?
                WHERE election_id = ?
            ");

            $stmt->execute([
                $name,
                $description,
                $start_date,
                $end_date,
                $id
            ]);

            $message = "Election updated successfully.";
        }
    }

    // CHANGE STATUS
    elseif ($action === 'status') {

        $id = filter_var($_POST['election_id'] ?? null, FILTER_VALIDATE_INT);
        $status = $_POST['status'] ?? '';

        if (!$id || !in_array($status, ['draft', 'published', 'closed'], true)) {
            $message = "Invalid election status.";
        } else {

            $stmt = $pdo->prepare("
                SELECT start_date, end_date
                FROM elections
                WHERE election_id = ?
            ");

            $stmt->execute([$id]);
            $selected = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$selected) {
                $message = "Election not found.";
            } elseif (
                $status === 'published' &&
                (
                    strtotime($selected['end_date']) <= strtotime($selected['start_date']) ||
                    strtotime($selected['end_date']) <= time()
                )
            ) {
                $message = "Cannot publish an election with an invalid or expired date range.";
            } else {

                $stmt = $pdo->prepare("
                    UPDATE elections
                    SET status = ?
                    WHERE election_id = ?
                ");
                logActivity(
    $pdo,
    "Created Election",
    "Administrator created a new election."
);

                $stmt->execute([$status, $id]);

                $message = "Election status updated successfully.";
            }
        }
    }

    // DELETE ELECTION
    elseif ($action === 'delete') {

        $id = filter_var($_POST['election_id'] ?? null, FILTER_VALIDATE_INT);

        if (!$id) {
            $message = "Invalid election.";
        } else {

            $stmt = $pdo->prepare("
                SELECT COUNT(*)
                FROM votes
                WHERE election_id = ?
            ");

            $stmt->execute([$id]);
            $vote_count = (int) $stmt->fetchColumn();

            if ($vote_count > 0) {
                $message = "Cannot delete an election with recorded votes.";
            } else {

                $stmt = $pdo->prepare("
                    DELETE FROM candidates
                    WHERE election_id = ?
                ");
                $stmt->execute([$id]);

                $stmt = $pdo->prepare("
                    DELETE FROM elections
                    WHERE election_id = ?
                ");
                $stmt->execute([$id]);

                $message = "Election deleted successfully.";
            }
        }
    }
}

// Get election for editing
$edit_election = null;

if (isset($_GET['edit'])) {

    $edit_id = filter_var($_GET['edit'], FILTER_VALIDATE_INT);

    if ($edit_id) {
        $stmt = $pdo->prepare("
            SELECT *
            FROM elections
            WHERE election_id = ?
        ");

        $stmt->execute([$edit_id]);
        $edit_election = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

// Get all elections
$stmt = $pdo->query("
    SELECT
        e.*,
        (SELECT COUNT(*)
         FROM candidates c
         WHERE c.election_id = e.election_id) AS total_candidates,
        (SELECT COUNT(*)
         FROM votes v
         WHERE v.election_id = e.election_id) AS total_votes
    FROM elections e
    ORDER BY e.election_id DESC
");

$elections = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Election Management</title>

    <link rel="stylesheet" href="../assets/style.css">
</head>

<body>

<div class="container">

    <h1>Election Management</h1>

    <a href="dashboard.php">Back to Dashboard</a>

    <hr>

    <?php if ($message): ?>
        <p><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>

    <h2>
        <?= $edit_election ? 'Edit Election' : 'Add New Election' ?>
    </h2>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
        >

        <input
            type="hidden"
            name="action"
            value="<?= $edit_election ? 'update' : 'add' ?>"
        >

        <?php if ($edit_election): ?>
            <input
                type="hidden"
                name="election_id"
                value="<?= (int)$edit_election['election_id'] ?>"
            >
        <?php endif; ?>

        <label>Election Name:</label><br>

        <input
            type="text"
            name="election_name"
            value="<?= htmlspecialchars($edit_election['election_name'] ?? '') ?>"
            required
        >

        <br><br>

        <label>Description:</label><br>

        <textarea name="description" rows="4"><?= htmlspecialchars($edit_election['description'] ?? '') ?></textarea>

        <br><br>

        <label>Start Date:</label><br>

        <input
            type="datetime-local"
            name="start_date"
            value="<?= $edit_election ? date('Y-m-d\TH:i', strtotime($edit_election['start_date'])) : '' ?>"
            required
        >

        <br><br>

        <label>End Date:</label><br>

        <input
            type="datetime-local"
            name="end_date"
            value="<?= $edit_election ? date('Y-m-d\TH:i', strtotime($edit_election['end_date'])) : '' ?>"
            required
        >

        <br><br>

        <button type="submit">
            <?= $edit_election ? 'Update Election' : 'Add Election' ?>
        </button>

        <?php if ($edit_election): ?>
            <a href="elections.php">Cancel Edit</a>
        <?php endif; ?>

    </form>

    <hr>

    <h2>Election List</h2>

    <?php if (empty($elections)): ?>

        <p>No elections available.</p>

    <?php else: ?>

        <table border="1" cellpadding="10" cellspacing="0" width="100%">

            <thead>
                <tr>
                    <th>Election</th>
                    <th>Start Date</th>
                    <th>End Date</th>
                    <th>Candidates</th>
                    <th>Votes</th>
                    <th>Status</th>
                    <th>Actions</th>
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
                            <?= (int)$election['total_candidates'] ?>
                        </td>

                        <td>
                            <?= (int)$election['total_votes'] ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(ucfirst($election['status'])) ?>
                        </td>

                        <td>

                            <a href="elections.php?edit=<?= (int)$election['election_id'] ?>">
                                Edit
                            </a>

                            <br><br>

                            <form method="POST">

                                <input type="hidden" name="csrf_token"
                                    value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                <input type="hidden" name="action" value="status">

                                <input type="hidden" name="election_id"
                                    value="<?= (int)$election['election_id'] ?>">

                                <select name="status">

                                    <option value="draft"
                                        <?= $election['status'] === 'draft' ? 'selected' : '' ?>>
                                        Draft
                                    </option>

                                    <option value="published"
                                        <?= $election['status'] === 'published' ? 'selected' : '' ?>>
                                        Published
                                    </option>

                                    <option value="closed"
                                        <?= $election['status'] === 'closed' ? 'selected' : '' ?>>
                                        Closed
                                    </option>

                                </select>

                                <button type="submit">Update Status</button>

                            </form>

                            <br>

                            <form method="POST"
                                onsubmit="return confirm('Are you sure you want to delete this election?');">

                                <input type="hidden" name="csrf_token"
                                    value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                <input type="hidden" name="action" value="delete">

                                <input type="hidden" name="election_id"
                                    value="<?= (int)$election['election_id'] ?>">

                                <button type="submit">Delete</button>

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
