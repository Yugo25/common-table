<?php
// Author: Yugo Kawamura
// Join a group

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
if ($groupId === false || $groupId === null || $groupId < 1) {
    http_response_code(400);
    echo json_encode([
        "ok" => false,
        "error" => "Invalid group ID"
    ]);
    exit;
}

// immediate transaction
// deal with requests one by one
$transactionActive = false;

try {
    // release the read lock left by the login check
    $statement->closeCursor();

    $pdo->exec("BEGIN IMMEDIATE");
    $transactionActive = true;

    // find the group
    $statement = $pdo->prepare("
        SELECT id, starts_at, max_people, status
        FROM meal_groups
        WHERE id = ?
    ");

    $statement->execute([$groupId]);
    $group = $statement->fetch(PDO::FETCH_ASSOC);

    if (!$group) {
        $pdo->exec("ROLLBACK");
        $transactionActive = false;

        http_response_code(404);
        echo json_encode([
            "ok" => false,
            "error" => "Group not found"
        ]);
        exit;
    }

    // check group status
    if ($group["status"] !== "open") {
        $pdo->exec("ROLLBACK");
        $transactionActive = false;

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
        $pdo->exec("ROLLBACK");
        $transactionActive = false;

        http_response_code(409);
        echo json_encode([
            "ok" => false,
            "error" => "Group has already started"
        ]);
        exit;
    }

    // check if user already joined
    $statement = $pdo->prepare("
        SELECT id
        FROM group_members
        WHERE group_id = ? AND user_id = ?
    ");

    $statement->execute([$groupId, $userId]);

    if ($statement->fetch(PDO::FETCH_ASSOC)) {
        $pdo->exec("ROLLBACK");
        $transactionActive = false;

        http_response_code(409);
        echo json_encode([
            "ok" => false,
            "error" => "Already joined"
        ]);
        exit;
    }

    // check if it is full
    $statement = $pdo->prepare("
        SELECT COUNT(*)
        FROM group_members
        WHERE group_id = ?
    ");

    $statement->execute([$groupId]);
    $memberCount = (int)$statement->fetchColumn();

    if ($memberCount >= (int)$group["max_people"]) {
        $pdo->exec("ROLLBACK");
        $transactionActive = false;

        http_response_code(409);
        echo json_encode([
            "ok" => false,
            "error" => "Group is full"
        ]);
        exit;
    }

    // insert new member
    $statement = $pdo->prepare("
        INSERT INTO group_members (group_id, user_id)
        VALUES (?, ?)
    ");

    $statement->execute([$groupId, $userId]);

    $pdo->exec("COMMIT");
    $transactionActive = false;

    http_response_code(200);
    echo json_encode([
        "ok" => true,
        "group_id" => $groupId,
        "member_count" => $memberCount + 1
    ]);
} catch (Throwable $e) {
    if ($transactionActive) {
        try {
            $pdo->exec("ROLLBACK");
        } catch (Throwable $rollbackError) {
            error_log($rollbackError->getMessage());
        }
    }

    error_log($e->getMessage());

    http_response_code(500);
    echo json_encode([
        "ok" => false,
        "error" => "Failed to join group"
    ]);
}