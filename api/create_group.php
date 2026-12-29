<?php
// Author: Yugo Kawamura
// create a new group

// Group size limits
const MIN_GROUP_SIZE = 2;
const MAX_GROUP_SIZE = 20;
const MAX_TOPIC_LENGTH = 100;
const MAX_MEETINGPOINT_LENGTH = 200;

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

// get and check if the submitted data is valid
$placeId = filter_var(
    $_POST["place_id"] ?? null,
    FILTER_VALIDATE_INT
);
$maxPeople = filter_var(
    $_POST["max_people"] ?? null,
    FILTER_VALIDATE_INT
);
$startsAt = $_POST["starts_at"] ?? "";
$topic = $_POST["topic"] ?? "";
$meetingPoint = $_POST["meeting_point"] ?? "";

if (
    !$placeId || $placeId < 1 ||
    !$maxPeople || $maxPeople < MIN_GROUP_SIZE || $maxPeople > MAX_GROUP_SIZE ||
    !is_string($startsAt) ||
    !is_string($topic) ||
    !is_string($meetingPoint)
) {
    http_response_code(400);
    echo json_encode([
        "ok" => false,
        "error" => "Invalid group information"
    ]);
    exit;
}

$startsAt = trim($startsAt);
$topic = trim($topic);
$meetingPoint = trim($meetingPoint);

// validate the date/time of $startsAt
$timezone = new DateTimeZone("America/Toronto");
$date = DateTimeImmutable::createFromFormat(
    "!Y-m-d H:i:s",
    $startsAt,
    $timezone
);

if (
    !$date ||
    $date->format("Y-m-d H:i:s") !== $startsAt ||
    $date <= new DateTimeImmutable("now", $timezone)
) {
    http_response_code(400);
    echo json_encode([
        "ok" => false,
        "error" => "Invalid date"
    ]);
    exit;
}

// validate the length of $topic and $meetingPoint
if (
    strlen($topic) > MAX_TOPIC_LENGTH ||
    strlen($meetingPoint) > MAX_MEETINGPOINT_LENGTH
) {
    http_response_code(400);
    echo json_encode([
        "ok" => false,
        "error" => "Invalid input length"
    ]);
    exit;
}

// check if the place exists
$statement = $pdo->prepare("
    SELECT type
    FROM places
    WHERE id = ?
");

$statement->execute([$placeId]);
$place = $statement->fetch(PDO::FETCH_ASSOC);

if (!$place) {
    http_response_code(404);
    echo json_encode([
        "ok" => false,
        "error" => "Place not found"
    ]);
    exit;
}

// create a group
try {
    $pdo -> beginTransaction();

    $statement = $pdo->prepare("
        INSERT INTO meal_groups
            (place_id, host_id, starts_at, max_people, topic, meeting_point)
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    $statement->execute([
        $placeId, $userId, $startsAt, $maxPeople, $topic, $meetingPoint
    ]);

    $groupId = (int)$pdo->lastInsertId();

    $statement = $pdo->prepare("
        INSERT INTO group_members 
            (group_id, user_id)
        VALUES (?, ?)
    ");

    $statement->execute([$groupId, $userId]);

    $pdo->commit();

    http_response_code(201);
    echo json_encode([
        "ok" => true,
        "group_id" => $groupId
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    http_response_code(500);
    echo json_encode([
        "ok" => false,
        "error" => "Failed to create group"
    ]);
}