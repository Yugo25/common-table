<?php
// Author: Yugo Kawamura
// report a meal group

// connect to the database
require dirname(__DIR__) . "/includes/db.php";

// set the HTTP response header to JSON
header("Content-Type: application/json");

// avoid requests other than POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode([
        "ok" => false,
        "error" => "Method not allowed"
    ]);
    exit;
}

// check if the user is logged in
require dirname(__DIR__) . "/includes/check_ticket.php";

// validate group ID
$groupId = filter_var(
    $_POST["group_id"] ?? null,
    FILTER_VALIDATE_INT
);

if ($groupId === false || $groupId === null || $groupId < 1) {
    http_response_code(400);
    echo json_encode([
        "ok" => false,
        "error" => "Invalid group ID"
    ]);
    exit;
}

// validate report reason
$reason = $_POST["reason"] ?? null;

if (!is_string($reason)) {
    http_response_code(400);
    echo json_encode([
        "ok" => false,
        "error" => "Invalid report reason"
    ]);
    exit;
}

$reason = trim($reason);

if ($reason === '' || mb_strlen($reason, "UTF-8") > 500) {
    http_response_code(400);
    echo json_encode([
        "ok" => false,
        "error" => "Reason must be between 1 and 500 characters"
    ]);
    exit;
}

try {
    // check if the group exists
    $statement = $pdo->prepare("
        SELECT id
        FROM meal_groups
        WHERE id = ?
    ");

    $statement->execute([$groupId]);

    if (!$statement->fetch(PDO::FETCH_ASSOC)) {
        http_response_code(404);
        echo json_encode([
            "ok" => false,
            "error" => "Group not found"
        ]);
        exit;
    }

    // save the report
    $statement = $pdo->prepare("
        INSERT INTO group_reports (group_id, user_id, reason)
        VALUES (?, ?, ?)
    ");

    $statement->execute([$groupId, $userId, $reason]);

    http_response_code(201);
    echo json_encode([
        "ok" => true,
        "message" => "Report submitted successfully"
    ]);
} catch (Throwable $e) {
    error_log($e->getMessage());

    http_response_code(500);
    echo json_encode([
        "ok" => false,
        "error" => "Failed to submit report"
    ]);
}