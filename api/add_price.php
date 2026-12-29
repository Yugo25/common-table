<?php
// Author: Teammate A

require dirname(__DIR__) . "/includes/db.php";

header("Content-Type: application/json");

require dirname(__DIR__) . "/includes/check_ticket.php";

$placeId = (int)($_POST["place_id"] ?? 0);
$price   = trim($_POST["price"] ?? "");


// gate the price 
if ( !is_numeric($price) || $price <= 0 || $price > 100) {
	
	
    http_response_code(400);
    echo json_encode(["ok" => false, "error" => "price must be a number between 0 and 100"]);
    exit;
}

$statement = $pdo->prepare(
"
SELECT type FROM places WHERE id = ?
"
);
$statement->execute([$placeId]);
$place = $statement->fetch(PDO::FETCH_ASSOC);


if (!$place) {
    http_response_code(404);
    echo json_encode(["ok" => false, "error" => "place not found"]);
    exit;
}

// microwave and water has no price   
if ($place["type"] === "microwave" || $place["type"] === "water") {
    http_response_code(400);
    echo json_encode(["ok" => false, "error" => "this place has no price"]);
    exit;
}

// insert or update 
$statement = $pdo->prepare(
"
    INSERT INTO price_reports (user_id, place_id, price)
    VALUES (?, ?, ?)
	
    ON CONFLICT(user_id, place_id) DO UPDATE SET
        price       = excluded.price,
        reported_at = CURRENT_TIMESTAMP
"
);
$statement->execute([$userId, $placeId, (float)$price]);

echo json_encode(["ok" => true]);
