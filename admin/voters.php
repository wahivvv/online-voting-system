
<?php
session_start();
require_once '../config/database.php';
require_once '../functions/activity-log.php';

// CHECK ADMIN ACCESS
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'admin'
) {
    header('Location: ../auth/login.php');
    exit;
}

// CSRF TOKEN
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$error = '';

// HANDLE FORMS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token'] ?? ''
    )) {
        exit('Invalid request.');
    }

    $action = $_POST['action'] ?? '';

    // ADD VOTER
    if ($action === 'add') {

        $voterNumber = trim($_POST['voter_number'] ?? '');
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $age = filter_var($_POST['age'] ?? '', FILTER_VALIDATE_INT);
        $address = trim($_POST['address'] ?? '');
        $civilStatus = $_POST['civil_status'] ?? '';
        $course = trim($_POST['course'] ?? '');
        $yearLevel = trim($_POST['year_level'] ?? '');

        $allowedStatuses = [
            'Single',
            'Married',
            'Widowed',
            'Separated'
        ];

        if (
            $voterNumber === '' ||
            $firstName === '' ||
            $lastName === '' ||
            $age === false ||
            $age < 18 ||
            $age > 120 ||
            $address === '' ||
            !in_array($civilStatus, $allowedStatuses, true)
        ) {
            $error = 'Please enter valid voter information. Voters must be at least 18.';
        } else {

            try {
                $pdo->beginTransaction();

                // GENERATE INTERNAL LOGIN CREDENTIALS
                $username = 'voter_' . bin2hex(random_bytes(6));
                $temporaryPassword = bin2hex(random_bytes(16));

                $stmt = $pdo->prepare("
                    INSERT INTO users
                    (username, email, password, role, account_status)
                    VALUES (?, ?, ?, 'voter', 'inactive')
                ");

                $email = $username . '@local.invalid';

                $stmt->execute([
                    $username,
                    $email,
                    password_hash($temporaryPassword, PASSWORD_DEFAULT)
                ]);

                $userId = $pdo->lastInsertId();

                // INSERT VOTER
                $stmt = $pdo->prepare("
                    INSERT INTO voters
                    (
                        user_id,
                        voter_number,
                        first_name,
                        last_name,
                        age,
                        address,
                        civil_status,
                        course,
                        year_level
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $userId,
                    $voterNumber,
                    $firstName,
                    $lastName,
                    $age,
                    $address,
                    $civilStatus,
                    $course,
                    $yearLevel
                ]);

                // ACTIVITY LOG
                logActivity(
                    $pdo,
                    "Added Voter",
                    "Administrator added voter: $firstName $lastName ($voterNumber)."
                );

                $pdo->commit();

                $message = 'Voter added successfully. A login account was generated but is inactive until credentials are issued.';

            } catch (PDOException $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $error = 'Unable to add voter. The voter number may already exist.';
            }
        }
    }

    // UPDATE VOTER
    if ($action === 'update') {

        $voterId = filter_var($_POST['voter_id'] ?? '', FILTER_VALIDATE_INT);
        $voterNumber = trim($_POST['voter_number'] ?? '');
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $age = filter_var($_POST['age'] ?? '', FILTER_VALIDATE_INT);
        $address = trim($_POST['address'] ?? '');
        $civilStatus = $_POST['civil_status'] ?? '';
        $course = trim($_POST['course'] ?? '');
        $yearLevel = trim($_POST['year_level'] ?? '');

        $allowedStatuses = [
            'Single',
            'Married',
            'Widowed',
            'Separated'
        ];

        if (
            !$voterId ||
            $voterNumber === '' ||
            $firstName === '' ||
            $lastName === '' ||
            $age === false ||
            $age < 18 ||
            $age > 120 ||
            $address === '' ||
            !in_array($civilStatus, $allowedStatuses, true)
        ) {
            $error = 'Please complete all required fields correctly.';
        } else {

            try {

                $stmt = $pdo->prepare("
                    UPDATE voters
                    SET voter_number = ?,
                        first_name = ?,
                        last_name = ?,
                        age = ?,
                        address = ?,
                        civil_status = ?,
                        course = ?,
                        year_level = ?
                    WHERE voter_id = ?
                ");

                $stmt->execute([
                    $voterNumber,
                    $firstName,
                    $lastName,
                    $age,
                    $address,
                    $civilStatus,
                    $course,
                    $yearLevel,
                    $voterId
                ]);

                // ACTIVITY LOG
                logActivity(
                    $pdo,
                    "Updated Voter",
                    "Administrator updated voter: $firstName $lastName ($voterNumber)."
                );

                $message = 'Voter updated successfully!';

            } catch (PDOException $e) {

                $error = 'Unable to update voter. Check the voter number.';
            }
        }
    }

    // DELETE VOTER
    if ($action === 'delete') {

        $voterId = filter_var($_POST['voter_id'] ?? '', FILTER_VALIDATE_INT);

        if ($voterId) {

            try {

                // GET VOTER DETAILS BEFORE DELETING
                $stmt = $pdo->prepare("
                    SELECT first_name, last_name, voter_number
                    FROM voters
                    WHERE voter_id = ?
                ");

                $stmt->execute([$voterId]);
                $deletedVoter = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$deletedVoter) {
                    throw new Exception('Voter not found.');
                }

                $pdo->beginTransaction();

                // DELETE USER ACCOUNT
                $stmt = $pdo->prepare("
                    DELETE FROM users
                    WHERE user_id = (
                        SELECT user_id FROM voters
                        WHERE voter_id = ?
                    )
                ");

                $stmt->execute([$voterId]);

                // ACTIVITY LOG
                logActivity(
                    $pdo,
                    "Deleted Voter",
                    "Administrator deleted voter: " .
                    $deletedVoter['first_name'] . " " .
                    $deletedVoter['last_name'] .
                    " (" . $deletedVoter['voter_number'] . ")."
                );

                $pdo->commit();

                $message = 'Voter deleted successfully!';

            } catch (Exception $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $error = 'Cannot delete this voter because voting records exist or the voter could not be found.';
            } catch (PDOException $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $error = 'Cannot delete this voter because voting records exist.';
            }
        }
    }
}

// EDIT VOTER
$editVoter = null;

if (isset($_GET['edit'])) {

    $stmt = $pdo->prepare("
        SELECT * FROM voters WHERE voter_id = ?
    ");

    $stmt->execute([(int)$_GET['edit']]);
    $editVoter = $stmt->fetch(PDO::FETCH_ASSOC);
}

// GET VOTERS
$voters = $pdo->query("
    SELECT v.*, u.account_status
    FROM voters v
    INNER JOIN users u ON v.user_id = u.user_id
    ORDER BY v.voter_id DESC
")->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Voter Management</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>

<body>

<h1>Voter Management</h1>

<nav>
    <a href="dashboard.php">Dashboard</a> |
    <a href="candidates.php">Candidates</a> |
    <a href="voters.php">Voters</a> |
    <a href="results.php">Results</a> |
    <a href="activity-logs.php">Activity Logs</a> |
    <a href="../auth/logout.php">Logout</a>
</nav>

<hr>

<?php if ($message): ?>
    <p style="color:green;">
        <?= e($message) ?>
    </p>
<?php endif; ?>

<?php if ($error): ?>
    <p style="color:red;">
        <?= e($error) ?>
    </p>
<?php endif; ?>

<h2><?= $editVoter ? 'Edit Voter' : 'Add New Voter' ?></h2>

<form method="POST">

    <input type="hidden" name="csrf_token"
           value="<?= e($_SESSION['csrf_token']) ?>">

    <input type="hidden" name="action"
           value="<?= $editVoter ? 'update' : 'add' ?>">

    <?php if ($editVoter): ?>
        <input type="hidden" name="voter_id"
               value="<?= e($editVoter['voter_id']) ?>">
    <?php endif; ?>

    <label>Voter Number:</label><br>
    <input type="text" name="voter_number"
           value="<?= e($editVoter['voter_number'] ?? '') ?>" required><br><br>

    <label>First Name:</label><br>
    <input type="text" name="first_name"
           value="<?= e($editVoter['first_name'] ?? '') ?>" required><br><br>

    <label>Last Name:</label><br>
    <input type="text" name="last_name"
           value="<?= e($editVoter['last_name'] ?? '') ?>" required><br><br>

    <label>Age:</label><br>
    <input type="number" name="age" min="18" max="120"
           value="<?= e($editVoter['age'] ?? '') ?>" required><br><br>

    <label>Address:</label><br>
    <textarea name="address" required><?= e($editVoter['address'] ?? '') ?></textarea><br><br>

    <label>Civil Status:</label><br>
    <select name="civil_status" required>

        <?php
        $statuses = [
            'Single',
            'Married',
            'Widowed',
            'Separated'
        ];

        foreach ($statuses as $status):
        ?>

            <option value="<?= e($status) ?>"
                <?= ($editVoter['civil_status'] ?? 'Single') === $status ? 'selected' : '' ?>>
                <?= e($status) ?>
            </option>

        <?php endforeach; ?>

    </select><br><br>

    <label>Course:</label><br>
    <input type="text" name="course"
           value="<?= e($editVoter['course'] ?? '') ?>"><br><br>

    <label>Year Level:</label><br>
    <input type="text" name="year_level"
           value="<?= e($editVoter['year_level'] ?? '') ?>"><br><br>

    <button type="submit">
        <?= $editVoter ? 'Update Voter' : 'Add Voter' ?>
    </button>

    <?php if ($editVoter): ?>
        <a href="voters.php">Cancel</a>
    <?php endif; ?>

</form>

<hr>

<h2>Registered Voters</h2>

<table border="1" cellpadding="8">

    <tr>
        <th>ID</th>
        <th>Voter Number</th>
        <th>Name</th>
        <th>Age</th>
        <th>Address</th>
        <th>Civil Status</th>
        <th>Course</th>
        <th>Year</th>
        <th>Actions</th>
    </tr>

    <?php foreach ($voters as $voter): ?>

        <tr>

            <td><?= e($voter['voter_id']) ?></td>

            <td><?= e($voter['voter_number']) ?></td>

            <td>
                <?= e($voter['first_name'] . ' ' . $voter['last_name']) ?>
            </td>

            <td><?= e($voter['age']) ?></td>

            <td><?= e($voter['address']) ?></td>

            <td><?= e($voter['civil_status']) ?></td>

            <td><?= e($voter['course']) ?></td>

            <td><?= e($voter['year_level']) ?></td>

            <td>

                <a href="voters.php?edit=<?= e($voter['voter_id']) ?>">
                    Edit
                </a>

                <form method="POST"
                      style="display:inline;"
                      onsubmit="return confirm('Delete this voter?');">

                    <input type="hidden" name="csrf_token"
                           value="<?= e($_SESSION['csrf_token']) ?>">

                    <input type="hidden" name="action" value="delete">

                    <input type="hidden" name="voter_id"
                           value="<?= e($voter['voter_id']) ?>">

                    <button type="submit">Delete</button>

                </form>

            </td>

        </tr>

    <?php endforeach; ?>

    <?php if (empty($voters)): ?>

        <tr>
            <td colspan="9">No voters registered.</td>
        </tr>

    <?php endif; ?>

</table>

</body>
</html>
