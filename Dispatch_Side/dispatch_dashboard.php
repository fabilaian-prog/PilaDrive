<?php
session_start();
date_default_timezone_set('Asia/Manila');
require_once("driverdb.php");

global $conn;

function sendPhilSMS($number, $name, $plate, $slot) {
    $api_token = '2589|RsHJUJxjWDaexs06NuS2I9uuH6Xov8evwEAoDsa4d9b273f1';
    $url = "https://dashboard.philsms.com/api/v3/sms/send";
    if (substr($number, 0, 1) === '0') { $number = '+63' . substr($number, 1); }
    
    // Dynamic slot name based on dispatcher type
    $slot_name = ($_SESSION['dispatcher_type'] ?? 'Rob') === 'Direct' ? 'Dalipe Slot' : 'Robinson Slot';
    
    $message = "PILADRIVE: Hello $name ($plate)! It's your turn. Please proceed to $slot_name $slot now.";
    $data = ['recipient' => $number, 'sender_id' => 'PhilSMS', 'type' => 'plain', 'message' => $message];
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ["Authorization: Bearer " . $api_token, "Content-Type: application/json", "Accept: application/json"]);
    $response = curl_exec($ch);
    curl_close($ch);
    return $response;
}

// Handle Logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_unset(); session_destroy();
    header("Location: dispatch_login.php"); exit();
}

if (!isset($_SESSION['dispatcherID'])) {
    die("Error: You must be logged in. <a href='dispatch_login.php'>Click here</a>");
}

$route = $_SESSION['dispatcher_route'];
$dispatcher_name = $_SESSION['dispatcher_name'];
$dispatcher_type = $_SESSION['dispatcher_type'] ?? 'Rob'; // 'Direct' or 'Rob'

// --- FIX: Map the 'Rob' dispatcher to look for 'Robinsons' drivers in the database ---
$target_driver_type = ($dispatcher_type === 'Rob') ? 'Robinsons' : 'Direct';

// --- NEW: Dynamic Slots based on Route ---
$route_slots_map = [
    'San Jose to Guinsang-an' => 4,
    'San Jose to Dao' => 3,
    'San Jose to Lindero' => 2,
    'San Jose to Anini-y' => 1
];
$total_slots = $route_slots_map[$route] ?? 2; // Fallback to 2 if route is missing

$timed_routes = ['San Jose to Dao', 'San Jose to Lindero', 'San Jose to Anini-y'];
$is_timed_route = in_array($route, $timed_routes) && $dispatcher_type === 'Rob';

// Fetch default dispatch timer for this route
$default_dispatch_minutes = 15; // Fallback
if ($is_timed_route) {
    $stmt = $conn->prepare("SELECT dispatch_minutes FROM route_settings WHERE route = ?");
    $stmt->bind_param("s", $route);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    if ($res && isset($res['dispatch_minutes'])) {
        $default_dispatch_minutes = intval($res['dispatch_minutes']);
    }
}

// AJAX Handlers
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (isset($data['action'])) {
        header('Content-Type: application/json');

        if ($data['action'] === 'call_next') {
            $slot = intval($data['slot']);
            $stmt = $conn->prepare("SELECT q.queue_Id, d.contactNo, d.driver, d.plateNo FROM queue q JOIN driver d ON q.jeepId = d.jeepID WHERE q.route = ? AND d.route_type = ? AND q.status = 'Waiting' ORDER BY q.time ASC LIMIT 1");
            $stmt->bind_param("ss", $route, $target_driver_type);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $q_id = $row['queue_Id'];
                $update = $conn->prepare("UPDATE queue SET status = 'Called', rob_slot = ? WHERE queue_Id = ?");
                $update->bind_param("ii", $slot, $q_id);
                $update->execute();
                sendPhilSMS($row['contactNo'], $row['driver'], $row['plateNo'], $slot);
                echo json_encode(['success' => true]);
            } else { echo json_encode(['success' => false, 'message' => 'No jeeps waiting.']); }
            exit;
        }
        
        if ($data['action'] === 'mark_arrived') {
            $slot = intval($data['slot']);
            if ($is_timed_route) {
                $stmt = $conn->prepare("SELECT dispatch_minutes FROM route_settings WHERE route = ?");
                $stmt->bind_param("s", $route);
                $stmt->execute();
                $res = $stmt->get_result()->fetch_assoc();
                $default_mins = ($res && isset($res['dispatch_minutes'])) ? intval($res['dispatch_minutes']) : 15;

                $update = $conn->prepare("UPDATE queue SET status = 'In Rob', dispatch_timer_until = DATE_ADD(NOW(), INTERVAL ? MINUTE) WHERE route = ? AND rob_slot = ? AND status = 'Called'");
                $update->bind_param("isi", $default_mins, $route, $slot);
            } else {
                $update = $conn->prepare("UPDATE queue SET status = 'In Rob' WHERE route = ? AND rob_slot = ? AND status = 'Called'");
                $update->bind_param("si", $route, $slot);
            }
            $update->execute();
            echo json_encode(['success' => true]); exit;
        }

        if ($data['action'] === 'update_default_timer') {
            $minutes = intval($data['minutes']);
            $update = $conn->prepare("INSERT INTO route_settings (route, dispatch_minutes) VALUES (?, ?) ON DUPLICATE KEY UPDATE dispatch_minutes = ?");
            $update->bind_param("sii", $route, $minutes, $minutes);
            $update->execute();
            echo json_encode(['success' => true]); exit;
        }
        
        if ($data['action'] === 'update_dispatch_timer') {
            $slot = intval($data['slot']);
            $minutes = intval($data['minutes']);
            $update = $conn->prepare("UPDATE queue SET dispatch_timer_until = DATE_ADD(NOW(), INTERVAL ? MINUTE) WHERE route = ? AND rob_slot = ? AND status = 'In Rob'");
            $update->bind_param("isi", $minutes, $route, $slot);
            $update->execute();
            echo json_encode(['success' => true]); exit;
        }

        if ($data['action'] === 'dispatch_out') {
            $slot = intval($data['slot']);
            $update = $conn->prepare("UPDATE queue SET status = 'Dispatched', rob_slot = NULL, dispatched_at = NOW(), dispatch_timer_until = NULL WHERE route = ? AND rob_slot = ? AND status = 'In Rob'");
            $update->bind_param("si", $route, $slot);
            $update->execute();
            echo json_encode(['success' => true]); exit;
        }
        
        if ($data['action'] === 'assign_specific') {
            $q_id = intval($data['queue_id']); $slot = intval($data['slot']);
            $stmt = $conn->prepare("SELECT d.contactNo, d.driver, d.plateNo FROM queue q JOIN driver d ON q.jeepId = d.jeepID WHERE q.queue_Id = ?");
            $stmt->bind_param("i", $q_id); $stmt->execute();
            $driver_data = $stmt->get_result()->fetch_assoc();
            if ($driver_data) {
                $update = $conn->prepare("UPDATE queue SET status = 'Called', rob_slot = ? WHERE queue_Id = ?");
                $update->bind_param("ii", $slot, $q_id); $update->execute();
                sendPhilSMS($driver_data['contactNo'], $driver_data['driver'], $driver_data['plateNo'], $slot);
                echo json_encode(['success' => true]);
            }
            exit;
        }
        
        if ($data['action'] === 'skip_jeep') {
            $q_id = intval($data['queue_id']);
            $update = $conn->prepare("UPDATE queue SET time = NOW() WHERE queue_Id = ?");
            $update->bind_param("i", $q_id); $update->execute();
            echo json_encode(['success' => true]); exit;
        }

        if ($data['action'] === 'resolve_lost_item') {
            $lf_id = intval($data['id']);
            $update = $conn->prepare("UPDATE lost_and_found SET status = 'Resolved' WHERE id = ?");
            $update->bind_param("i", $lf_id);
            $update->execute();
            echo json_encode(['success' => true]); exit;
        }

        if ($data['action'] === 'toggle_terminal_status') {
            $new_status = intval($data['is_closed']); // 1 = closed, 0 = open
            $closed_at = $new_status === 1 ? date('Y-m-d H:i:s') : null;
            $closed_by = $new_status === 1 ? $dispatcher_name : null;
            $update = $conn->prepare("INSERT INTO terminal_status (route, is_closed, closed_at, closed_by) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE is_closed = VALUES(is_closed), closed_at = VALUES(closed_at), closed_by = VALUES(closed_by)");
            $update->bind_param("siss", $route, $new_status, $closed_at, $closed_by);
            $update->execute();
            echo json_encode(['success' => true, 'is_closed' => $new_status]); exit;
        }
    }
}

// Fetch current terminal status (default to OPEN if no row exists)
$terminal_is_closed = 0;
$terminal_closed_at = null;
$ts_stmt = $conn->prepare("SELECT is_closed, closed_at FROM terminal_status WHERE route = ?");
if ($ts_stmt) {
    $ts_stmt->bind_param("s", $route);
    $ts_stmt->execute();
    $ts_res = $ts_stmt->get_result()->fetch_assoc();
    if ($ts_res) {
        $terminal_is_closed = intval($ts_res['is_closed']);
        $terminal_closed_at = $ts_res['closed_at'];
    }
}

// Fetch Data for Slots dynamically
$loading_bays = [];
for ($i = 1; $i <= $total_slots; $i++) {
    $loading_bays[$i] = null;
}
$empty_bays = [];

$bay_stmt = $conn->prepare("SELECT q.rob_slot, q.status, TIMESTAMPDIFF(SECOND, NOW(), q.dispatch_timer_until) as timer_left, d.plateNo, d.driver FROM queue q JOIN driver d ON q.jeepId = d.jeepID WHERE q.route = ? AND d.route_type = ? AND q.status IN ('Called', 'In Rob') AND q.rob_slot <= ?");
$bay_stmt->bind_param("ssi", $route, $target_driver_type, $total_slots);
$bay_stmt->execute();
$bay_result = $bay_stmt->get_result();
while ($row = $bay_result->fetch_assoc()) {
    $loading_bays[$row['rob_slot']] = [
        'plateNo' => $row['plateNo'], 
        'driver' => $row['driver'], 
        'status' => $row['status'],
        'timer_left' => $row['timer_left'] !== null ? intval($row['timer_left']) : 0
    ];
}
foreach ($loading_bays as $slot => $bay) { if ($bay === null) $empty_bays[] = $slot; }

// Fetch Waiting Queue
$waiting_queue = [];
$queue_stmt = $conn->prepare("SELECT q.queue_Id, q.time, d.plateNo, d.driver FROM queue q JOIN driver d ON q.jeepId = d.jeepID WHERE q.route = ? AND d.route_type = ? AND q.status = 'Waiting' ORDER BY q.time ASC");
$queue_stmt->bind_param("ss", $route, $target_driver_type);
$queue_stmt->execute();
$queue_result = $queue_stmt->get_result();
while ($row = $queue_result->fetch_assoc()) {
    $waiting_queue[] = ['queue_Id' => $row['queue_Id'], 'plateNo' => $row['plateNo'], 'driver' => $row['driver'], 'time' => date('h:i A', strtotime($row['time']))];
}

// Fetch Pending Lost and Found
$lost_items = [];
$lf_stmt = $conn->prepare("SELECT id, passenger_name, description, contact_number, date_lost, time_lost, reported_at FROM lost_and_found WHERE route = ? AND (status IS NULL OR status != 'Resolved') ORDER BY reported_at DESC");
if ($lf_stmt) {
    $lf_stmt->bind_param("s", $route);
    $lf_stmt->execute();
    $lf_result = $lf_stmt->get_result();
    while ($row = $lf_result->fetch_assoc()) {
        $lost_items[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>PilaDrive | Dispatcher Portal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #F8FAFC; }
        .bg-pattern {
            background-color: #0F172A;
            background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%231e293b' fill-opacity='0.4'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }
        .custom-scrollbar::-webkit-scrollbar { width: 4px; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #CBD5E1; border-radius: 10px; }
        .modal-enter { opacity: 1; pointer-events: auto; }
        .modal-leave { opacity: 0; pointer-events: none; }
    </style>
</head>
<body class="antialiased pb-10" onload="startClock(); startDispatchTimers();">

    <!-- ===== PILADRIVE MODAL SYSTEM ===== -->
    <style>
        #pilaModal-overlay {
            position: fixed; inset: 0; z-index: 9999;
            background: rgba(15,23,42,0.55); backdrop-filter: blur(4px);
            display: flex; align-items: center; justify-content: center;
            opacity: 0; pointer-events: none;
            transition: opacity 0.2s ease;
        }
        #pilaModal-overlay.open { opacity: 1; pointer-events: all; }
        #pilaModal-box {
            background: #fff; border-radius: 1.25rem;
            padding: 2rem 2rem 1.5rem;
            max-width: 420px; width: 90%;
            box-shadow: 0 25px 60px rgba(15,23,42,0.18);
            transform: scale(0.93) translateY(10px);
            transition: transform 0.22s cubic-bezier(.34,1.56,.64,1);
            text-align: center;
        }
        #pilaModal-overlay.open #pilaModal-box { transform: scale(1) translateY(0); }
        #pilaModal-icon { font-size: 2.5rem; margin-bottom: .5rem; }
        #pilaModal-title { font-size: 1.15rem; font-weight: 800; color: #0f172a; margin-bottom: .35rem; }
        #pilaModal-msg { font-size: .9rem; color: #475569; margin-bottom: 1.4rem; line-height: 1.55; }
        .pilaModal-btn {
            padding: .55rem 1.4rem; border-radius: .75rem; font-weight: 700;
            font-size: .85rem; cursor: pointer; border: none; transition: all .15s;
        }
        .pilaModal-btn-primary { background: #f97316; color: #fff; }
        .pilaModal-btn-primary:hover { background: #ea6b0f; }
        .pilaModal-btn-danger  { background: #ef4444; color: #fff; }
        .pilaModal-btn-danger:hover  { background: #dc2626; }
        .pilaModal-btn-cancel  { background: #f1f5f9; color: #475569; }
        .pilaModal-btn-cancel:hover  { background: #e2e8f0; }
        #pilaModal-actions { display: flex; gap: .75rem; justify-content: center; }
    </style>
    <div id="pilaModal-overlay">
        <div id="pilaModal-box">
            <div id="pilaModal-icon"></div>
            <div id="pilaModal-title"></div>
            <div id="pilaModal-msg"></div>
            <div id="pilaModal-actions"></div>
        </div>
    </div>
    <!-- =================================== -->

    <div class="bg-pattern pt-6 pb-12 w-full flex flex-col px-4 shrink-0 relative overflow-hidden">
        <div class="max-w-7xl mx-auto w-full">
            <div class="flex items-center justify-between w-full mb-4">
                <div class="bg-white/10 backdrop-blur-md p-2 px-4 rounded-xl border border-white/10">
                    <h1 class="text-xl font-black text-white tracking-tighter uppercase italic leading-none">
                        Pila<span class="text-orange-500">Drive</span>
                    </h1>
                </div>
                
                <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap justify-end">
                    <button onclick="openTerminalStatusModal()" class="<?php echo $terminal_is_closed ? 'bg-red-600/90 hover:bg-red-600 border-red-400' : 'bg-green-600/90 hover:bg-green-600 border-green-400'; ?> border backdrop-blur-md text-white text-[10px] font-black uppercase tracking-widest px-2.5 py-2 rounded-lg transition-all shadow flex items-center gap-1 shrink-0 whitespace-nowrap">
                        <span class="w-1.5 h-1.5 rounded-full bg-white <?php echo $terminal_is_closed ? '' : 'animate-pulse'; ?>"></span>
                        <span class="hidden sm:inline">Terminal:</span>
                        <span><?php echo $terminal_is_closed ? 'Closed' : 'Open'; ?></span>
                    </button>
                    <button onclick="openLostFoundModal()" class="bg-slate-800/80 border border-slate-600 backdrop-blur-md hover:bg-slate-700 text-white text-[10px] font-black uppercase tracking-widest px-2.5 py-2 rounded-lg transition-all shadow flex items-center gap-1 shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-3.5 h-3.5 text-orange-400 shrink-0"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" /></svg>
                        <span class="hidden sm:inline whitespace-nowrap">Left Items</span>
                        <span id="lf-badge-container">
                            <?php if(count($lost_items) > 0): ?>
                                <span class="bg-orange-500 text-white px-1.5 py-0.5 rounded-md text-[9px] leading-none"><?php echo count($lost_items); ?></span>
                            <?php endif; ?>
                        </span>
                    </button>
                    <a href="?action=logout" class="bg-red-600/90 hover:bg-red-600 text-white text-[10px] font-black uppercase tracking-widest px-3 py-2 rounded-lg transition-all shrink-0 whitespace-nowrap leading-none flex items-center">Log Out</a>
                </div>
            </div>
            
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                <div class="inline-flex flex-col gap-1">
                    <div class="inline-flex items-center gap-2 bg-slate-800/40 border border-white/5 px-2.5 py-1 rounded-md w-fit">
                        <span class="w-1.5 h-1.5 rounded-full <?php echo $dispatcher_type === 'Direct' ? 'bg-purple-500' : 'bg-orange-500'; ?> animate-pulse"></span>
                        <p class="text-slate-300 font-bold uppercase tracking-widest text-[8px]"><?php echo strtoupper($dispatcher_type); ?> Dispatcher</p>
                    </div>
                    <h2 class="text-white font-black text-2xl uppercase italic"><?php echo htmlspecialchars($dispatcher_name); ?></h2>
                    <p class="text-slate-400 text-xs font-bold uppercase tracking-widest"><?php echo htmlspecialchars($route); ?> Route</p>
                </div>
                <div class="text-left md:text-right">
                    <p class="text-orange-500 font-black text-2xl leading-none" id="current-time"><?php echo date('h:i A'); ?></p>
                    <p class="text-slate-400 text-[10px] font-bold uppercase mt-1" id="current-date"><?php echo date('l, F j'); ?></p>
                </div>
            </div>
        </div>
    </div>

    <div id="main-content" data-empty-bays='<?php echo json_encode($empty_bays); ?>' class="max-w-7xl mx-auto px-4 -mt-6 relative z-20">
        <?php if ($terminal_is_closed): ?>
            <div class="mb-4 bg-red-50 border-2 border-red-200 rounded-2xl p-4 flex items-center justify-between shadow-lg">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-red-500 text-white rounded-xl flex items-center justify-center shrink-0 shadow-md">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-5 h-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-[9px] font-black uppercase tracking-widest text-red-500">Notice to Passengers</p>
                        <p class="text-sm font-black text-red-700 uppercase italic leading-tight">Terminal is Closed for this Route</p>
                        <?php if ($terminal_closed_at): ?>
                            <p class="text-[10px] font-bold text-red-500/70 mt-0.5">Since <?php echo date('M j, g:i A', strtotime($terminal_closed_at)); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <button onclick="openTerminalStatusModal()" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-xl text-[10px] font-black uppercase tracking-widest active:scale-95 transition-all shadow-md shrink-0">Reopen</button>
            </div>
        <?php endif; ?>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <div class="lg:col-span-2 space-y-4">
                
                <div class="flex items-center justify-between px-1">
                    <h2 class="text-[10px] font-black uppercase tracking-widest text-slate-500">
                        <?php echo $dispatcher_type === 'Direct' ? 'Dalipe Slots' : 'Robinson Slots'; ?>
                    </h2>
                    
                    <div class="flex gap-2 items-center">
                        <span class="bg-green-500/10 text-green-500 px-2 py-0.5 rounded text-[8px] font-black uppercase border border-green-500/20">System Online</span>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3 md:gap-4">
                    <?php for ($i = 1; $i <= $total_slots; $i++): $bay = $loading_bays[$i]; ?>
                        <div class="bg-white rounded-[1rem] md:rounded-2xl p-3 md:p-5 border <?php echo $bay ? ($bay['status'] === 'Called' ? 'border-blue-200' : 'border-orange-200') : 'border-slate-100 border-dashed'; ?> shadow-xl flex flex-col justify-between">
                            
                            <div class="flex flex-row justify-between items-center gap-2 mb-2 md:mb-4">
                                <div class="w-8 h-8 md:w-10 md:h-10 <?php echo $bay ? ($bay['status'] === 'Called' ? 'bg-blue-600' : 'bg-orange-500') : 'bg-slate-900'; ?> text-white rounded-lg md:rounded-xl flex items-center justify-center font-black text-sm md:text-lg shadow-lg shrink-0">
                                    <?php echo $i; ?>
                                </div>
                                <?php if($bay): ?>
                                    <span class="text-[7px] md:text-[8px] font-black px-1.5 md:px-2 py-1 rounded uppercase tracking-tighter text-right <?php echo $bay['status'] === 'Called' ? 'bg-blue-50 text-blue-600 animate-pulse' : 'bg-orange-50 text-orange-600'; ?>">
                                        <?php echo $bay['status'] === 'Called' ? 'Dispatched' : 'In Slot'; ?>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <div class="flex-grow flex flex-col justify-end">
                                <?php if ($bay): ?>
                                    <div class="mb-3 md:mb-5">
                                        <h3 class="text-base md:text-2xl font-black text-slate-900 leading-tight truncate"><?php echo htmlspecialchars($bay['plateNo']); ?></h3>
                                        <p class="text-[8px] md:text-[10px] font-bold text-slate-400 uppercase tracking-wide truncate"><?php echo htmlspecialchars($bay['driver']); ?></p>
                                    </div>

                                    <?php if ($bay['status'] === 'In Rob' && $is_timed_route): ?>
                                        <div class="mb-3 p-2 bg-slate-50 rounded-lg border border-slate-200 text-center flex flex-col justify-center items-center">
                                            <p class="text-[7px] font-black text-slate-400 uppercase tracking-widest mb-1">Dispatch Timer</p>
                                            <div class="flex items-center gap-2">
                                                <span class="dispatch-timer text-lg font-black font-mono text-orange-500" data-remaining="<?php echo max(0, $bay['timer_left']); ?>">--:--</span>
                                                <button onclick="openBayTimerModal(<?php echo $i; ?>)" class="bg-white border border-slate-200 text-slate-600 px-2 py-1 rounded text-[8px] font-black uppercase hover:bg-slate-100 transition-all shadow-sm">Edit</button>
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <button onclick="<?php echo $bay['status'] === 'Called' ? "markArrived($i)" : "dispatchOut($i)"; ?>" 
                                        class="w-full py-2 md:py-3 rounded-lg md:rounded-xl text-[8px] md:text-[10px] font-black uppercase tracking-widest transition-all active:scale-95 shadow-md leading-tight <?php echo $bay['status'] === 'Called' ? 'bg-blue-600 text-white' : 'bg-slate-900 text-white'; ?>">
                                        <?php echo $bay['status'] === 'Called' ? 'Mark Arrived' : 'Dispatch'; ?>
                                    </button>
                                <?php else: ?>
                                    <div class="py-2 md:py-4 text-center opacity-40 mb-1">
                                        <p class="text-[8px] md:text-[10px] font-black uppercase text-slate-400">Empty Slot</p>
                                    </div>
                                    <button <?php echo count($waiting_queue) > 0 ? "onclick='callNext($i)'" : "disabled"; ?> 
                                        class="w-full py-2 md:py-3 rounded-lg md:rounded-xl text-[8px] md:text-[10px] font-black uppercase tracking-widest shadow-sm transition-all leading-tight <?php echo count($waiting_queue) > 0 ? 'bg-orange-500 text-white active:scale-95' : 'bg-slate-100 text-slate-400 cursor-not-allowed'; ?>">
                                        Notify Slot <?php echo $i; ?> <?php if(count($waiting_queue) > 0) echo "(" . count($waiting_queue) . " waiting)"; ?>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>

            <div class="space-y-4">
                <div class="flex items-center justify-between px-1">
                    <h2 class="text-[10px] font-black uppercase tracking-widest text-slate-500">Waiting Queue</h2>
                    <div class="flex items-center gap-2">
                        <?php if ($is_timed_route): ?>
                            <button onclick="openDefaultTimerModal()" class="bg-white border border-slate-200 text-orange-600 px-2.5 py-1 rounded-md text-[8px] font-black uppercase hover:bg-orange-50 transition-all shadow-sm">
                                Timer: <?php echo $default_dispatch_minutes; ?>m ✎
                            </button>
                        <?php endif; ?>
                        <span class="text-orange-500 font-black text-[10px]"><?php echo count($waiting_queue); ?> Vehicles</span>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-slate-100 shadow-xl p-3 max-h-[600px] overflow-y-auto custom-scrollbar">
                    <?php if (count($waiting_queue) > 0): $pos = 1; foreach ($waiting_queue as $jeep): ?>
                        <div onclick="openJeepModal(<?php echo $jeep['queue_Id']; ?>, '<?php echo htmlspecialchars(addslashes($jeep['plateNo'])); ?>', '<?php echo htmlspecialchars(addslashes($jeep['driver'])); ?>', '<?php echo $jeep['time']; ?>', <?php echo $pos; ?>)"
                                class="flex items-center justify-between p-3 mb-2 rounded-xl border <?php echo $pos === 1 ? 'border-orange-200 bg-orange-50/30' : 'border-slate-50 bg-white'; ?> cursor-pointer active:scale-95 transition-all">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-lg <?php echo $pos === 1 ? 'bg-orange-500 text-white' : 'bg-slate-100 text-slate-400'; ?> flex items-center justify-center font-black text-xs">
                                    <?php echo $pos; ?>
                                </div>
                                <div>
                                    <p class="font-black text-xs text-slate-900"><?php echo htmlspecialchars($jeep['plateNo']); ?></p>
                                    <p class="text-[8px] font-bold text-slate-400 uppercase truncate max-w-[100px]"><?php echo htmlspecialchars($jeep['driver']); ?></p>
                                </div>
                            </div>
                            <div class="text-right">
                                <p class="text-[8px] font-black text-slate-400"><?php echo $jeep['time']; ?></p>
                                <?php if($pos === 1): ?>
                                    <span class="text-[7px] font-black uppercase text-orange-500 animate-pulse">Ready</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php $pos++; endforeach; else: ?>
                        <div class="py-20 text-center">
                            <p class="text-[10px] font-black text-slate-300 uppercase">Queue is empty</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
        </div>
    </div>

    <div id="jeep-modal" class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-[60] flex items-center justify-center p-4 transition-all duration-300 modal-leave">
        <div class="bg-white w-full max-w-sm rounded-3xl shadow-2xl overflow-hidden">
            <div class="p-6">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="font-black text-sm text-slate-900 uppercase italic">Queue Management</h3>
                    <button onclick="closeModal()" class="text-slate-400 hover:text-slate-900">✕</button>
                </div>
                <div class="bg-slate-50 p-4 rounded-2xl mb-6 border border-slate-100 flex items-center gap-4">
                    <div class="w-12 h-12 bg-orange-500 text-white rounded-xl flex items-center justify-center font-black text-xl shadow-lg">#<span id="modal-pos"></span></div>
                    <div>
                        <p class="font-black text-xl text-slate-900 leading-none" id="modal-plate"></p>
                        <p class="text-[10px] font-bold text-orange-500 mt-1 uppercase" id="modal-driver"></p>
                    </div>
                </div>
                <div class="space-y-4">
                    <p class="text-[9px] font-black uppercase text-slate-400 tracking-widest text-center">Assign to Available Slot</p>
                    <div class="grid grid-cols-2 gap-2" id="modal-bays-container"></div>
                    <p id="no-bays-msg" class="text-[10px] font-bold text-red-500 hidden text-center bg-red-50 py-2 rounded-lg">No empty slots available.</p>
                    <div class="pt-4 border-t border-slate-100">
                        <button onclick="skipCurrentJeep()" class="w-full py-3 rounded-xl bg-white text-slate-400 font-black text-[10px] uppercase border border-slate-200 active:scale-95 transition-all">Move to Back</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="default-timer-modal" class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-[70] flex items-center justify-center p-4 transition-all duration-300 modal-leave">
        <div class="bg-white w-full max-w-xs rounded-3xl shadow-2xl overflow-hidden">
            <div class="p-6 text-center">
                <h3 class="font-black text-lg text-slate-900 uppercase italic mb-2">Default Timer</h3>
                <p class="text-[10px] font-medium text-slate-500 mb-5">Set the auto-dispatch wait time (in minutes) for jeeps arriving at the slot.</p>
                <input type="number" id="default-timer-input" value="<?php echo $default_dispatch_minutes; ?>" class="w-full bg-slate-50 border border-slate-200 text-slate-900 text-3xl font-black p-3 rounded-xl text-center mb-5 focus:outline-none focus:border-orange-500">
                <div class="flex gap-2">
                    <button onclick="closeDefaultTimerModal()" class="w-1/2 py-3 rounded-xl bg-slate-100 text-slate-600 font-black text-[10px] uppercase shadow-sm active:scale-95 transition-all">Cancel</button>
                    <button onclick="saveDefaultTimer()" class="w-1/2 py-3 rounded-xl bg-orange-500 text-white font-black text-[10px] uppercase shadow-md active:scale-95 transition-all">Save</button>
                </div>
            </div>
        </div>
    </div>

    <div id="bay-timer-modal" class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-[70] flex items-center justify-center p-4 transition-all duration-300 modal-leave">
        <div class="bg-white w-full max-w-xs rounded-3xl shadow-2xl overflow-hidden">
            <div class="p-6 text-center">
                <h3 class="font-black text-lg text-slate-900 uppercase italic mb-2">Edit Slot Timer</h3>
                <p class="text-[10px] font-medium text-slate-500 mb-5">Adjust the remaining dispatch time for <strong class="text-slate-800">Slot <span id="bay-timer-slot-display"></span></strong>.</p>
                <input type="hidden" id="bay-timer-slot-input">
                <input type="number" id="bay-timer-input" value="15" class="w-full bg-slate-50 border border-slate-200 text-slate-900 text-3xl font-black p-3 rounded-xl text-center mb-5 focus:outline-none focus:border-blue-500">
                <div class="flex gap-2">
                    <button onclick="closeBayTimerModal()" class="w-1/2 py-3 rounded-xl bg-slate-100 text-slate-600 font-black text-[10px] uppercase shadow-sm active:scale-95 transition-all">Cancel</button>
                    <button onclick="saveBayTimer()" class="w-1/2 py-3 rounded-xl bg-blue-600 text-white font-black text-[10px] uppercase shadow-md active:scale-95 transition-all">Update</button>
                </div>
            </div>
        </div>
    </div>

    <div id="terminal-status-modal" class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-[70] flex items-center justify-center p-4 transition-all duration-300 modal-leave">
        <div class="bg-white w-full max-w-xs rounded-3xl shadow-2xl overflow-hidden">
            <div class="p-6 text-center">
                <div class="mx-auto w-14 h-14 <?php echo $terminal_is_closed ? 'bg-green-100 text-green-600' : 'bg-red-100 text-red-600'; ?> rounded-full flex items-center justify-center mb-4">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-7 h-7">
                        <?php if ($terminal_is_closed): ?>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        <?php else: ?>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                        <?php endif; ?>
                    </svg>
                </div>
                <h3 class="font-black text-lg text-slate-900 uppercase italic mb-2">
                    <?php echo $terminal_is_closed ? 'Reopen Terminal?' : 'Close Terminal?'; ?>
                </h3>
                <p class="text-[11px] font-medium text-slate-500 mb-5 leading-relaxed">
                    <?php if ($terminal_is_closed): ?>
                        Passengers will see this route as <span class="text-green-600 font-black">OPEN</span> and will be able to wait for jeeps again.
                    <?php else: ?>
                        Passengers will see this route as <span class="text-red-600 font-black">CLOSED</span>. Use this when no more jeeps will dispatch tonight.
                    <?php endif; ?>
                </p>
                <div class="flex gap-2">
                    <button onclick="closeTerminalStatusModal()" class="w-1/2 py-3 rounded-xl bg-slate-100 text-slate-600 font-black text-[10px] uppercase shadow-sm active:scale-95 transition-all">Cancel</button>
                    <button onclick="confirmToggleTerminal()" class="w-1/2 py-3 rounded-xl <?php echo $terminal_is_closed ? 'bg-green-600 hover:bg-green-700' : 'bg-red-600 hover:bg-red-700'; ?> text-white font-black text-[10px] uppercase shadow-md active:scale-95 transition-all">
                        <?php echo $terminal_is_closed ? 'Reopen' : 'Close It'; ?>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div id="lost-found-modal" class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-[60] flex items-center justify-center p-4 transition-all duration-300 modal-leave">
        <div class="bg-white w-full max-w-md rounded-3xl shadow-2xl overflow-hidden flex flex-col max-h-[85vh]">
            <div class="p-6 pb-4 border-b border-slate-100 flex justify-between items-center bg-slate-900 text-white rounded-t-3xl">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-orange-500/20 text-orange-400 rounded-full flex items-center justify-center border border-orange-500/30">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-5 h-5"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" /></svg>
                    </div>
                    <div>
                        <h3 class="font-black text-lg uppercase italic leading-none">Left Items Inquiry</h3>
                        <p class="text-[9px] font-bold text-slate-400 uppercase mt-1"><?php echo htmlspecialchars($route); ?> Route Reports</p>
                    </div>
                </div>
                <button onclick="closeLostFoundModal()" class="text-slate-400 hover:text-white bg-white/10 p-1.5 rounded-full transition-all">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-5 h-5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>
            
            <div id="lost-found-content" class="p-4 overflow-y-auto custom-scrollbar flex-grow bg-slate-50">
                <?php if (count($lost_items) > 0): ?>
                    <div class="space-y-3">
                        <?php foreach ($lost_items as $item): ?>
                            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex flex-col">
                                <div class="flex justify-between items-start mb-3">
                                    <div>
                                        <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Passenger</p>
                                        <p class="text-xs font-black text-slate-800 uppercase mt-0.5"><?php echo !empty($item['passenger_name']) ? htmlspecialchars($item['passenger_name']) : 'Unknown User'; ?></p>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">When Lost</p>
                                        <p class="text-[10px] font-bold text-slate-600 mt-0.5 bg-slate-100 px-2 py-0.5 rounded-md">
                                            <?php 
                                            if (!empty($item['date_lost']) && $item['date_lost'] !== '0000-00-00') {
                                                echo date('M d, Y', strtotime($item['date_lost']));
                                                if (!empty($item['time_lost'])) echo ' - ' . date('h:i A', strtotime($item['time_lost']));
                                            } else { echo 'Not specified'; }
                                            ?>
                                        </p>
                                    </div>
                                </div>
                                <div class="bg-slate-50 p-3 rounded-xl border border-slate-100 mb-3">
                                    <p class="text-sm font-semibold text-slate-700 leading-snug">"<?php echo htmlspecialchars($item['description']); ?>"</p>
                                </div>
                                <div class="bg-orange-50 border border-orange-100 rounded-lg p-2.5 flex items-center justify-between">
                                    <div>
                                        <p class="text-[9px] font-black text-orange-600/70 uppercase tracking-widest mb-0.5">Contact Number</p>
                                        <p class="text-sm font-black text-orange-600 leading-none"><?php echo htmlspecialchars($item['contact_number']); ?></p>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-[8px] font-black text-orange-600/50 uppercase tracking-widest mb-0.5">System Logged</p>
                                        <p class="text-[9px] font-bold text-orange-600/80 leading-none"><?php echo date('M d, g:i A', strtotime($item['reported_at'])); ?></p>
                                    </div>
                                </div>
                                <div class="mt-3 pt-3 border-t border-slate-100 flex justify-end">
                                    <button onclick="resolveLostItem(<?php echo $item['id']; ?>)" class="bg-green-50 hover:bg-green-100 text-green-600 px-4 py-2 rounded-lg text-[9px] font-black uppercase tracking-widest transition-all active:scale-95 border border-green-200">Mark as Resolved</button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="py-16 text-center text-slate-400 uppercase font-black text-xs">No Reports Yet</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // ===== PILADRIVE MODAL SYSTEM =====
        function pilaModal({ icon, title, msg, buttons }) {
            const overlay = document.getElementById('pilaModal-overlay');
            document.getElementById('pilaModal-icon').textContent = icon || '';
            document.getElementById('pilaModal-title').textContent = title || '';
            document.getElementById('pilaModal-msg').textContent = msg || '';
            const actions = document.getElementById('pilaModal-actions');
            actions.innerHTML = '';
            (buttons || []).forEach(btn => {
                const b = document.createElement('button');
                b.className = 'pilaModal-btn ' + (btn.cls || 'pilaModal-btn-primary');
                b.textContent = btn.label;
                b.onclick = () => { overlay.classList.remove('open'); btn.action && btn.action(); };
                actions.appendChild(b);
            });
            overlay.classList.add('open');
        }
        function pilaAlert(msg, { icon='✅', title='Notice' } = {}) {
            if (/error|fail/i.test(msg)) { icon='❌'; title='Error'; }
            pilaModal({ icon, title, msg, buttons: [{ label:'OK', cls:'pilaModal-btn-primary' }] });
        }
        function pilaConfirm(msg, onConfirm, { icon='⚠️', title='Are you sure?', danger=false } = {}) {
            pilaModal({
                icon, title, msg,
                buttons: [
                    { label: 'Cancel', cls: 'pilaModal-btn-cancel' },
                    { label: 'Confirm', cls: danger ? 'pilaModal-btn-danger' : 'pilaModal-btn-primary', action: onConfirm }
                ]
            });
        }
        // ==================================

        let selectedJeepId = null;
        let isModalOpen = false;
        let dispatchTimersInterval = null;

        function updateClock() {
            const now = new Date();
            document.getElementById('current-time').textContent = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', hour12: true });
            document.getElementById('current-date').textContent = now.toLocaleDateString([], { weekday: 'long', month: 'long', day: 'numeric' });
        }

        function startDispatchTimers() {
            if (dispatchTimersInterval) clearInterval(dispatchTimersInterval);
            
            const timers = document.querySelectorAll('.dispatch-timer');
            if (timers.length === 0) return;

            timers.forEach(timerEl => {
                let remaining = parseInt(timerEl.getAttribute('data-remaining'), 10);
                if (remaining <= 0) {
                    timerEl.innerHTML = "00:00";
                    timerEl.classList.replace('text-orange-500', 'text-green-500');
                } else {
                    const minutes = Math.floor(remaining / 60);
                    const seconds = remaining % 60;
                    timerEl.innerHTML = (minutes < 10 ? "0" + minutes : minutes) + ":" + (seconds < 10 ? "0" + seconds : seconds);
                }
            });

            dispatchTimersInterval = setInterval(() => {
                timers.forEach(timerEl => {
                    let remaining = parseInt(timerEl.getAttribute('data-remaining'), 10);
                    if (remaining <= 0) return;
                    
                    remaining--;
                    timerEl.setAttribute('data-remaining', remaining);
                    
                    if (remaining <= 0) {
                        timerEl.innerHTML = "00:00";
                        timerEl.classList.replace('text-orange-500', 'text-green-500');
                        return;
                    }

                    const minutes = Math.floor(remaining / 60);
                    const seconds = remaining % 60;
                    timerEl.innerHTML = (minutes < 10 ? "0" + minutes : minutes) + ":" + (seconds < 10 ? "0" + seconds : seconds);
                });
            }, 1000);
        }

        function autoUpdate() {
            if (isModalOpen) return;
            fetch(window.location.href)
                .then(res => res.text())
                .then(html => {
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    const newMain = doc.getElementById('main-content');
                    const currMain = document.getElementById('main-content');
                    if (newMain && currMain && newMain.innerHTML !== currMain.innerHTML) {
                        currMain.innerHTML = newMain.innerHTML;
                        currMain.dataset.emptyBays = newMain.dataset.emptyBays;
                        startDispatchTimers(); 
                    }
                }).catch(err => console.error("Update failed", err));
        }

        function startClock() {
            updateClock();
            setInterval(updateClock, 1000);
            setInterval(autoUpdate, 5000);
        }

        // --- MODAL CONTROLS ---
        function openDefaultTimerModal() {
            isModalOpen = true;
            document.getElementById('default-timer-modal').classList.replace('modal-leave', 'modal-enter');
        }
        function closeDefaultTimerModal() {
            isModalOpen = false;
            document.getElementById('default-timer-modal').classList.replace('modal-enter', 'modal-leave');
        }
        function saveDefaultTimer() {
            const mins = document.getElementById('default-timer-input').value;
            if (mins !== null && !isNaN(mins) && mins > 0) {
                post('update_default_timer', { minutes: parseInt(mins) });
            }
        }

        function openBayTimerModal(slot) {
            isModalOpen = true;
            document.getElementById('bay-timer-slot-display').innerText = slot;
            document.getElementById('bay-timer-slot-input').value = slot;
            const timerEl = document.querySelector(`[onclick="openBayTimerModal(${slot})"]`).previousElementSibling;
            if (timerEl) {
                let remaining = parseInt(timerEl.getAttribute('data-remaining'), 10);
                document.getElementById('bay-timer-input').value = Math.max(1, Math.ceil(remaining / 60));
            }
            document.getElementById('bay-timer-modal').classList.replace('modal-leave', 'modal-enter');
        }
        function closeBayTimerModal() {
            isModalOpen = false;
            document.getElementById('bay-timer-modal').classList.replace('modal-enter', 'modal-leave');
        }
        function saveBayTimer() {
            const slot = document.getElementById('bay-timer-slot-input').value;
            const mins = document.getElementById('bay-timer-input').value;
            if (mins !== null && !isNaN(mins) && mins > 0) {
                post('update_dispatch_timer', { slot: parseInt(slot), minutes: parseInt(mins) });
            }
        }

        function openJeepModal(queueId, plate, driver, time, pos) {
            isModalOpen = true; 
            selectedJeepId = queueId;
            document.getElementById('modal-pos').innerText = pos;
            document.getElementById('modal-plate').innerText = plate;
            document.getElementById('modal-driver').innerText = driver;
            
            const baysContainer = document.getElementById('modal-bays-container');
            const noBaysMsg = document.getElementById('no-bays-msg');
            baysContainer.innerHTML = '';
            
            const freshEmptyBays = JSON.parse(document.getElementById('main-content').dataset.emptyBays || "[]");
            
            if (freshEmptyBays.length > 0) {
                baysContainer.classList.remove('hidden'); 
                noBaysMsg.classList.add('hidden');
                freshEmptyBays.forEach(slot => {
                    const btn = document.createElement('button');
                    btn.className = "py-3 rounded-xl bg-slate-900 text-white font-black text-[10px] uppercase active:scale-95 transition-all";
                    btn.innerText = `Slot ${slot}`;
                    btn.onclick = () => assignJeepToSlot(slot);
                    baysContainer.appendChild(btn);
                });
            } else { 
                baysContainer.classList.add('hidden'); 
                noBaysMsg.classList.remove('hidden'); 
            }
            document.getElementById('jeep-modal').classList.replace('modal-leave', 'modal-enter');
        }

        function closeModal() { isModalOpen = false; document.getElementById('jeep-modal').classList.replace('modal-enter', 'modal-leave'); }
        function openLostFoundModal() { isModalOpen = true; document.getElementById('lost-found-modal').classList.replace('modal-leave', 'modal-enter'); }
        function closeLostFoundModal() { isModalOpen = false; document.getElementById('lost-found-modal').classList.replace('modal-enter', 'modal-leave'); }

        function openTerminalStatusModal() {
            isModalOpen = true;
            document.getElementById('terminal-status-modal').classList.replace('modal-leave', 'modal-enter');
        }
        function closeTerminalStatusModal() {
            isModalOpen = false;
            document.getElementById('terminal-status-modal').classList.replace('modal-enter', 'modal-leave');
        }
        function confirmToggleTerminal() {
            const currentlyClosed = <?php echo $terminal_is_closed ? 'true' : 'false'; ?>;
            post('toggle_terminal_status', { is_closed: currentlyClosed ? 0 : 1 });
        }

        function post(action, data) {
            return fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action, ...data })
            }).then(r => r.json()).then(res => {
                if(res.success) { isModalOpen = false; window.location.reload(); } else { pilaAlert(res.message || 'Something went wrong. Please try again.', { icon:'❌', title:'Error' }); }
            });
        }

        function callNext(slot) { pilaConfirm(`Notify the next jeep for Slot ${slot}?`, function(){ post('call_next', { slot }); }, { icon:'📢', title:'Call Next Jeep' }); }
        function assignJeepToSlot(slot) { post('assign_specific', { slot, queue_id: selectedJeepId }); }
        function markArrived(slot) { post('mark_arrived', { slot }); }
        function dispatchOut(slot) { post('dispatch_out', { slot }); }
        function skipCurrentJeep() { pilaConfirm("Move this jeep to the back of the queue?", function(){ post('skip_jeep', { queue_id: selectedJeepId }); }, { icon:'🔄', title:'Skip Jeep' }); }
        function resolveLostItem(id) { pilaConfirm("Mark this lost item as resolved?", function(){ post('resolve_lost_item', { id: id }); }, { icon:'✅', title:'Resolve Item' }); }
    </script>
</body>
</html>