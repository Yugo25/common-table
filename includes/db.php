<?php
// Author: Teammate A


$pdo = new PDO("sqlite:" . __DIR__  . "/app.db");

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
