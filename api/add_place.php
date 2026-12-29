<?php
// Author: Teammate A

require dirname(__DIR__) . "/includes/db.php";

header("Content-Type: application/json");

require dirname(__DIR__) . "/includes/check_ticket.php";
require dirname(__DIR__) . "/includes/buildings.php";

$names = [
    "microwave" => "Microwave",
    "water"     => "Water fountain",
    "vending"   => "Vending machine"
];

$type     = trim($_POST["type"] ?? "");
$building = trim($_POST["building"] ?? "");
$detail   = trim($_POST["detail"] ?? "");

$name   = $names[$type] ?? "";
$coords = $buildings[$building] ?? null;

// guard 
if ($name === "") {
    http_response_code(400);
    echo json_encode([
	"ok" => false, 
	"error" => "unknown type"
	]);
    exit();
}

if ($coords === null) {
    http_response_code(400);
    echo json_encode([
	"ok" => false,
	"error" => "unknown building"
	]);
    exit();
}

if (strlen($detail) < 3 || strlen($detail) > 60) {
    http_response_code(400);
    echo json_encode([
	"ok" => false,
	"error" => "detail must be 3 to 60 characters"
	]);
    exit();
}




$statement = $pdo->prepare("
    SELECT id FROM places
    WHERE type = ? AND building = ? AND LOWER(detail) = LOWER(?)
");

$statement->execute([$type, $building, $detail]);

if ($statement->fetch()) {
    http_response_code(409);
    echo json_encode([
	"ok" => false, 
	"error" => "already added"
	]);
    exit();
}

$statement = $pdo->prepare("
    INSERT INTO places (type, name, building, detail, lat, lon, added_by)
    VALUES (?, ?, ?, ?, ?, ?, ?)
");

$statement->execute([$type, $name, $building, $detail, $coords[0], $coords[1], $userId]);

http_response_code(201);

echo json_encode([
"ok" => true, 
"id" => (int)$pdo->lastInsertId()
]);
