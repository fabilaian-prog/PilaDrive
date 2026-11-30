<?php
// START SESSION to handle one-time alert messages
session_start();

// 1. Connect to DB 
require_once("../Driver_Side/driverdb.php"); // UPDATE THIS PATH IF NEEDED
/** @var mysqli $conn */


// 2. Get the selected route
$raw_route = isset($_GET['route']) ? strtolower(trim($_GET['route'])) : '';

if (empty($raw_route)) {
    die("Error: No route selected. Please go back and select a destination.");
}

// 3. Route Mapping & Estimated Fares (Regular & Discounted)
if (strpos($raw_route, 'guinsang-an') !== false) {
    $db_route_query = 'San Jose to Guinsang-an'; 
    $display_route = 'Guinsang-an';
    $fare_regular = '₱30.00'; 
    $fare_discounted = '₱25.00'; 
} elseif (strpos($raw_route, 'dao') !== false) {
    $db_route_query = 'San Jose to Dao';
    $display_route = 'Dao';
    $fare_regular = '₱60.00';
    $fare_discounted = '₱50.00';
} elseif (strpos($raw_route, 'anini-y') !== false) {
    $db_route_query = 'San Jose to Anini-y';
    $display_route = 'Anini-y';
    $fare_regular = '₱90.00';
    $fare_discounted = '₱75.00';
} elseif (strpos($raw_route, 'lindero') !== false) {
    $db_route_query = 'San Jose to Lindero';
    $display_route = 'Lindero';
    $fare_regular = 'TBA';
    $fare_discounted = 'TBA';
} else {
    $db_route_query = $raw_route;
    $display_route = ucfirst($raw_route);
    $fare_regular = 'TBA';
    $fare_discounted = 'TBA';
}

// Handle Lost & Found Form Submission
$alert_script = "";

// Check if there is a pending flash message in the session to display
if (isset($_SESSION['lf_alert'])) {
    $alert_script = "alert('" . addslashes($_SESSION['lf_alert']) . "');";
    unset($_SESSION['lf_alert']); // Clear it so it only shows exactly once
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_lost_item'])) {
    $passenger_name = trim($_POST['passenger_name']);
    $description = trim($_POST['item_description']);
    $contact = trim($_POST['contact_number']);
    $date_lost = trim($_POST['date_lost']);
    $time_lost = trim($_POST['time_lost']);
    
    if (!empty($passenger_name) && !empty($description) && !empty($contact) && !empty($date_lost) && !empty($time_lost)) {
        // Insert into database with the new fields
        $stmt_lf = $conn->prepare("INSERT INTO lost_and_found (route, passenger_name, description, contact_number, date_lost, time_lost) VALUES (?, ?, ?, ?, ?, ?)");
        if ($stmt_lf) {
            $stmt_lf->bind_param("ssssss", $db_route_query, $passenger_name, $description, $contact, $date_lost, $time_lost);
            if ($stmt_lf->execute()) {
                // Post/Redirect/Get Pattern: Set session message and redirect to clear POST data
                $_SESSION['lf_alert'] = "Left item reported successfully. We will contact you if it is found.";
                header("Location: ?route=" . urlencode($raw_route));
                exit();
            } else {
                $alert_script = "alert('Error submitting report. Please try again.');";
            }
            $stmt_lf->close();
        }
    } else {
        $alert_script = "alert('Please fill in all fields.');";
    }
}

// --- Dynamic Slots based on Route ---
$route_slots_map = [
    'San Jose to Guinsang-an' => 4,
    'San Jose to Dao' => 3,
    'San Jose to Lindero' => 2,
    'San Jose to Anini-y' => 1
];
$total_slots = isset($route_slots_map[$db_route_query]) ? $route_slots_map[$db_route_query] : 2; // Default to 2

// 4. Fetch Active Loading Bays (STRICTLY ROBINSONS ONLY)
$loading_bays = [];
for ($i = 1; $i <= $total_slots; $i++) {
    $loading_bays[$i] = null;
}

// Fetch terminal open/closed status for this route (default OPEN if no row)
$terminal_is_closed = 0;
$terminal_closed_at = null;
$ts_stmt = $conn->prepare("SELECT is_closed, closed_at FROM terminal_status WHERE route = ?");
if ($ts_stmt) {
    $ts_stmt->bind_param("s", $db_route_query);
    $ts_stmt->execute();
    $ts_res = $ts_stmt->get_result()->fetch_assoc();
    if ($ts_res) {
        $terminal_is_closed = intval($ts_res['is_closed']);
        $terminal_closed_at = $ts_res['closed_at'];
    }
}

// The d.route_type = 'Robinsons' ensures Dalipe/Direct jeeps NEVER show on this screen
$stmt = $conn->prepare("
    SELECT q.rob_slot, q.status, d.plateNo, d.driver, d.jeepName, d.description 
    FROM queue q 
    JOIN driver d ON q.jeepId = d.jeepID 
    WHERE q.route = ? 
    AND d.route_type = 'Robinsons' 
    AND q.status IN ('Called', 'In Rob')
");

if ($stmt) {
    $stmt->bind_param("s", $db_route_query);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $slot = (int)$row['rob_slot']; 
        if (array_key_exists($slot, $loading_bays)) {
            $loading_bays[$slot] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
  <title>PilaDrive | Boarding - <?php echo htmlspecialchars($display_route); ?></title>
  
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

  <style>
    :root { --navy: #0F172A; }
    body { 
        background-color: #F8FAFC; 
        font-family: 'Poppins', sans-serif; 
        min-height: 100svh;
        display: flex;
        flex-direction: column;
    }
    .bg-pattern {
        background-color: var(--navy);
        background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%231e293b' fill-opacity='0.4'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
    }
    .safe-bottom { padding-bottom: max(1.5rem, env(safe-area-inset-bottom)); }
    .modal-overlay { transition: opacity 0.2s ease-in-out; }
    .modal-overlay.hidden { opacity: 0; pointer-events: none; display: flex !important; }
  </style>
</head>
<body class="antialiased select-none" onload="startLiveUpdate()">

    <header class="bg-pattern sticky top-0 z-30 w-full px-4 py-4 rounded-b-[2rem] shadow-lg flex items-center justify-between">
        <a href="passenger_queue.php" class="w-10 h-10 bg-white/10 backdrop-blur-md flex items-center justify-center rounded-xl text-white active:scale-90 transition-all border border-white/10">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor" class="w-5 h-5">
              <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
            </svg>
        </a>
        <div class="text-center flex-grow px-2">
            <p class="text-[9px] font-black tracking-[0.2em] text-orange-500 uppercase">Live Queue (Robinsons)</p>
            <h1 class="text-base font-black uppercase text-white truncate leading-none mt-1">
                <?php echo htmlspecialchars($display_route); ?>
            </h1>
            <div class="flex flex-wrap items-center justify-center gap-1.5 mt-2">
                <div class="px-2 py-0.5 bg-white/10 rounded-full border border-white/10">
                    <p class="text-[9px] font-bold text-slate-200 uppercase tracking-widest">Reg: <span class="text-orange-400 font-black"><?php echo $fare_regular; ?></span></p>
                </div>
                <div class="px-2 py-0.5 bg-white/10 rounded-full border border-white/10">
                    <p class="text-[9px] font-bold text-slate-200 uppercase tracking-widest">Student/Senior: <span class="text-orange-400 font-black"><?php echo $fare_discounted; ?></span></p>
                </div>
            </div>
        </div>
        <div class="w-10"></div>
    </header>

    <main class="flex-grow p-4 w-full max-w-md mx-auto space-y-3 mt-2 safe-bottom">
        
        <?php if ($terminal_is_closed): ?>
            <div class="bg-gradient-to-br from-red-500 to-red-600 rounded-2xl p-5 shadow-xl shadow-red-500/20 mb-4 relative overflow-hidden">
                <div class="absolute -top-6 -right-6 w-24 h-24 bg-white/10 rounded-full"></div>
                <div class="absolute -bottom-8 -left-8 w-28 h-28 bg-white/5 rounded-full"></div>
                <div class="relative flex items-start gap-3">
                    <div class="w-12 h-12 bg-white/20 backdrop-blur-md text-white rounded-xl flex items-center justify-center shrink-0 border border-white/20">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-6 h-6">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                        </svg>
                    </div>
                    <div class="flex-1">
                        <p class="text-[9px] font-black tracking-[0.2em] text-white/70 uppercase mb-1">Service Notice</p>
                        <h2 class="text-xl font-black text-white uppercase italic leading-tight">Terminal Closed</h2>
                        <p class="text-[11px] font-medium text-white/90 mt-1.5 leading-snug">
                            No more jeeps will dispatch on the <span class="font-black uppercase"><?php echo htmlspecialchars($display_route); ?></span> route for the rest of the day. Please plan accordingly.
                        </p>
                        <?php if ($terminal_closed_at): ?>
                            <div class="mt-3 inline-flex items-center gap-1.5 bg-white/15 backdrop-blur-md px-2.5 py-1 rounded-full border border-white/10">
                                <span class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                <p class="text-[9px] font-black text-white uppercase tracking-widest">Closed since <?php echo date('g:i A', strtotime($terminal_closed_at)); ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
        <?php 
        // Track whether we've found the first jeep in the bays yet
        $first_jeep_found = false; 
        ?>

        <?php for ($i = 1; $i <= $total_slots; $i++): ?>
            <?php $bay = $loading_bays[$i]; ?>
            <?php if ($bay): ?>
                <?php 
                    // Determine display name (Jeep name, fallback to Driver name)
                    $displayName = !empty($bay['jeepName']) ? $bay['jeepName'] : $bay['driver']; 

                    // Ensure only the FIRST jeep found (lowest bay number) gets "Boarding" (orange)
                    // All jeeps behind it get "Waiting" (blue)
                    if (!$first_jeep_found) {
                        $is_boarding = true;
                        $first_jeep_found = true;
                    } else {
                        $is_boarding = false;
                    }
                ?>
                <div onclick="openJeepModal('<?php echo addslashes($bay['plateNo']); ?>', '<?php echo addslashes($bay['driver']); ?>', '<?php echo addslashes($bay['jeepName']); ?>', '<?php echo addslashes($bay['description'] ?? ''); ?>', <?php echo $i; ?>)" 
                     class="flex items-center p-4 bg-white rounded-2xl border <?php echo $is_boarding ? 'border-orange-300 shadow-orange-500/10' : 'border-blue-200 shadow-blue-500/10'; ?> shadow-lg active:scale-[0.97] transition-all cursor-pointer group">
                    
                    <div class="w-14 h-14 rounded-2xl <?php echo $is_boarding ? 'bg-orange-500' : 'bg-blue-600'; ?> text-white flex flex-col items-center justify-center shadow-inner shrink-0 group-hover:scale-105 transition-transform">
                        <span class="text-[8px] font-black uppercase opacity-70 mb-[-4px]">Bay</span>
                        <span class="text-2xl font-black"><?php echo $i; ?></span>
                    </div>
                    
                    <div class="ml-4 flex-1 min-w-0">
                        <div class="flex items-center gap-2 mb-1">
                            <span class="text-[9px] font-black px-2 py-0.5 rounded border uppercase <?php echo $is_boarding ? 'bg-orange-50 text-orange-600 border-orange-200' : 'bg-blue-50 text-blue-600 border-blue-200'; ?>">
                                <?php echo $is_boarding ? 'Boarding' : 'Waiting'; ?>
                            </span>
                        </div>
                        <h2 class="text-lg font-black text-slate-900 leading-tight uppercase truncate"><?php echo htmlspecialchars($bay['plateNo']); ?></h2>
                        <div class="flex items-center gap-1.5 mt-0.5 text-slate-500">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-3 h-3 shrink-0"><path d="M10 8a3 3 0 100-6 3 3 0 000 6zM3.465 14.493a1.23 1.23 0 00.41 1.412A9.957 9.957 0 0010 18c2.31 0 4.438-.784 6.131-2.1.43-.333.604-.903.408-1.41a7.002 7.002 0 00-13.074.003z" /></svg>
                            <p class="text-[10px] font-bold uppercase tracking-wider truncate"><?php echo htmlspecialchars($displayName); ?></p>
                        </div>
                    </div>

                    <div class="pl-2 text-slate-300 group-hover:text-orange-500 group-hover:translate-x-1 transition-all">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-5 h-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                        </svg>
                    </div>
                </div>
            <?php else: ?>
                <div class="flex items-center p-4 bg-slate-50 rounded-2xl border border-dashed border-slate-300 opacity-70">
                    <div class="w-14 h-14 rounded-2xl bg-slate-200 text-slate-400 flex flex-col items-center justify-center shrink-0">
                        <span class="text-2xl font-black"><?php echo $i; ?></span>
                    </div>
                    <div class="ml-4">
                        <h2 class="text-base font-bold text-slate-400 uppercase">Waiting Area</h2>
                        <p class="text-[10px] font-medium text-slate-400 mt-0.5">No assigned unit yet</p>
                    </div>
                </div>
            <?php endif; ?>
        <?php endfor; ?>

        <div class="mt-8 pt-4">
            <button onclick="openLostFoundModal()" class="w-full bg-slate-800 hover:bg-slate-900 text-white py-4 rounded-2xl text-xs font-black tracking-widest uppercase active:scale-[0.98] transition-all shadow-lg flex items-center justify-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-5 h-5 text-orange-400">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                </svg>
                Left Items Inquiry
            </button>
        </div>

    </main>

    <div id="info-modal" class="modal-overlay fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 opacity-0 pointer-events-none transition-opacity duration-200">
        <div id="info-modal-content" class="bg-white w-full max-w-sm rounded-[1.5rem] shadow-2xl overflow-hidden transform scale-95 transition-transform duration-200 relative">
            <div class="bg-slate-900 p-6 pt-8 text-center relative rounded-t-[1.5rem]">
                <button onclick="closeModal('info-modal')" class="absolute top-4 right-4 text-slate-400 hover:text-white bg-white/10 backdrop-blur-md p-1.5 rounded-full active:scale-95 transition-all">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-5 h-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
                <p class="text-[10px] font-black tracking-widest text-orange-500 uppercase mb-1">Boarding Bay <span id="modal-slot" class="text-white text-xs"></span></p>
                <h2 class="text-4xl font-black text-white tracking-tight uppercase leading-none mt-2" id="modal-plate">---</h2>
                <div class="inline-flex items-center gap-1.5 mt-3 bg-white/10 px-3 py-1 rounded-full border border-white/10">
                    <span class="w-1.5 h-1.5 bg-green-400 rounded-full animate-pulse"></span>
                    <p class="text-slate-300 font-bold text-[9px] uppercase tracking-widest" id="modal-jeep-name">Jeep Profile</p>
                </div>
            </div>

            <div class="p-6 bg-white relative">
                <div class="absolute top-0 left-0 w-full flex justify-between transform -translate-y-1/2 px-[-10px] z-10 pointer-events-none">
                    <div class="w-6 h-6 bg-slate-900/60 backdrop-blur-sm rounded-full -ml-3"></div>
                    <div class="w-6 h-6 bg-slate-900/60 backdrop-blur-sm rounded-full -mr-3"></div>
                </div>
                <div class="absolute top-0 left-6 right-6 border-t-2 border-dashed border-slate-200"></div>

                <div class="grid grid-cols-2 gap-4 mt-2 mb-5">
                    <div>
                        <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1">Driver</p>
                        <p class="text-sm font-bold text-slate-800 truncate" id="modal-driver">---</p>
                    </div>
                    <div class="text-right">
                        <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1">Fare (Reg/Disc)</p>
                        <p class="text-xs font-black text-orange-600 truncate"><?php echo $fare_regular; ?> / <?php echo $fare_discounted; ?></p>
                    </div>
                </div>
                
                <div class="mb-6">
                    <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1">Unit Description</p>
                    <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-100 shadow-inner">
                        <p class="text-xs font-semibold text-slate-600 italic leading-snug" id="modal-description">---</p>
                    </div>
                </div>

                <button onclick="closeModal('info-modal')" class="w-full bg-orange-500 hover:bg-orange-600 text-white py-4 rounded-xl text-xs font-black tracking-widest uppercase active:scale-[0.98] transition-all shadow-lg shadow-orange-500/25">
                    Got it, Thanks!
                </button>
            </div>
        </div>
    </div>

    <div id="lost-found-modal" class="modal-overlay fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 opacity-0 pointer-events-none transition-opacity duration-200">
        <div id="lost-found-modal-content" class="bg-white w-full max-w-sm rounded-[1.5rem] shadow-2xl overflow-hidden transform scale-95 transition-transform duration-200 relative">
            <div class="bg-slate-900 p-6 pt-8 text-center relative rounded-t-[1.5rem]">
                <button onclick="closeModal('lost-found-modal')" class="absolute top-4 right-4 text-slate-400 hover:text-white bg-white/10 backdrop-blur-md p-1.5 rounded-full active:scale-95 transition-all">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-5 h-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
                <div class="mx-auto w-12 h-12 bg-orange-500/20 text-orange-400 rounded-full flex items-center justify-center mb-3 border border-orange-500/30">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-6 h-6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                </div>
                <h2 class="text-xl font-black text-white tracking-tight uppercase leading-none">Inquiry Form for Left Items</h2>
                <p class="text-slate-400 text-xs mt-2 font-medium">Leave your info to report a missing item.</p>
            </div>

            <div class="p-6 bg-white relative max-h-[60vh] overflow-y-auto">
                <form method="POST" action="?route=<?php echo urlencode($raw_route); ?>">
                    
                    <div class="mb-4">
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Your Name</label>
                        <input type="text" name="passenger_name" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-sm outline-none focus:border-slate-400 focus:ring-1 focus:ring-slate-400 transition-all placeholder:text-slate-300" placeholder="e.g. Juan Dela Cruz">
                    </div>

                    <div class="grid grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Date Lost</label>
                            <input type="date" name="date_lost" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-sm outline-none focus:border-slate-400 focus:ring-1 focus:ring-slate-400 transition-all text-slate-700">
                        </div>
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Time Lost</label>
                            <input type="time" name="time_lost" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-sm outline-none focus:border-slate-400 focus:ring-1 focus:ring-slate-400 transition-all text-slate-700">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Item Description</label>
                        <textarea name="item_description" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-sm outline-none focus:border-slate-400 focus:ring-1 focus:ring-slate-400 transition-all placeholder:text-slate-300" placeholder="e.g., Black leather wallet, clear umbrella..." rows="3"></textarea>
                    </div>

                    <div class="mb-6">
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Contact Number</label>
                        <input type="text" name="contact_number" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-sm outline-none focus:border-slate-400 focus:ring-1 focus:ring-slate-400 transition-all placeholder:text-slate-300" placeholder="09xxxxxxxxx">
                    </div>

                    <button type="submit" name="submit_lost_item" class="w-full bg-slate-900 hover:bg-black text-white py-4 rounded-xl text-xs font-black tracking-widest uppercase active:scale-[0.98] transition-all shadow-lg">
                        Submit Report
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        <?php if (!empty($alert_script)): ?>
            // Run PHP success/error alerts
            <?php echo $alert_script; ?>
        <?php endif; ?>

        let isModalOpen = false;

        function startLiveUpdate() {
            setInterval(() => {
                if (!isModalOpen) {
                    window.location.reload();
                }
            }, 5000); 
        }

        function triggerHaptic() { if (navigator.vibrate) navigator.vibrate(50); }

        function openJeepModal(plate, driver, jeepName, description, slot) {
            triggerHaptic();
            isModalOpen = true; 

            document.getElementById('modal-plate').innerText = plate;
            document.getElementById('modal-driver').innerText = driver;
            document.getElementById('modal-slot').innerText = slot;
            
            const nameElement = document.getElementById('modal-jeep-name');
            nameElement.innerText = (jeepName && jeepName.trim() !== '') ? jeepName : "Standard Unit";

            const descElement = document.getElementById('modal-description');
            descElement.innerText = (description && description.trim() !== '') ? `"${description}"` : '"Standard Traditional Unit"';

            const modal = document.getElementById('info-modal');
            const content = document.getElementById('info-modal-content');
            modal.classList.remove('opacity-0', 'pointer-events-none');
            content.classList.remove('scale-95');
        }

        function openLostFoundModal() {
            triggerHaptic();
            isModalOpen = true; // Pause auto-refresh while filling the form

            const modal = document.getElementById('lost-found-modal');
            const content = document.getElementById('lost-found-modal-content');
            modal.classList.remove('opacity-0', 'pointer-events-none');
            content.classList.remove('scale-95');
        }

        // Reusable close function for both modals
        function closeModal(modalId) {
            triggerHaptic();
            isModalOpen = false; 

            const modal = document.getElementById(modalId);
            const content = document.getElementById(modalId + '-content');
            modal.classList.add('opacity-0', 'pointer-events-none');
            content.classList.add('scale-95');
        }
    </script>
</body>
</html>