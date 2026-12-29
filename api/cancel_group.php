<?php
// Author: Yugo Kawamura (admin cancel change: Teammate A)
// cancel a meal group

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

// CHANGE (Teammate A): the admin can also cancel any group (eg a reported one from admin.html)
// ADMIN_EMAILS comes from config.php
require dirname(__DIR__) . "/includes/config.php";

$statement = $pdo->prepare("SELECT email FROM users WHERE id = ?");
$statement->execute([$userId]);
$userRow = $statement->fetch(PDO::FETCH_ASSOC);

$isAdmin = $userRow && in_array($userRow["email"], ADMIN_EMAILS);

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

    // check if the user is host
    // CHANGE (Teammate A): or the admin
    if ((int)$group["host_id"] !== (int)$userId && !$isAdmin) {
         $pdo->rollBack();
        http_response_code(403);
        echo json_encode([
            "ok" => false,
            "error" => "Only host can cancell group"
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

    // change the group status into cancelled
    // CHANGE (Teammate A): removed "AND host_id = ?" so the admin's cancel also matches the row.
    // still safe : the host / admin check above already ran inside this same transaction
    $statement = $pdo->prepare("
        UPDATE meal_groups
        SET status = 'cancelled'
        WHERE id = ? AND status = 'open' AND starts_at > ?
    ");

    $statement->execute([
        $groupId,
        $now->format("Y-m-d H:i:s")
    ]);

    // check if a row was updated
    if ($statement->rowCount() === 0) {
        $pdo->rollBack();
        http_response_code(409);
        echo json_encode([
            "ok" => false,
            "error" => "Group could not be cancelled"
        ]);
        exit;
    }

    $pdo->commit();

    http_response_code(200);
    echo json_encode([
        "ok" => true,
        "group_id" => $groupId,
        "status" => "cancelled"
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    http_response_code(500);
    echo json_encode([
        "ok" => false,
        "error" => "Failed to cancel group"
    ]);
}