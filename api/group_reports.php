<?php
// Author: Teammate A

require dirname(__DIR__) . "/includes/db.php";

header("Content-Type: application/json");

// check auth
require dirname(__DIR__) . "/includes/check_ticket.php";
require dirname(__DIR__) . "/includes/config.php";

$statement = $pdo->prepare("SELECT email FROM users WHERE id = ?");
$statement->execute([$userId]);
$userRow = $statement->fetch(PDO::FETCH_ASSOC);

if (!$userRow || !in_array($userRow["email"], ADMIN_EMAILS)) {
    http_response_code(403);
    echo json_encode(["ok" => false, "error" => "admin only"]);
    exit();
}

// load the reported groups 
$statement = $pdo->query("
    SELECT r.id, r.reason, r.created_at,
           g.id AS group_id, g.topic, g.starts_at, g.status,
           p.name AS place_name
    FROM group_reports AS r
    JOIN meal_groups AS g ON r.group_id = g.id
    JOIN places AS p ON g.place_id = p.id
    ORDER BY r.created_at DESC
");

echo json_encode(["ok" => true, "reports" => $statement->fetchAll(PDO::FETCH_ASSOC)]);