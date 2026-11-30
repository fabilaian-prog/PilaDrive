<?php
session_start();

// Set default timezone to Philippines to avoid PHP vs MySQL time mismatch
date_default_timezone_set('Asia/Manila');

if (isset($_GET['action']) && $_GET['action'] == 'logout') {
    session_unset();
    session_destroy();
    header("Location: Log_in.php");
    exit();
}

if (!isset($_SESSION['jeepID'])) {
    die("Error: You must be logged in. <a href='Log_in.php'>Login here.</a>");
}

require_once("driverdb.php"); 
/** @var mysqli $conn */
$logged_in_jeep_id = $_SESSION['jeepID'];

// Fetch Profile
$profile_query = "SELECT * FROM driver WHERE jeepID = '$logged_in_jeep_id'";
$profile_result = mysqli_query($conn, $profile_query);
$driver_profile = mysqli_fetch_assoc($profile_result);

// Ensure BOTH route and route_type are set correctly
$driver_route = $driver_profile['route'];
$driver_route_type = $driver_profile['route_type'] ?? 'Rob';

// Define timed routes
$timed_routes = ['San Jose to Dao', 'San Jose to Lindero', 'San Jose to Anini-y'];
// Timers ONLY apply if they are a 'Robinsons' driver, not Direct
$is_timed_route = in_array($driver_route, $timed_routes) && $driver_route_type !== 'Direct';

// -------------------------------------------------------------------
// FETCH CURRENT DRIVER STATE (Most Recent Record)
// -------------------------------------------------------------------
$check_queue_query = "SELECT * FROM queue WHERE jeepId = '$logged_in_jeep_id' ORDER BY time DESC LIMIT 1";
$check_queue_result = mysqli_query($conn, $check_queue_query);
$latest_queue = mysqli_fetch_assoc($check_queue_result);

// If no record exists, or their last cycle is "Completed", they are free to start at Dalipe
$current_status = $latest_queue ? $latest_queue['status'] : 'Completed';
$queue_id = $latest_queue ? $latest_queue['queue_Id'] : null;
$rob_slot = $latest_queue['rob_slot'] ?? null; 
$remaining_seconds = 0; // For Hub Cooldown
$dispatch_remaining = 0; // For Dispatch Timer

// --- DB-DRIVEN TIMER CHECK FOR HUB COOLDOWN ---
if ($current_status === 'In Hub' && !empty($latest_queue['hub_cooldown_until'])) {
    $time_check = mysqli_query($conn, "SELECT TIMESTAMPDIFF(SECOND, NOW(), hub_cooldown_until) AS time_left FROM queue WHERE queue_Id = '$queue_id'");
    $time_row = mysqli_fetch_assoc($time_check);
    $remaining_seconds = $time_row ? intval($time_row['time_left']) : 0;

    if ($remaining_seconds <= 0) {
        mysqli_query($conn, "UPDATE queue SET status = 'Completed' WHERE queue_Id = '$queue_id'");
        $current_status = 'Completed';
    }
}

// --- DB-DRIVEN TIMER CHECK FOR DISPATCH TIMER ---
if ($current_status === 'In Rob' && $is_timed_route && !empty($latest_queue['dispatch_timer_until'])) {
    $dispatch_check = mysqli_query($conn, "SELECT TIMESTAMPDIFF(SECOND, NOW(), dispatch_timer_until) AS time_left FROM queue WHERE queue_Id = '$queue_id'");
    $dt_row = mysqli_fetch_assoc($dispatch_check);
    $dispatch_remaining = $dt_row ? intval($dt_row['time_left']) : 0;
}

// -------------------------------------------------------------------
// HANDLE ACTIONS & QR SCANS
// -------------------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Action 1: Driver finishes the route (Arrives at Hub)
    if (isset($_POST['action']) && $_POST['action'] == 'finish_route') {
        if ($current_status == 'Dispatched') {
            mysqli_query($conn, "UPDATE queue SET status = 'Finished', finished_at = NOW() WHERE queue_Id = '$queue_id'");
        }
    }
    
    // Action 2: Driver finishes cooldown (Triggered automatically by JS)
    elseif (isset($_POST['action']) && $_POST['action'] == 'depart_hub') {
        if ($current_status == 'In Hub') {
            mysqli_query($conn, "UPDATE queue SET status = 'Completed' WHERE queue_Id = '$queue_id'");
        }
    }
    
    // Action 3: QR Scanner Handler
    elseif (isset($_POST['scanned_qr_content'])) {
        $scanned_text = trim($_POST['scanned_qr_content']);
        
        $qrs = [];
        $qr_res = mysqli_query($conn, "SELECT id, qr_content FROM current_qr");
        while($r = mysqli_fetch_assoc($qr_res)) { $qrs[$r['id']] = $r['qr_content']; }
        
        $dalipe_qr = $qrs[0] ?? null;
        $hub_qr = $qrs[1] ?? null;

        if ($scanned_text === $dalipe_qr) {
            if ($current_status === 'Completed') {
                
                // AUTO-ASSIGNMENT FOR DIRECT DRIVERS
                if ($driver_route_type === 'Direct') {
                    // Check which slots are currently occupied (Filtered by Direct drivers)
                    $slot_query = "SELECT q.rob_slot FROM queue q JOIN driver d ON q.jeepId = d.jeepID WHERE q.route = '$driver_route' AND d.route_type = 'Direct' AND q.status IN ('Called', 'In Rob') AND q.rob_slot IS NOT NULL";
                    $slot_res = mysqli_query($conn, $slot_query);
                    $occupied = [];
                    if ($slot_res) {
                        while ($s = mysqli_fetch_assoc($slot_res)) {
                            $occupied[] = intval($s['rob_slot']);
                        }
                    }
                    
                    $assigned_slot = null;
                    if (!in_array(1, $occupied)) $assigned_slot = 1;
                    elseif (!in_array(2, $occupied)) $assigned_slot = 2;
                    
                    if ($assigned_slot !== null) {
                        // Slot is open! Instantly place them in the Dalipe Slot (In Rob)
                        if ($is_timed_route) {
                            $cd_res = mysqli_query($conn, "SELECT dispatch_minutes FROM route_settings WHERE route = '$driver_route'");
                            $cd_data = mysqli_fetch_assoc($cd_res);
                            $mins = $cd_data ? intval($cd_data['dispatch_minutes']) : 15;
                            mysqli_query($conn, "INSERT INTO queue (jeepId, route, status, time, rob_slot, dispatch_timer_until) VALUES ('$logged_in_jeep_id', '$driver_route', 'In Rob', NOW(), $assigned_slot, DATE_ADD(NOW(), INTERVAL $mins MINUTE))");
                        } else {
                            mysqli_query($conn, "INSERT INTO queue (jeepId, route, status, time, rob_slot) VALUES ('$logged_in_jeep_id', '$driver_route', 'In Rob', NOW(), $assigned_slot)");
                        }
                    } else {
                        // Both slots are full. Place them in the waiting queue.
                        mysqli_query($conn, "INSERT INTO queue (jeepId, route, status, time) VALUES ('$logged_in_jeep_id', '$driver_route', 'Waiting', NOW())");
                    }
                } else {
                    // Normal Rob driver logic: Always go to waiting queue first
                    mysqli_query($conn, "INSERT INTO queue (jeepId, route, status, time) VALUES ('$logged_in_jeep_id', '$driver_route', 'Waiting', NOW())");
                }
                
            } else {
                $_SESSION['qr_error'] = "You cannot join the Dalipe queue yet. Please complete your current route cycle.";
            }
        } 
        elseif ($scanned_text === $hub_qr) {
            if ($current_status === 'Finished') {
                $cd_res = mysqli_query($conn, "SELECT cooldown_minutes FROM route_settings WHERE route = '$driver_route'");
                $cd_data = mysqli_fetch_assoc($cd_res);
                $mins = $cd_data ? intval($cd_data['cooldown_minutes']) : 30;
                
                mysqli_query($conn, "UPDATE queue SET status = 'In Hub', hub_cooldown_until = DATE_ADD(NOW(), INTERVAL $mins MINUTE) WHERE queue_Id = '$queue_id'");
            } else {
                $_SESSION['qr_error'] = "Invalid scan. You must finish your dispatched route before scanning into the Hub.";
            }
        } 
        else {
            $_SESSION['qr_error'] = "Unrecognized QR Code. Please try again.";
        }
    }
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// -------------------------------------------------------------------
// FETCH TERMINAL LISTS (Slots & Waiting)
// -------------------------------------------------------------------
$queue_data = [];
$bay_data = []; 

if (in_array($current_status, ['Waiting', 'In Rob', 'Called'])) {
    // 1. Fetch people in the slots
    $bay_query = "SELECT queue.*, driver.driver as driver_name, driver.plateNo FROM queue 
                  JOIN driver ON queue.jeepId = driver.jeepID 
                  WHERE queue.route = '$driver_route' AND driver.route_type = '$driver_route_type' AND queue.status IN ('Called', 'In Rob') ORDER BY queue.time ASC";
    $bay_result = mysqli_query($conn, $bay_query);
    while($row = mysqli_fetch_assoc($bay_result)) { $bay_data[] = $row; }

    // 2. Fetch people waiting in line
    $queue_query = "SELECT queue.*, driver.driver as driver_name, driver.plateNo FROM queue 
                    JOIN driver ON queue.jeepId = driver.jeepID 
                    WHERE queue.route = '$driver_route' AND driver.route_type = '$driver_route_type' AND queue.status = 'Waiting' ORDER BY queue.time ASC";
    $queue_result = mysqli_query($conn, $queue_query);
    while($row = mysqli_fetch_assoc($queue_result)) { $queue_data[] = $row; }
}

$is_ajax = isset($_GET['ajax']) && $_GET['ajax'] == '1';
ob_start(); 
?>

<?php if (isset($_SESSION['qr_error'])): ?>
    <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-4 rounded-lg shadow-sm" role="alert">
        <p class="font-bold text-xs uppercase tracking-wider">Scan Error</p>
        <p class="text-[10px]"><?= htmlspecialchars($_SESSION['qr_error']); ?></p>
    </div>
<?php unset($_SESSION['qr_error']); endif; ?>

<?php if ($current_status == 'Dispatched'): ?>
    <div class="bg-white rounded-3xl border border-green-100 p-6 shadow-md text-center">
        <h2 class="text-xl font-black uppercase mb-1 text-green-600 italic">On Route</h2>
        <p class="text-[10px] font-medium text-slate-400 mb-6 uppercase tracking-wide">Currently driving passengers</p>
        <form method="POST">
            <input type="hidden" name="action" value="finish_route">
            <button type="submit" class="w-full bg-green-500 text-white py-4 rounded-xl text-xs font-black tracking-widest uppercase active:scale-95 transition-all shadow-lg">Arrived at Hub</button>
        </form>
    </div>

<?php elseif ($current_status == 'Finished'): ?>
    <div class="bg-white rounded-3xl border border-blue-100 p-6 shadow-xl text-center">
        <h2 class="text-lg font-black uppercase mb-1 text-blue-600 italic">Hub Check-In</h2>
        <p class="text-[9px] font-bold text-slate-400 mb-6 uppercase tracking-widest">Scan the HUB QR Code to start cooldown</p>
        <div class="relative w-full aspect-square max-w-[220px] mx-auto bg-slate-950 rounded-2xl overflow-hidden shadow-inner ring-4 ring-slate-50">
            <div id="camera-placeholder" class="absolute inset-0 flex flex-col items-center justify-center z-10 text-white/10">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-12 h-12"><path d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039a48.774 48.774 0 0 0-5.232 0a2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" /></svg>
            </div>
            <div id="reader"></div>
            <div id="scan-line" class="scan-line hidden"></div>
        </div>
        <button id="scan-btn" onclick="toggleCamera()" class="w-full mt-8 bg-blue-600 text-white py-3.5 rounded-xl text-xs font-black tracking-widest uppercase shadow-lg">Scan Hub QR</button>
        <form id="qr-form" method="POST"><input type="hidden" name="scanned_qr_content" id="scanned_qr_content"></form>
    </div>

<?php elseif ($current_status == 'In Hub'): ?>
    <div class="bg-white rounded-3xl border border-slate-200 p-6 shadow-md text-center">
        <h2 class="text-xl font-black uppercase mb-1 text-slate-800 italic">Waiting at Hub</h2>
        <p class="text-[10px] font-bold text-slate-400 mb-2 uppercase tracking-wide">Mandatory Cooldown</p>
        
        <div class="bg-slate-50 py-8 rounded-2xl my-6 border border-slate-100 shadow-inner">
            <div id="countdown-timer" class="text-5xl font-black tracking-tighter text-blue-600 font-mono" data-remaining="<?= $remaining_seconds ?>">--:--</div>
        </div>

        <form method="POST" id="depart-form" class="hidden">
            <input type="hidden" name="action" value="depart_hub">
        </form>
        <p id="wait-message" class="text-[9px] font-bold text-slate-400 uppercase tracking-widest mt-2">Please wait for timer to complete</p>
    </div>

<?php elseif (in_array($current_status, ['In Rob', 'Called', 'Waiting'])): ?>

    <?php if ($current_status == 'In Rob' || $current_status == 'Called'): ?>
        <div class="bg-white rounded-3xl border-4 <?= $current_status == 'Called' ? 'border-orange-500 animate-pulse' : 'border-blue-500' ?> p-6 shadow-md text-center mb-6">
            <h2 class="text-xl font-black uppercase mb-1 <?= $current_status == 'Called' ? 'text-orange-500' : 'text-blue-600' ?> italic">
                <?= $current_status == 'Called' ? 'You Are Called!' : ($driver_route_type === 'Direct' ? 'In Dalipe Slot' : 'In Robinson Slot') ?>
            </h2>
            <p class="text-[10px] font-medium text-slate-500 mb-2 uppercase">Proceed to Slot <?= $rob_slot ? "#" . $rob_slot : "Loading" ?></p>

            <?php if ($current_status === 'In Rob' && $is_timed_route && $dispatch_remaining > 0): ?>
                <div class="mt-4 pt-4 border-t border-slate-100">
                    <p class="text-[9px] font-black uppercase text-slate-400 tracking-widest mb-1">Dispatch in:</p>
                    <div id="dispatch-countdown" class="text-4xl font-black font-mono text-orange-500 tracking-tighter" data-remaining="<?= $dispatch_remaining ?>">--:--</div>
                </div>
            <?php elseif ($current_status === 'In Rob' && $is_timed_route && !empty($latest_queue['dispatch_timer_until'])): ?>
                <div class="mt-4 pt-4 border-t border-slate-100">
                    <p class="text-sm font-black uppercase text-green-500 tracking-widest animate-pulse">Ready to Dispatch</p>
                </div>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="bg-white rounded-3xl border border-orange-200 p-6 shadow-md text-center mb-6">
            <h2 class="text-xl font-black uppercase mb-1 text-orange-500 italic">In Queue</h2>
            <p class="text-[10px] font-medium text-slate-500 uppercase tracking-widest">Please wait for an open slot</p>
        </div>
    <?php endif; ?>

    <?php if (count($bay_data) > 0): ?>
        <div class="flex items-center justify-between mb-3 px-1 mt-2">
            <h2 class="text-[10px] font-black uppercase tracking-widest text-slate-400">Jeeps in <?= $driver_route_type === 'Direct' ? 'Dalipe Slot' : 'Robinson Slot' ?></h2>
        </div>
        <div class="space-y-2 mb-6">
            <?php $b_pos = 1; foreach ($bay_data as $item): $isMe = ($item['jeepId'] == $logged_in_jeep_id); ?>
                <div class="flex items-center p-3 rounded-xl border <?= $isMe ? 'border-blue-300 bg-blue-50/50 shadow-sm' : 'border-white bg-white shadow-sm' ?>">
                    <div class="w-8 h-8 <?= $isMe ? 'bg-blue-500 text-white' : 'bg-slate-100 text-slate-400' ?> rounded-lg flex items-center justify-center font-black text-xs mr-3 shrink-0">
                        <?= $item['rob_slot'] ? "S".$item['rob_slot'] : "#".$b_pos++ ?>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="font-black text-xs <?= $isMe ? 'text-slate-900' : 'text-slate-700' ?> truncate"><?= $item['plateNo'] ?></p>
                        <p class="text-[8px] font-bold text-slate-400 uppercase truncate"><?= $item['driver_name'] ?></p>
                    </div>
                    <span class="inline-block text-[7px] font-black <?= $item['status'] == 'Called' ? 'bg-orange-500' : 'bg-blue-500' ?> text-white px-1.5 py-0.5 rounded uppercase"><?= $item['status'] ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="flex items-center justify-between mb-3 px-1 mt-2">
        <h2 class="text-[10px] font-black uppercase tracking-widest text-slate-400">Terminal Queue</h2>
    </div>
    <div class="space-y-2">
        <?php if(empty($queue_data)): ?>
            <p class="text-center text-[10px] text-slate-400 font-bold uppercase py-4 border border-slate-100 border-dashed rounded-xl">No jeeps waiting</p>
        <?php else: ?>
            <?php $pos = 1; foreach ($queue_data as $item): $isMe = ($item['jeepId'] == $logged_in_jeep_id); ?>
                <div class="flex items-center p-3 rounded-xl border <?= $isMe ? 'border-orange-200 bg-orange-50/50 shadow-sm' : 'border-white bg-white shadow-sm' ?>">
                    <div class="w-8 h-8 <?= $isMe ? 'bg-orange-500 text-white' : 'bg-slate-100 text-slate-400' ?> rounded-lg flex items-center justify-center font-black text-xs mr-3 shrink-0">#<?= $pos++ ?></div>
                    <div class="flex-1 min-w-0">
                        <p class="font-black text-xs <?= $isMe ? 'text-slate-900' : 'text-slate-700' ?> truncate"><?= $item['plateNo'] ?></p>
                        <p class="text-[8px] font-bold text-slate-400 uppercase truncate"><?= $item['driver_name'] ?></p>
                    </div>
                    <span class="inline-block text-[7px] font-black <?= $item['status'] == 'Called' ? 'bg-blue-500' : 'bg-slate-300' ?> text-white px-1.5 py-0.5 rounded uppercase"><?= $item['status'] ?></span>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

<?php else: ?>
    <div class="bg-white rounded-3xl border border-slate-100 p-6 shadow-xl text-center">
        <h2 class="text-lg font-black uppercase mb-1 text-slate-900 italic">Dalipe Terminal</h2>
        <p class="text-[9px] font-bold text-slate-400 mb-6 uppercase tracking-widest">Scan Dalipe QR to join queue</p>
        <div class="relative w-full aspect-square max-w-[220px] mx-auto bg-slate-950 rounded-2xl overflow-hidden shadow-inner ring-4 ring-slate-50">
            <div id="camera-placeholder" class="absolute inset-0 flex flex-col items-center justify-center z-10 text-white/10">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-12 h-12"><path d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039a48.774 48.774 0 0 0-5.232 0a2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" /></svg>
            </div>
            <div id="reader"></div>
            <div id="scan-line" class="scan-line hidden"></div>
        </div>
        <button id="scan-btn" onclick="toggleCamera()" class="w-full mt-8 bg-slate-900 text-white py-3.5 rounded-xl text-xs font-black tracking-widest uppercase shadow-lg">Scan Dalipe QR</button>
        <form id="qr-form" method="POST"><input type="hidden" name="scanned_qr_content" id="scanned_qr_content"></form>
    </div>
<?php endif; ?>

<?php
$dynamic_content = ob_get_clean();

if ($is_ajax) {
    header('Content-Type: application/json');
    echo json_encode([
        'status' => $current_status,
        'html'   => $dynamic_content
    ]);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>PilaDrive | Driver Portal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #F8FAFC; }
        .bg-pattern {
            background-color: #0F172A;
            background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%231e293b' fill-opacity='0.4'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }
        #reader video { width: 100% !important; height: 100% !important; object-fit: cover !important; border-radius: 1.5rem; }
        @keyframes scan { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(200px); } }
        .scan-line { position: absolute; top: 0; left: 0; right: 0; height: 3px; background: #F97316; box-shadow: 0 0 15px #F97316; z-index: 50; animation: scan 2.5s ease-in-out infinite; }
    </style>
</head>
<body class="antialiased pb-10">

    <audio id="alarmAudio" src="alarm.mp3" preload="auto" loop></audio>

    <div id="alarm-modal" class="fixed inset-0 bg-red-600/95 backdrop-blur-md z-[100] hidden flex-col items-center justify-center p-6 text-center">
        <div class="bg-white p-6 rounded-full shadow-2xl mb-8 animate-bounce">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-16 h-16 text-red-600"><path fill-rule="evenodd" d="M5.25 9a6.75 6.75 0 0113.5 0v.75c0 2.123.8 4.057 2.118 5.52a.75.75 0 01-.297 1.206c-1.544.57-3.16.99-4.831 1.243a3.75 3.75 0 11-7.48 0 24.585 24.585 0 01-4.831-1.244.75.75 0 01-.298-1.205A8.217 8.217 0 005.25 9.75V9zm4.502 8.9a2.25 2.25 0 104.496 0 25.057 25.057 0 01-4.496 0z" clip-rule="evenodd" /></svg>
        </div>
        <h1 class="text-4xl font-black text-white uppercase tracking-widest mb-2 shadow-sm">It's Your Turn!</h1>
        <p class="text-white/90 font-bold mb-12 uppercase tracking-widest">Please proceed to your assigned slot</p>
        <button onclick="stopAlarm()" class="w-full max-w-xs bg-white text-red-600 py-5 rounded-2xl text-lg font-black tracking-widest uppercase shadow-[0_0_40px_rgba(255,255,255,0.4)] active:scale-95 transition-all">Stop Alarm</button>
    </div>

    <div id="cooldown-modal" class="fixed inset-0 bg-slate-900/90 backdrop-blur-sm z-[100] hidden flex-col items-center justify-center p-6 text-center">
        <div class="bg-white w-full max-w-sm rounded-[2rem] shadow-2xl p-8 transform transition-all scale-100">
            <div class="w-20 h-20 bg-green-100 text-green-500 rounded-full flex items-center justify-center mx-auto mb-6 shadow-inner">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-10 h-10"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            </div>
            <h2 class="text-2xl font-black text-slate-900 uppercase italic mb-2">Cooldown Complete!</h2>
            <p class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-8">You are cleared to return to the Dalipe Terminal.</p>
            <button onclick="acknowledgeCooldown()" class="w-full bg-green-500 hover:bg-green-600 text-white py-4 rounded-xl text-xs font-black tracking-widest uppercase active:scale-95 transition-all shadow-lg">Return to Dalipe</button>
        </div>
    </div>

    <div class="bg-pattern pt-8 pb-14 w-full flex flex-col px-6 shrink-0 relative overflow-hidden">
        <div class="max-w-md mx-auto w-full">
            <div class="flex items-center justify-between w-full mb-4">
                <div class="bg-white/10 backdrop-blur-md p-2 px-4 rounded-xl border border-white/10">
                    <h1 class="text-xl font-black text-white tracking-tighter uppercase italic leading-none">Pila<span class="text-orange-500">Drive</span></h1>
                </div>
                <a href="?action=logout" class="bg-red-600/90 hover:bg-red-600 text-white text-[10px] font-black uppercase tracking-widest px-3 py-2 rounded-lg transition-all">Log Out</a>
            </div>
            <div class="inline-flex items-center gap-2 bg-slate-800/40 border border-white/5 px-2.5 py-1 rounded-md">
                <span class="w-1.5 h-1.5 rounded-full bg-orange-500 animate-pulse"></span>
                <p class="text-slate-300 font-bold uppercase tracking-widest text-[8px]">Driver Dashboard</p>
            </div>
        </div>
    </div>

    <div class="max-w-md mx-auto px-4 -mt-8 relative z-20">
        
        <div class="bg-white rounded-2xl border border-slate-100 p-4 shadow-xl mb-4">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 bg-slate-900 text-white rounded-2xl flex items-center justify-center font-black text-lg border-2 border-slate-800 shrink-0 shadow-md">
                    <?= strtoupper(substr($driver_profile['driver'], 0, 1)); ?>
                </div>
                <div class="flex-1 min-w-0">
                    <h2 class="text-base font-black uppercase text-slate-900 truncate leading-tight tracking-tight"><?= htmlspecialchars($driver_profile['driver']); ?></h2>
                    <div class="flex flex-wrap items-center gap-1.5 mt-0.5">
                        <span class="text-[10px] font-black text-orange-600 bg-orange-50 px-2 py-0.5 rounded border border-orange-100 uppercase tracking-tighter"><?= htmlspecialchars($driver_profile['plateNo']); ?></span>
                        <span class="text-[9px] font-bold text-slate-500 uppercase truncate border-r border-slate-200 pr-1.5"><?= htmlspecialchars($driver_profile['jeepName'] ?? 'Jeepney'); ?></span>
                        <span class="text-[9px] font-semibold text-slate-400 tracking-wide truncate"><?= htmlspecialchars($driver_profile['contactNo'] ?? 'N/A'); ?></span>
                    </div>
                </div>
            </div>
            
            <div class="mt-4 pt-3 border-t border-slate-100 flex items-start justify-between w-full">
                <div class="flex flex-col items-start text-left">
                    <span class="text-[9px] font-black uppercase tracking-widest text-slate-400 mb-1 ml-1">Current Route</span>
                    <span class="text-slate-900 font-black tracking-tight uppercase text-xs bg-slate-50 px-3 py-1.5 rounded-xl border border-slate-100 inline-block"><?= htmlspecialchars($driver_profile['route']); ?> (<?= htmlspecialchars($driver_route_type); ?>)</span>
                </div>
            </div>

            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between w-full">
                <div class="flex flex-col">
                    <span class="text-[9px] font-black uppercase tracking-widest text-slate-400">Queue Alarm</span>
                    <span id="alarm-status-text" class="text-[8px] font-bold text-red-500 uppercase">Sound: Disabled</span>
                </div>
                <button id="activate-alarm-btn" onclick="toggleAlarm()" class="bg-orange-500 text-white text-[10px] font-black uppercase tracking-wider px-3 py-2 rounded-lg shadow-sm active:scale-95 transition-all">Enable Sound</button>
            </div>
        </div>

        <main id="main-content">
            <?= $dynamic_content; ?>
        </main>
    </div>

    <script>
        let currentStatus = <?= json_encode($current_status) ?>;
        let isScanning = false; 
        
        let hubInterval = null;

        function startHubTimer() {
            const timerEl = document.getElementById('countdown-timer');
            if (!timerEl) return;

            let remaining = parseInt(timerEl.getAttribute('data-remaining'), 10);
            if (hubInterval) clearInterval(hubInterval);

            if (remaining <= 0) {
                showCooldownModal();
                return;
            }

            // Immediately set the UI before interval starts to completely eliminate the flash
            let min = Math.floor(remaining / 60);
            let sec = remaining % 60;
            timerEl.innerHTML = (min < 10 ? "0" + min : min) + ":" + (sec < 10 ? "0" + sec : sec);

            hubInterval = setInterval(() => {
                remaining--; 
                if (remaining <= 0) {
                    clearInterval(hubInterval);
                    timerEl.innerHTML = "00:00";
                    if (navigator.vibrate) navigator.vibrate([500, 200, 500]); 
                    showCooldownModal();
                    return;
                }
                min = Math.floor(remaining / 60);
                sec = remaining % 60;
                timerEl.innerHTML = (min < 10 ? "0" + min : min) + ":" + (sec < 10 ? "0" + sec : sec);
            }, 1000);
        }

        // Helper function to show the modal
        function showCooldownModal() {
            const msgEl = document.getElementById('wait-message');
            if(msgEl) msgEl.innerText = "Cooldown Complete!";
            
            const modal = document.getElementById('cooldown-modal');
            if(modal) {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }
        }

        // Action triggered when they click the "Return to Dalipe" button inside the modal
        function acknowledgeCooldown() {
            const modal = document.getElementById('cooldown-modal');
            if(modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
            
            // Submits the hidden form that officially moves them out of the Hub in the database
            const form = document.getElementById('depart-form');
            if(form) form.submit();
        }

        let dispatchInterval = null;
        function startDispatchTimer() {
            const timerEl = document.getElementById('dispatch-countdown');
            if (!timerEl) return;

            let remaining = parseInt(timerEl.getAttribute('data-remaining'), 10);
            if (dispatchInterval) clearInterval(dispatchInterval);

            if (remaining <= 0) {
                timerEl.innerHTML = "00:00";
                timerEl.classList.replace('text-orange-500', 'text-green-500');
                return;
            }

            // Immediately set the UI before interval starts to completely eliminate the flash
            let min = Math.floor(remaining / 60);
            let sec = remaining % 60;
            timerEl.innerHTML = (min < 10 ? "0" + min : min) + ":" + (sec < 10 ? "0" + sec : sec);

            dispatchInterval = setInterval(() => {
                remaining--; 
                if (remaining <= 0) {
                    clearInterval(dispatchInterval);
                    timerEl.innerHTML = "00:00";
                    timerEl.classList.replace('text-orange-500', 'text-green-500');
                    return;
                }
                min = Math.floor(remaining / 60);
                sec = remaining % 60;
                timerEl.innerHTML = (min < 10 ? "0" + min : min) + ":" + (sec < 10 ? "0" + sec : sec);
            }, 1000);
        }

        if (currentStatus === 'In Hub') {
            startHubTimer();
        } else if (currentStatus === 'In Rob') {
            startDispatchTimer();
        }

        const alarmSound = document.getElementById('alarmAudio');
        let audioEnabled = (localStorage.getItem('pilaDrive_alarmEnabled') === 'true');
        let wakeLock = null;

        window.addEventListener('DOMContentLoaded', () => {
            if (audioEnabled) {
                setAlarmUI(true);
                document.body.addEventListener('click', primeAudio, { once: true });
            }
        });

        function primeAudio() {
            if (audioEnabled) {
                alarmSound.play().then(() => {
                    alarmSound.pause();
                    alarmSound.currentTime = 0;
                    requestWakeLock();
                }).catch(e => console.log("Awaiting manual interaction."));
            }
        }

        async function requestWakeLock() {
            if ('wakeLock' in navigator) {
                try {
                    wakeLock = await navigator.wakeLock.request('screen');
                    document.addEventListener('visibilitychange', async () => {
                        if (wakeLock !== null && document.visibilityState === 'visible') {
                            wakeLock = await navigator.wakeLock.request('screen');
                        }
                    });
                } catch (err) {}
            }
        }

        function setAlarmUI(isEnabled) {
            const btn = document.getElementById('activate-alarm-btn');
            const statusText = document.getElementById('alarm-status-text');
            if (isEnabled) {
                btn.innerText = "Disable Sound";
                btn.classList.replace('bg-orange-500', 'bg-slate-200');
                btn.classList.replace('text-white', 'text-slate-600');
                statusText.innerText = "Sound: Enabled";
                statusText.classList.replace('text-red-500', 'text-green-500');
            } else {
                btn.innerText = "Enable Sound";
                btn.classList.replace('bg-slate-200', 'bg-orange-500');
                btn.classList.replace('text-slate-600', 'text-white');
                statusText.innerText = "Sound: Disabled";
                statusText.classList.replace('text-green-500', 'text-red-500');
            }
        }

        function toggleAlarm() {
            if (audioEnabled) {
                audioEnabled = false;
                localStorage.setItem('pilaDrive_alarmEnabled', 'false');
                setAlarmUI(false);
                if (wakeLock !== null) wakeLock.release().then(() => { wakeLock = null; });
            } else {
                alarmSound.play().then(() => {
                    alarmSound.pause();
                    alarmSound.currentTime = 0;
                    audioEnabled = true;
                    localStorage.setItem('pilaDrive_alarmEnabled', 'true');
                    setAlarmUI(true);
                    requestWakeLock();
                }).catch(err => alert("Allow audio permissions."));
            }
        }

        function triggerAlarm() {
            if (audioEnabled) {
                alarmSound.play().catch(e => console.error(e));
                if (navigator.vibrate) navigator.vibrate([1000, 500, 1000, 500, 1000]); 
            }
            const modal = document.getElementById('alarm-modal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function stopAlarm() {
            alarmSound.pause();
            alarmSound.currentTime = 0;
            if (navigator.vibrate) navigator.vibrate(0); 
            const modal = document.getElementById('alarm-modal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
        
        function autoUpdate() {
            if (isScanning) return;

            fetch(window.location.pathname + '?ajax=1')
                .then(response => response.json())
                .then(data => {
                    
                    if (data.status === 'Called' && currentStatus !== 'Called') triggerAlarm();
                    else if (currentStatus === 'Called' && data.status !== 'Called') stopAlarm();

                    const container = document.getElementById('main-content');
                    if (!currentStatus && !data.status) return;

                    // SMART UPDATE: Clean the HTML strings to prevent the live timer from triggering a full page flash
                    let currentHtmlClean = container.innerHTML.replace(/data-remaining="-?\d+"/g, '');
                    let newHtmlClean = data.html.replace(/data-remaining="-?\d+"/g, '');
                    
                    // Ignore the live JS ticking differences (e.g., 14:59 vs --:--)
                    currentHtmlClean = currentHtmlClean.replace(/>\s*\d{2}:\d{2}\s*</g, '>--:--<');
                    newHtmlClean = newHtmlClean.replace(/>\s*\d{2}:\d{2}\s*</g, '>--:--<');

                    if (currentHtmlClean.trim() !== newHtmlClean.trim()) {
                        container.innerHTML = data.html.trim();
                        if (data.status === 'In Hub') {
                            startHubTimer();
                        } else if (data.status === 'In Rob') {
                            startDispatchTimer(); 
                        }
                    }
                    
                    currentStatus = data.status;
                })
                .catch(err => console.error(err));
        }

        setInterval(autoUpdate, 4000);

        let scanner = null;
        async function toggleCamera() {
            const btn = document.getElementById('scan-btn');
            const line = document.getElementById('scan-line');
            const placeholder = document.getElementById('camera-placeholder');

            if (isScanning) {
                await scanner.stop();
                isScanning = false; 
                btn.innerText = "Start Scanning";
                line.classList.add('hidden');
                placeholder.classList.remove('hidden');
                return;
            }

            if (!scanner) scanner = new Html5Qrcode("reader");

            try {
                btn.innerText = "Opening...";
                await scanner.start({ facingMode: "environment" }, { fps: 20, aspectRatio: 1.0 }, (text) => {
                    isScanning = false; 
                    scanner.stop();
                    document.getElementById('scanned_qr_content').value = text;
                    document.getElementById('qr-form').submit(); 
                });
                
                isScanning = true; 
                placeholder.classList.add('hidden');
                line.classList.remove('hidden');
                btn.innerText = "Stop Scanning";
            } catch (err) {
                alert("Camera error. Check permissions.");
                btn.innerText = "Start Scanning";
                isScanning = false;
            }
        }
    </script>
</body>
</html>