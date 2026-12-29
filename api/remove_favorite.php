<?php
// Author: Teammate B

require dirname(__DIR__) . "/includes/db.php";
header("Content-Type: application/json");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
	// change to POST , modified by Teammate A : test if that works on mimi

	http_response_code(405);
	echo json_encode([
		"ok" => false,
		"error" => "Method not allowed"
	]);
	exit;
}

require dirname(__DIR__) . "/includes/check_ticket.php";
// $userId is already set by check_ticket.php
$placeId = trim($_POST["place_id"] ?? ""); // change from DELETE to POST (Teammate A)


if ($placeId === "") {
	http_response_code(400);
	echo json_encode([
		"ok" => false,
		"error" => "Invalid place id"
	]);
	exit;
}

try {
	$deleteStatement = $pdo->prepare("DELETE FROM favorites WHERE user_id = ? AND place_id = ?;");
	$deleteStatement->execute([$userId, $placeId]);
	http_response_code(200);
	echo json_encode([
		"ok" => true,
		"message" => "Succesfully deleted favorite"
	]);
} catch (PDOException $e) {
	http_response_code(500);
	echo json_encode([
		"ok" => false,
		"error" => "Database error: " . $e->getMessage()
	]);
}
