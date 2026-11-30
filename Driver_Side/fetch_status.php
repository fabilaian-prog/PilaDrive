<?php
session_start();
require_once("driverdb.php");
/** @var mysqli $conn */
if (!isset($_SESSION['jeepID'])) { exit; }

$jeepID = mysqli_real_escape_string($conn, $_SESSION['jeepID']);

// 1. Get Current Status
$query = "SELECT * FROM queue WHERE jeepId = '$jeepID' AND status IN ('Waiting', 'Called', 'In Rob', 'Dispatched') ORDER BY time DESC LIMIT 1";
$result = mysqli_query($conn, $query);
$row = mysqli_fetch_assoc($result);

$current_status = $row['status'] ?? 'Idle';
$rob_slot = $row['rob_slot'] ?? null;

// 2. Get Queue List (if waiting)
$queue_html = "";
if ($current_status == 'Waiting') {
    $route = mysqli_real_escape_string($conn, $_SESSION['route'] ?? ''); 
    // Note: Make sure you set $_SESSION['route'] during login or first load
    $q_query = "SELECT queue.*, driver.driver as driver_name, driver.plateNo 
                FROM queue JOIN driver ON queue.jeepId = driver.jeepID 
                WHERE queue.route = (SELECT route FROM driver WHERE jeepID='$jeepID') 
                AND queue.status IN ('Waiting', 'Called', 'In Rob') ORDER BY queue.time ASC";
    $q_res = mysqli_query($conn, $q_query);
    $pos = 1;
    while($item = mysqli_fetch_assoc($q_res)) {
        $isMe = ($item['jeepId'] == $jeepID);
        $sc = ($item['status'] == 'Called') ? 'bg-blue-500' : ($isMe ? 'bg-orange-500' : 'bg-slate-300');
        $queue_html .= '<div class="flex items-center p-3 rounded-xl border '.($isMe ? 'border-orange-200 bg-orange-50/50' : 'border-white bg-white').' mb-2 shadow-sm">
            <div class="w-8 h-8 '.($isMe ? 'bg-orange-500 text-white' : 'bg-slate-100 text-slate-400').' rounded-lg flex items-center justify-center font-black text-xs mr-3 shrink-0">#'.$pos++.'</div>
            <div class="flex-1 min-w-0">
                <p class="font-black text-xs text-slate-700 truncate">'.$item['plateNo'].'</p>
                <p class="text-[8px] font-bold text-slate-400 uppercase">'.$item['driver_name'].'</p>
            </div>
            <span class="text-[7px] font-black '.$sc.' text-white px-1.5 py-0.5 rounded uppercase">'.$item['status'].'</span>
        </div>';
    }
}

echo json_encode([
    'status' => $current_status,
    'slot' => $rob_slot,
    'queue_html' => $queue_html
]);