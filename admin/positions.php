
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

    // Add position
    if ($action === 'add') {

        $name = trim($_POST['position_name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($name === '') {
            $message = "Position name is required.";
        } else {

            $stmt = $pdo->prepare("
                INSERT INTO positions (position_name, description)
                VALUES (?, ?)
            ");

            try {
                $stmt->execute([$name, $description]);
                $message = "Position added successfully.";
            } catch (PDOException $e) {
                $message = "Unable to add position. Check whether the position already exists.";
            }
        }
    }

    // Update position
    elseif ($action === 'update') {

        $id = filter_var($_POST['position_id'] ?? null, FILTER_VALIDATE_INT);
        $name = trim($_POST['position_name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if (!$id || $name === '') {
            $message = "Please provide a valid position name.";
        } else {

            $stmt = $pdo->prepare("
                UPDATE positions
                SET position_name = ?, description = ?
                WHERE position_id = ?
            ");
            logActivity(
    $pdo,
    "Added Position",
    "Administrator added a new position."
);

            $stmt->execute([$name, $description, $id]);

            $message = "Position updated successfully.";
        }
    }

    // Delete position
    elseif ($action === 'delete') {

        $id = filter_var($_POST['position_id'] ?? null, FILTER_VALIDATE_INT);

        if (!$id) {
            $message = "Invalid position.";
        } else {

            // Check if position is assigned to candidates
            $stmt = $pdo->prepare("
                SELECT COUNT(*)
                FROM candidates
                WHERE position_id = ?
            ");

            $stmt->execute([$id]);
            $candidate_count = (int)$stmt->fetchColumn();

            if ($candidate_count > 0) {
                $message = "Cannot delete this position because candidates are assigned to it.";
            } else {

                $stmt = $pdo->prepare("
                    DELETE FROM positions
                    WHERE position_id = ?
                ");

                $stmt->execute([$id]);

                $message = "Position deleted successfully.";
            }
        }
    }
}

// Get position for editing
$edit_position = null;

if (isset($_GET['edit'])) {

    $edit_id = filter_var($_GET['edit'], FILTER_VALIDATE_INT);

    if ($edit_id) {

        $stmt = $pdo->prepare("
            SELECT *
            FROM positions
            WHERE position_id = ?
        ");

        $stmt->execute([$edit_id]);
        $edit_position = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

// Get all positions
$stmt = $pdo->query("
    SELECT
        p.*,
        COUNT(c.candidate_id) AS total_candidates
    FROM positions p
    LEFT JOIN candidates c
        ON p.position_id = c.position_id
    GROUP BY p.position_id
    ORDER BY p.position_id ASC
");

$positions = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Position Management</title>

    <link rel="stylesheet" href="../assets/style.css">
</head>

<body>

<div class="container">

    <h1>Position Management</h1>

    <a href="dashboard.php">Back to Dashboard</a>

    <hr>

    <?php if ($message): ?>
        <p><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>

    <h2>
        <?= $edit_position ? 'Edit Position' : 'Add New Position' ?>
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
            value="<?= $edit_position ? 'update' : 'add' ?>"
        >

        <?php if ($edit_position): ?>
            <input
                type="hidden"
                name="position_id"
                value="<?= (int)$edit_position['position_id'] ?>"
            >
        <?php endif; ?>

        <label>Position Name:</label><br>

        <input
            type="text"
            name="position_name"
            value="<?= htmlspecialchars($edit_position['position_name'] ?? '') ?>"
            placeholder="Enter position name"
            required
        >

        <br><br>

        <label>Description:</label><br>

        <textarea
            name="description"
            rows="4"
            placeholder="Enter position description"
        ><?= htmlspecialchars($edit_position['description'] ?? '') ?></textarea>

        <br><br>

        <button type="submit">
            <?= $edit_position ? 'Update Position' : 'Add Position' ?>
        </button>

        <?php if ($edit_position): ?>
            <a href="positions.php">Cancel</a>
        <?php endif; ?>

    </form>

    <hr>

    <h2>Position List</h2>

    <?php if (empty($positions)): ?>

        <p>No positions available.</p>

    <?php else: ?>

        <table border="1" cellpadding="10" cellspacing="0" width="100%">

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Position Name</th>
                    <th>Description</th>
                    <th>Total Candidates</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($positions as $position): ?>

                    <tr>

                        <td>
                            <?= (int)$position['position_id'] ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($position['position_name']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($position['description'] ?? '') ?>
                        </td>

                        <td>
                            <?= (int)$position['total_candidates'] ?>
                        </td>

                        <td>

                            <a href="positions.php?edit=<?= (int)$position['position_id'] ?>">
                                Edit
                            </a>

                            <br><br>

                            <form method="POST"
                                onsubmit="return confirm('Delete this position?');">

                                <input type="hidden" name="csrf_token"
                                    value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                <input type="hidden" name="action" value="delete">

                                <input type="hidden" name="position_id"
                                    value="<?= (int)$position['position_id'] ?>">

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
