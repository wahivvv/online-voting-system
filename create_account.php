<?php
require_once 'config/database.php';

try {
    $pdo->beginTransaction();

    // Create administrator
    $stmt = $pdo->prepare("
        INSERT INTO users
        (username, email, password, role, account_status)
        VALUES (?, ?, ?, 'admin', 'active')
    ");

    $stmt->execute([
        'admin',
        'admin@example.com',
        password_hash('admin12345', PASSWORD_DEFAULT)
    ]);

    // Create voter
    $stmt = $pdo->prepare("
        INSERT INTO users
        (username, email, password, role, account_status)
        VALUES (?, ?, ?, 'voter', 'active')
    ");

    $stmt->execute([
        'voter',
        'voter@example.com',
        password_hash('voter12345', PASSWORD_DEFAULT)
    ]);

    $userId = $pdo->lastInsertId();

    // Create voter profile
    $stmt = $pdo->prepare("
        INSERT INTO voters
        (user_id, voter_number, first_name, last_name, course, year_level)
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $userId,
        'VOTER-001',
        'John Paul',
        'Acierto',
        'BSIT',
        '3rd Year'
    ]);

    $pdo->commit();

    echo "Admin and voter accounts created successfully!";

} catch (PDOException $e) {
    $pdo->rollBack();
    exit("Error: " . htmlspecialchars($e->getMessage()));
}
?>