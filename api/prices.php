<?php
// Author: Teammate A

require dirname(__DIR__) . "/includes/db.php";

header("Content-Type: application/json");

// give all price

$statement = $pdo->prepare("
    SELECT place_id, price, reported_at FROM price_reports
    ORDER BY place_id, price
");

$statement->execute();

$rows = $statement->fetchAll(PDO::FETCH_ASSOC);

$lists  = [];
$latest = [];

foreach ($rows as $row) {
    $id = (int)$row["place_id"];
    $lists[$id][] = (float)$row["price"];

    if ($row["reported_at"] > ($latest[$id] ?? "")) {
        $latest[$id] = $row["reported_at"];
    }
}

$prices = [];

// prices grouped by place use $list , list all the price at that map id 
foreach ($lists as $id => $list) {
	
    $n   = count($list);
    $mid = intdiv($n, 2);
	
	// find meidan for price 
    if ($n % 2 === 1) {
        $median = $list[$mid];
    } 
	else {
		// take the 2 mid one div 2 
        $median = ($list[$mid - 1] + $list[$mid]) / 2;
    }
	// append into 
    $prices[] = [
        "place_id"      => $id,
        "median"        => round($median, 2),
        "count"         => $n,
        "last_reported" => $latest[$id]
    ];
}

echo json_encode(["ok" => true, "prices" => $prices]);
