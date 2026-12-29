<?php
// Author: Yugo Kawamura
// leave a group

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

// get and check if the submitted groupID is valid
$groupId = filter_var(
    $_POST["group_id"] ?? null,
    FILTER_VALIDATE_INT
);
if (!$groupId || $groupId === null || $groupId < 1) {
    http_response_code(400);
    echo json_encode([
        "ok" => false,
        "error" => "Invalid group ID"
    ]);
    exit;
}

try {
    $pdo->beginTransaction();

    $statement = $pdo->prepare("
        SELECT id, host_id, starts_at, status
        FROM meal_groups
        WHERE id = ?
    ");

    $statement->execute([$groupId]);
    $group = $statement->fetch(PDO::FETCH_ASSOC);

    if (!$group) {
        $pdo->rollBack();
        http_response_code(404);
        echo json_encode([
            "ok" => false,
            "error" => "Group not found"
        ]);
        exit;
    }

    // if the user is host, they cannot leave
    if ((int)$group["host_id"] === (int)$userId) {
        $pdo->rollBack();
        http_response_code(409);
        echo json_encode([
            "ok" => false,
            "error" => "Host cannot leave group"
        ]);
        exit;
    }

    // check if the group is open
    if ($group["status"] !== "open") {
        $pdo->rollBack();
        http_response_code(409);
        echo json_encode([
            "ok" => false,
            "error" => "Group is not open"
        ]);
        exit;
    }

    // check group start time
    $timezone = new DateTimeZone("America/Toronto");
    $now = new DateTimeImmutable("now", $timezone);

    if ($group["starts_at"] <= $now->format("Y-m-d H:i:s")) {
        $pdo->rollBack();
        http_response_code(409);
        echo json_encode([
            "ok" => false,
            "error" => "Group has already started"
        ]);
        exit;
    }

    // delete the user
    $statement = $pdo->prepare("
        DELETE FROM group_members
        WHERE group_id = ? AND user_id = ?
    ");

    $statement->execute([$groupId, $userId]);

    // check if a row was deleted
    if ($statement->rowCount() === 0) {
        $pdo->rollBack();
        http_response_code(409);
        echo json_encode([
            "ok" => false,
            "error" => "You are not a group member"
        ]);
        exit;
    }

    $pdo->commit();

    http_response_code(200);
    echo json_encode([
        "ok" => true,
        "group_id" => $groupId,
        "message" => "Left group successfully"
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    http_response_code(500);
    echo json_encode([
        "ok" => false,
        "error" => "Failed to leave group"
    ]);
}