
<?php

function logActivity($pdo, $activity, $description)
{
    if (!isset($_SESSION["user_id"])) {
        return false;
    }

    $stmt = $pdo->prepare("
        INSERT INTO activity_logs (
            user_id,
            activity,
            description,
            created_at
        )
        VALUES (
            :user_id,
            :activity,
            :description,
            NOW()
        )
    ");

    return $stmt->execute([
        "user_id" => $_SESSION["user_id"],
        "activity" => $activity,
        "description" => $description
    ]);
}
