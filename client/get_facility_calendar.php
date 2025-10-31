<?php
require '../db.php';
$fid = intval($_GET['facility_id'] ?? 0);
$year = intval($_GET['year'] ?? date('Y'));
$month = intval($_GET['month'] ?? date('n'));
if(!$fid){ echo json_encode(['error'=>'no facility']); exit; }
$start = sprintf('%04d-%02d-01', $year, $month);
$end = date('Y-m-t', strtotime($start));
$stmt = $pdo->prepare("SELECT start_date, end_date, status FROM bookings WHERE facility_id = ? AND status IN ('transport_approved', 'booked', 'reserved', 'completed') AND NOT (end_date < ? OR start_date > ?)");
$stmt->execute([$fid, $start, $end]);
$rows = $stmt->fetchAll();
$out = [];
foreach($rows as $r){
    $current = new DateTime($r['start_date']);
    $end_date = new DateTime($r['end_date']);
    while ($current <= $end_date) {
        $date_str = $current->format('Y-m-d');
        $out[$date_str] = $r['status'];
        $current->modify('+1 day');
    }
}
echo json_encode(['days'=>$out]);
