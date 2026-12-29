<?php
// Author: Yugo Kawamura
// get open groups

// connect to the database
require dirname(__DIR__) . "/includes/db.php";

// set the HTTP response header to JSON
header("Content-Type: application/json");

// avoid requests other than GET
if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    http_response_code(405);
    echo json_encode([
        "ok" => false,
        "error" => "Method not allowed."
    ]);
    exit;
}

// check if the user is logged in
require dirname(__DIR__) . "/includes/check_ticket.php";

// get the group information
$statement = $pdo->prepare("
    SELECT 
        g.id,
        g.place_id,
        p.name AS place_name,
        g.host_id,
        g.starts_at,
        g.max_people,
        g.topic,
        g.meeting_point,
        g.status,
        (
            SELECT COUNT(*)
            FROM group_members AS gm
            WHERE gm.group_id = g.id
        ) AS member_count,
        (g.host_id = ?) AS is_host,
        EXISTS (
            SELECT 1
            FROM group_members AS gm2
            WHERE gm2.group_id = g.id AND gm2.user_id = ?
        ) AS is_member
    FROM meal_groups AS g
    JOIN places AS p
        ON g.place_id = p.id
    JOIN users AS u
        ON g.host_id = u.id
    WHERE g.status = 'open' AND g.starts_at > ?
    ORDER BY g.starts_at ASC
");

// get current time
$timezone = new DateTimeZone("America/Toronto");
$now = new DateTimeImmutable("now", $timezone);
// excute the query
$statement-> execute([$userId, $userId, $now->format("Y-m-d H:i:s")]);

// fetch the result
$groups = $statement->fetchAll(PDO::FETCH_ASSOC);

// make is_host and is_member boolean
foreach ($groups as &$group) {
    $group["is_host"] = (bool)$group["is_host"];
    $group["is_member"] = (bool)$group["is_member"];
}

unset($group);

// return the result as JSON
echo json_encode([
    "ok" => true,
    "groups" => $groups
]);