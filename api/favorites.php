<?php
// Author: Teammate B

require dirname(__DIR__) . "/includes/db.php";
header("Content-Type: application/json");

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

try {
	$statement = $pdo->prepare("SELECT place_id FROM favorites WHERE user_id = ?");
	$statement->execute([$userId]);
	$favorites = $statement->fetchAll(PDO::FETCH_COLUMN, 0);
	http_response_code(200);
	echo json_encode([
		"ok" => true,
		"placeIds" => $favorites
	]);
}
catch (PDOException $e) {
	http_response_code(500);
	echo json_encode([
		"ok" => false, 
		"error" => "Database error: " . $e->getMessage()
	]);
}
