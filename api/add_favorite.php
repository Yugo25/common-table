<?php
// Author: Teammate B

require dirname(__DIR__) . "/includes/db.php";
header("Content-Type: application/json");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode([
        "ok" => false,
        "error" => "Method not allowed"
    ]);
    exit;
}

require dirname(__DIR__) . "/includes/check_ticket.php";
// $userId is already set by check_ticket.php
$placeId = trim($_POST["place_id"] ?? "");

if ($placeId === "") {
	http_response_code(400);
	echo json_encode([
        "ok" => false,
        "error" => "Invalid place id"
	]);
	exit;
}

try {
	$insertStatement = $pdo->prepare("INSERT INTO favorites(user_id, place_id) VALUES(?, ?);");
	$insertStatement->execute([$userId, $placeId]);
	http_response_code(200);
	echo json_encode([
		"ok" => true,
		"message" => "Succesfully added favorite"
	]);
} 
catch (PDOException $e) {
	//In case where we want to add a favorite that already exists
	if ($e->getCode() == 23000) {
		http_response_code(409);
		echo json_encode([
			"ok" => false, 
			"error" => "This item is already in your favorites"
		]);
	} 
	else {
		http_response_code(500);
		echo json_encode([
			"ok" => false, 
			"error" => "Database error: " . $e->getMessage()
		]);
	}}
