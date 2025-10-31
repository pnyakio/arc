<?php
// Connect to database
require 'db.php';

// Get selected county from request
$county = $_GET['county'] ?? '';

if ($county) {
    $stmt = $pdo->prepare('SELECT town_name FROM pickup_locations WHERE county_name = ? ORDER BY town_name ASC');
    $stmt->execute([$county]);
    $towns = $stmt->fetchAll(PDO::FETCH_COLUMN);
} else {
    $towns = [];
}

// Return towns as JSON
header('Content-Type: application/json');
echo json_encode($towns);
