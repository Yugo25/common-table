<?php
// Author: Teammate A

// creates the tables in includes/app.db 
require __DIR__ . "/includes/db.php";   // gives $pdo

$pdo->exec(file_get_contents(__DIR__ . "/sql/schema.sql"));

echo "DB ready\n";
