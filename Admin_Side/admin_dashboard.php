<?php
session_start();
/** @var mysqli $conn */

// 1. Connect to DB
require_once("../Driver_Side/driverdb.php");

// --- DEFINE YOUR ROUTES HERE ---
$route_options = [
    "San Jose to Guinsang-an",
    "San Jose to Dao",
    "San Jose to Anini-y",
    "San Jose to Lindero"
];

// --- HANDLE POST ACTIONS (Deletions, Edits, & AJAX Saving) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // --- AJAX: HANDLE QR SAVING ---
    if (isset($_POST['action']) && $_POST['action'] === 'save_qr') {
        $qr_content = $conn->real_escape_string($_POST['qr_content']);
        $qr_type = isset($_POST['qr_type']) ? intval($_POST['qr_type']) : 0;

        $stmt = $conn->prepare("INSERT INTO current_qr (id, qr_content, updated_at) VALUES (?, ?, NOW()) ON DUPLICATE KEY UPDATE qr_content = ?, updated_at = NOW()");
        $stmt->bind_param("iss", $qr_type, $qr_content, $qr_content);
        if ($stmt->execute()) {
            echo "Success";
        } else {
            echo "Error";
        }
        exit();
    }

    // --- AJAX: HANDLE COOLDOWN SETTINGS SAVING ---
    if (isset($_POST['action']) && $_POST['action'] === 'update_cooldown') {
        $route = $conn->real_escape_string($_POST['route']);
        $minutes = intval($_POST['minutes']);

        $stmt = $conn->prepare("UPDATE route_settings SET cooldown_minutes = ? WHERE route = ?");
        $stmt->bind_param("is", $minutes, $route);
        if ($stmt->execute()) {
            echo "Success";
        } else {
            echo "Error";
        }
        exit();
    }

    // --- DRIVER ACTIONS ---
    if (isset($_POST['delete_driver'])) {
        $driver_id = intval($_POST['driver_id']);
        $stmt = $conn->prepare("DELETE FROM driver WHERE jeepID = ?");
        $stmt->bind_param("i", $driver_id);
        $stmt->execute();
        $_SESSION['admin_alert'] = "Driver account deleted.";
        header("Location: admin_dashboard.php?tab=drivers");
        exit();
    }

    // BULK UPDATE DRIVER ROUTE TYPE
    if (isset($_POST['bulk_update_route_type'])) {
        if (!empty($_POST['selected_drivers']) && !empty($_POST['bulk_type'])) {
            $type = $_POST['bulk_type'];
            $ids = array_map('intval', $_POST['selected_drivers']);
            $idList = implode(',', $ids);

            $stmt = $conn->prepare("UPDATE driver SET route_type = ? WHERE jeepID IN ($idList)");
            $stmt->bind_param("s", $type);
            $stmt->execute();

            $_SESSION['admin_alert'] = count($ids) . " driver(s) successfully updated to $type.";
        } else {
            $_SESSION['admin_alert'] = "No drivers selected.";
        }
        header("Location: admin_dashboard.php?tab=drivers");
        exit();
    }

    if (isset($_POST['edit_driver'])) {
        $jeepID = intval($_POST['jeepID']);
        $plateNo = $_POST['plateNo'];
        $driverName = $_POST['driver'];
        $jeepName = $_POST['jeepName'];
        // Removed description line to prevent overwriting with a blank value
        
        $contactNo = trim($_POST['contactNo']);
        // Normalize: strip +63 prefix → store as 09xxxxxxxxx
        if (substr($contactNo, 0, 3) === '+63') { $contactNo = '0' . substr($contactNo, 3); }
        elseif (substr($contactNo, 0, 2) === '63' && strlen($contactNo) === 12) { $contactNo = '0' . substr($contactNo, 2); }
        
        $route = $_POST['route'];
        $route_type = $_POST['route_type'];
        $newPassword = $_POST['new_password'];

        if (!empty($newPassword)) {
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            // Removed 'description = ?' from query
            $stmt = $conn->prepare("UPDATE driver SET plateNo = ?, driver = ?, jeepName = ?, contactNo = ?, route = ?, route_type = ?, password = ? WHERE jeepID = ?");
            // Adjusted bind_param types (removed one 's')
            $stmt->bind_param("sssssssi", $plateNo, $driverName, $jeepName, $contactNo, $route, $route_type, $hashedPassword, $jeepID);
        } else {
            // Removed 'description = ?' from query
            $stmt = $conn->prepare("UPDATE driver SET plateNo = ?, driver = ?, jeepName = ?, contactNo = ?, route = ?, route_type = ? WHERE jeepID = ?");
            // Adjusted bind_param types (removed one 's')
            $stmt->bind_param("ssssssi", $plateNo, $driverName, $jeepName, $contactNo, $route, $route_type, $jeepID);
        }
        $stmt->execute();
        $_SESSION['admin_alert'] = "Driver profile updated successfully.";
        header("Location: admin_dashboard.php?tab=drivers");
        exit();
    }

    // --- DISPATCHER ACTIONS ---
    if (isset($_POST['delete_dispatcher'])) {
        $dispatch_id = intval($_POST['dispatch_id']);
        $stmt = $conn->prepare("DELETE FROM dispatcher WHERE dispatcherID = ?");
        $stmt->bind_param("i", $dispatch_id);
        $stmt->execute();
        $_SESSION['admin_alert'] = "Dispatcher account deleted.";
        header("Location: admin_dashboard.php?tab=dispatchers");
        exit();
    }
    if (isset($_POST['edit_dispatcher'])) {
        $dispatcherID = intval($_POST['dispatcherID']);
        $fullName = $_POST['full_name'];
        $username = $_POST['username'];
        $contact_no = trim($_POST['contact_no']);
        // Normalize: strip +63 prefix → store as 09xxxxxxxxx
        if (substr($contact_no, 0, 3) === '+63') { $contact_no = '0' . substr($contact_no, 3); }
        elseif (substr($contact_no, 0, 2) === '63' && strlen($contact_no) === 12) { $contact_no = '0' . substr($contact_no, 2); }
        $route = $_POST['assigned_route'];
        $type = $_POST['type'];
        $newPassword = $_POST['new_password'];

        if (!empty($newPassword)) {
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE dispatcher SET full_name = ?, username = ?, contact_no = ?, assigned_route = ?, type = ?, password = ? WHERE dispatcherID = ?");
            $stmt->bind_param("ssssssi", $fullName, $username, $contact_no, $route, $type, $hashedPassword, $dispatcherID);
        } else {
            $stmt = $conn->prepare("UPDATE dispatcher SET full_name = ?, username = ?, contact_no = ?, assigned_route = ?, type = ? WHERE dispatcherID = ?");
            $stmt->bind_param("sssssi", $fullName, $username, $contact_no, $route, $type, $dispatcherID);
        }
        $stmt->execute();
        $_SESSION['admin_alert'] = "Dispatcher profile updated successfully.";
        header("Location: admin_dashboard.php?tab=dispatchers");
        exit();
    }

    // --- LOST & FOUND ACTIONS ---
    if (isset($_POST['resolve_item'])) {
        $item_id = intval($_POST['item_id']);
        $stmt = $conn->prepare("UPDATE lost_and_found SET status = 'Resolved' WHERE id = ?");
        $stmt->bind_param("i", $item_id);
        $stmt->execute();
        $_SESSION['admin_alert'] = "Left item marked as resolved.";
        header("Location: admin_dashboard.php?tab=lostfound");
        exit();
    }
    if (isset($_POST['delete_item'])) {
        $item_id = intval($_POST['item_id']);
        $stmt = $conn->prepare("DELETE FROM lost_and_found WHERE id = ?");
        $stmt->bind_param("i", $item_id);
        $stmt->execute();
        $_SESSION['admin_alert'] = "Left item record removed.";
        header("Location: admin_dashboard.php?tab=lostfound");
        exit();
    }
}

// --- FETCH DATA WITH FILTERS ---

$queue_route  = isset($_GET['queue_route']) ? $_GET['queue_route'] : 'all';
$driver_route = isset($_GET['driver_route']) ? $_GET['driver_route'] : 'all';
$driver_search = isset($_GET['driver_search']) ? trim($_GET['driver_search']) : '';
$disp_route   = isset($_GET['disp_route']) ? $_GET['disp_route'] : 'all';
$disp_search  = isset($_GET['disp_search']) ? trim($_GET['disp_search']) : '';
$lf_status    = isset($_GET['lf_status']) ? $_GET['lf_status'] : 'all';

// 1. Live Queues
$queues = [];
$q_query = "SELECT q.*, d.plateNo, d.driver 
            FROM queue q 
            LEFT JOIN driver d ON q.jeepId = d.jeepID 
            WHERE q.status IN ('Waiting', 'Queued', 'Called', 'In Rob', 'Dispatched')";
if ($queue_route !== 'all') {
    $q_query .= " AND q.route = '" . $conn->real_escape_string($queue_route) . "'";
}
$q_query .= " ORDER BY q.route, q.rob_slot";
$q_result = $conn->query($q_query);
if ($q_result) while ($row = $q_result->fetch_assoc()) $queues[] = $row;

// 2. Drivers
$drivers = [];
$d_query = "SELECT * FROM driver WHERE 1=1";
if ($driver_route !== 'all') {
    $d_query .= " AND route = '" . $conn->real_escape_string($driver_route) . "'";
}
if (!empty($driver_search)) {
    $safe_search = $conn->real_escape_string($driver_search);
    $d_query .= " AND (driver LIKE '%$safe_search%' OR plateNo LIKE '%$safe_search%')";
}
$d_query .= " ORDER BY driver ASC";
$d_result = $conn->query($d_query);
if ($d_result) while ($row = $d_result->fetch_assoc()) $drivers[] = $row;

// 3. Dispatchers
$dispatchers = [];
$disp_query = "SELECT * FROM dispatcher WHERE 1=1";
if ($disp_route !== 'all') {
    $disp_query .= " AND assigned_route = '" . $conn->real_escape_string($disp_route) . "'";
}
if (!empty($disp_search)) {
    $safe_search = $conn->real_escape_string($disp_search);
    $disp_query .= " AND (full_name LIKE '%$safe_search%' OR username LIKE '%$safe_search%')";
}
$disp_query .= " ORDER BY full_name ASC";
$disp_result = $conn->query($disp_query);
if ($disp_result) while ($row = $disp_result->fetch_assoc()) $dispatchers[] = $row;

// 4. Lost & Found
$lost_items = [];
$lf_query = "SELECT * FROM lost_and_found WHERE 1=1";
if ($lf_status !== 'all') {
    $lf_query .= " AND status = '" . $conn->real_escape_string($lf_status) . "'";
}
$lf_query .= " ORDER BY reported_at DESC";
$lf_result = $conn->query($lf_query);
if ($lf_result) while ($row = $lf_result->fetch_assoc()) $lost_items[] = $row;

// 5. Daily Trip Reports
$report_date = isset($_GET['report_date']) ? $_GET['report_date'] : date('Y-m-d');
$log_query = "SELECT q.queue_Id, q.time, q.dispatched_at, q.finished_at, q.status, q.route, d.plateNo, d.driver 
              FROM queue q LEFT JOIN driver d ON q.jeepId = d.jeepID 
              WHERE DATE(q.time) = '" . $conn->real_escape_string($report_date) . "' ORDER BY q.time DESC";
$log_result = $conn->query($log_query);
$logs = [];
if ($log_result) while ($row = $log_result->fetch_assoc()) $logs[] = $row;

$agg_query = "SELECT d.driver, d.plateNo, COUNT(q.queue_Id) as completed_trips FROM queue q JOIN driver d ON q.jeepId = d.jeepID 
              WHERE DATE(q.time) = '" . $conn->real_escape_string($report_date) . "' AND q.status = 'Finished' GROUP BY d.jeepID ORDER BY completed_trips DESC";
$agg_result = $conn->query($agg_query);
$driver_summaries = [];
if ($agg_result) while ($row = $agg_result->fetch_assoc()) $driver_summaries[] = $row;

// 6. Fetch Existing Settings & QRs
$qr_terminal = "";
$qr_hub = "";
$res_qr = $conn->query("SELECT id, qr_content FROM current_qr");
if ($res_qr) {
    while ($r = $res_qr->fetch_assoc()) {
        if ($r['id'] == 0) $qr_terminal = $r['qr_content'];
        if ($r['id'] == 1) $qr_hub = $r['qr_content'];
    }
}

$route_settings_data = [];
$res_rs = $conn->query("SELECT * FROM route_settings ORDER BY route ASC");
if ($res_rs) {
    while ($r = $res_rs->fetch_assoc()) {
        $route_settings_data[] = $r;
    }
}

$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'queues';
$alert_script = "";
if (isset($_SESSION['admin_alert'])) {
    $alert_script = "window.addEventListener('DOMContentLoaded',function(){ pilaAlert(" . json_encode($_SESSION['admin_alert']) . "); });";
    unset($_SESSION['admin_alert']);
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PilaDrive | Admin Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;800;900&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #F8FAFC;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        @media print {
            /* Hide everything unnecessary for print */
            aside, nav, .nav-btn, button, form, .no-print, input, .mobile-nav { display: none !important; }

            /* Ensure ONLY the active tab prints, preventing all tabs from printing at once */
            .tab-content { display: none !important; }
            .tab-content.active { display: block !important; }

            /* Format for paper */
            body { background: white; margin: 0; color: #000; padding: 0 !important; }
            main { padding: 0 !important; margin: 0 !important; }
            .shadow-sm { box-shadow: none !important; }
            .border-slate-200 { border-color: #000 !important; border-width: 1px !important; }
            .bg-white { background-color: transparent !important; }

            /* Prevent table columns from breaking or hiding on print */
            table { width: 100% !important; border-collapse: collapse; }
            th, td { padding: 8px !important; border-bottom: 1px solid #ccc; font-size: 12px !important; }
            th { background-color: #f1f5f9 !important; -webkit-print-color-adjust: exact; color: #000 !important; }
            
            /* Print full width */
            .lg\:col-span-3 { width: 100% !important; display: block !important; margin-top: 20px; }
            
            /* Remove background colors and rounded corners to save ink and structure properly */
            span.rounded-md, span.rounded-full { background: none !important; border: 1px solid #000; color: #000 !important; }
        }
    </style>
</head>

<body class="antialiased text-slate-800">

    <!-- ===== CUSTOM MODAL SYSTEM ===== -->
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
    <!-- ============================= -->

    <div class="flex h-screen overflow-hidden relative">
        <aside class="w-64 bg-slate-900 text-white flex flex-col hidden md:flex no-print">
            <div class="p-6 text-center border-b border-slate-800">
                <h1 class="text-2xl font-black uppercase tracking-tight text-orange-500">PilaDrive</h1>
                <p class="text-[10px] font-bold tracking-widest text-slate-400 uppercase">Super Admin</p>
            </div>
            <nav class="flex-1 p-4 space-y-2">
                <button onclick="switchTab('queues')" id="btn-queues" class="nav-btn w-full text-left px-4 py-3 rounded-xl font-semibold transition-all">Live Queues</button>
                <button onclick="switchTab('drivers')" id="btn-drivers" class="nav-btn w-full text-left px-4 py-3 rounded-xl font-semibold transition-all">Manage Drivers</button>
                <button onclick="switchTab('dispatchers')" id="btn-dispatchers" class="nav-btn w-full text-left px-4 py-3 rounded-xl font-semibold transition-all">Manage Dispatchers</button>
                <button onclick="switchTab('lostfound')" id="btn-lostfound" class="nav-btn w-full text-left px-4 py-3 rounded-xl font-semibold transition-all">Left Items and Inquiry</button>
                <button onclick="switchTab('logs')" id="btn-logs" class="nav-btn w-full text-left px-4 py-3 rounded-xl font-semibold transition-all">Daily Reports</button>
                <button onclick="switchTab('qrgen')" id="btn-qrgen" class="nav-btn w-full text-left px-4 py-3 rounded-xl font-semibold transition-all flex items-center gap-2">
                    Settings & QR
                </button>
            </nav>
        </aside>

        <main class="flex-1 overflow-y-auto p-4 md:p-8 print:p-0">

            <div id="tab-queues" class="tab-content <?php echo $active_tab === 'queues' ? 'active' : ''; ?>">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-2xl font-black uppercase">Live Queues</h2>
                    <form method="GET" class="flex items-center gap-3 bg-white px-3 py-2 rounded-xl border border-slate-200 shadow-sm">
                        <input type="hidden" name="tab" value="queues">
                        <label class="text-xs font-bold text-slate-400 uppercase tracking-wide">Route:</label>
                        <div class="relative">
                            <select name="queue_route" onchange="this.form.submit();" class="appearance-none text-sm font-semibold bg-transparent border-none outline-none cursor-pointer pr-5">
                                <option value="all" <?php echo $queue_route == 'all' ? 'selected' : ''; ?>>All Routes</option>
                                <?php foreach ($route_options as $opt): ?>
                                    <option value="<?php echo htmlspecialchars($opt); ?>" <?php echo $queue_route == $opt ? 'selected' : ''; ?>><?php echo htmlspecialchars($opt); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center text-slate-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-black tracking-wider">
                            <tr>
                                <th class="p-4">Route</th>
                                <th class="p-4">Slot</th>
                                <th class="p-4">Plate No</th>
                                <th class="p-4">Driver</th>
                                <th class="p-4">Status</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-queues" class="divide-y divide-slate-100">
                            <?php if (empty($queues)): ?>
                                <tr>
                                    <td colspan="5" class="p-8 text-center text-slate-400 font-semibold">No active queues right now.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($queues as $q): ?>
                                    <tr class="hover:bg-slate-50 transition-colors">
                                        <td class="p-4 font-bold"><?php echo htmlspecialchars($q['route']); ?></td>
                                        <td class="p-4"><?php echo htmlspecialchars($q['rob_slot'] ?? 'Wait'); ?></td>
                                        <td class="p-4 font-semibold text-blue-600"><?php echo htmlspecialchars($q['plateNo'] ?? 'None'); ?></td>
                                        <td class="p-4"><?php echo htmlspecialchars($q['driver'] ?? 'None'); ?></td>
                                        <td class="p-4">
                                            <?php
                                            // Color coded status tags
                                            $s_color = 'bg-slate-100 text-slate-600';
                                            if ($q['status'] === 'Waiting' || $q['status'] === 'Queued') {
                                                $s_color = 'bg-blue-100 text-blue-700';
                                            } elseif ($q['status'] === 'Called') {
                                                $s_color = 'bg-yellow-100 text-yellow-700';
                                            } elseif ($q['status'] === 'In Rob') {
                                                $s_color = 'bg-orange-100 text-orange-700';
                                            } elseif ($q['status'] === 'Dispatched') {
                                                $s_color = 'bg-green-100 text-green-700';
                                            }
                                            ?>
                                            <span class="px-2 py-1 text-[10px] font-bold uppercase rounded-full <?php echo $s_color; ?>">
                                                <?php echo htmlspecialchars($q['status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div id="tab-drivers" class="tab-content <?php echo $active_tab === 'drivers' ? 'active' : ''; ?>">
                <div class="flex flex-col lg:flex-row lg:justify-between lg:items-center gap-4 mb-6">
                    <h2 class="text-2xl font-black uppercase shrink-0">Drivers</h2>

                    <div class="flex flex-col sm:flex-row items-center gap-3 w-full lg:w-auto">
                        <form method="GET" class="flex flex-col sm:flex-row items-center gap-2 w-full sm:w-auto">
                            <input type="hidden" name="tab" value="drivers">

                            <div class="relative w-full sm:w-48 shrink-0">
                                <select name="driver_route" onchange="this.form.submit();" class="appearance-none w-full bg-white border border-slate-200 text-slate-700 text-sm font-semibold py-2.5 pl-4 pr-8 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 cursor-pointer transition-all">
                                    <option value="all" <?php echo $driver_route == 'all' ? 'selected' : ''; ?>>All Routes</option>
                                    <?php foreach ($route_options as $opt): ?>
                                        <option value="<?php echo htmlspecialchars($opt); ?>" <?php echo $driver_route == $opt ? 'selected' : ''; ?>><?php echo htmlspecialchars($opt); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-slate-400">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                    </svg>
                                </div>
                            </div>

                            <div class="relative w-full sm:w-64 shrink-0">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                    </svg>
                                </div>
                                <input type="text" name="driver_search" value="<?php echo htmlspecialchars($driver_search); ?>" placeholder="Search driver or plate..." class="w-full bg-white border border-slate-200 text-slate-700 text-sm py-2.5 pl-9 pr-16 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all placeholder:text-slate-400">
                                <button type="submit" class="absolute inset-y-0 right-1 my-1 px-3 bg-slate-100 hover:bg-slate-200 text-slate-600 text-[10px] font-black uppercase tracking-wider rounded-lg transition-colors border border-slate-200">Go</button>
                            </div>
                        </form>

                        <a href="../Driver_Side/sign_up.php" class="bg-blue-600 text-white px-5 py-2.5 rounded-xl text-sm font-bold shadow-sm hover:bg-blue-700 transition-colors w-full sm:w-auto text-center shrink-0">+ Add</a>
                    </div>
                </div>

                <form method="POST" id="bulk-driver-form">
                    <div id="bulk-actions" class="hidden mb-4 p-3 bg-blue-50 border border-blue-200 rounded-xl flex items-center justify-between shadow-sm">
                        <span class="text-xs font-black text-blue-800 uppercase tracking-widest"><span id="selected-count">0</span> Selected</span>
                        <div class="flex gap-2">
                            <input type="hidden" name="bulk_type" id="bulk_type" value="">
                            <button type="submit" name="bulk_update_route_type" value="1" onclick="document.getElementById('bulk_type').value='Robinsons'" class="text-[10px] font-black uppercase bg-orange-500 hover:bg-orange-600 text-white px-4 py-2 rounded-lg transition active:scale-95 shadow-sm">Set to Robinsons</button>
                            <button type="submit" name="bulk_update_route_type" value="1" onclick="document.getElementById('bulk_type').value='Direct'" class="text-[10px] font-black uppercase bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-lg transition active:scale-95 shadow-sm">Set to Direct</button>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-black tracking-wider">
                                <tr>
                                    <th class="p-4 w-10 text-center border-r border-slate-100">
                                        <input type="checkbox" id="selectAllDrivers" class="w-4 h-4 text-blue-600 bg-slate-100 border-slate-300 rounded cursor-pointer">
                                    </th>
                                    <th class="p-4">Plate No</th>
                                    <th class="p-4">Driver</th>
                                    <th class="p-4">Route Info</th>
                                </tr>
                            </thead>
                            <tbody id="tbody-drivers" class="divide-y divide-slate-100">
                                <?php if (empty($drivers)): ?>
                                    <tr>
                                        <td colspan="4" class="p-8 text-center text-slate-400 font-semibold">No drivers found for this filter.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($drivers as $d): ?>
                                        <tr class="hover:bg-orange-50 transition-colors cursor-pointer" onclick="if(event.target.tagName.toLowerCase() !== 'input') { openDriverModal(<?php echo $d['jeepID']; ?>, '<?php echo addslashes($d['plateNo'] ?? ''); ?>', '<?php echo addslashes($d['driver'] ?? ''); ?>', '<?php echo addslashes($d['jeepName'] ?? ''); ?>', '<?php echo addslashes($d['description'] ?? ''); ?>', '<?php echo addslashes($d['contactNo'] ?? ''); ?>', '<?php echo addslashes($d['route'] ?? ''); ?>', '<?php echo addslashes($d['route_type'] ?? 'Robinsons'); ?>'); }">

                                            <td class="p-4 text-center border-r border-slate-50">
                                                <input type="checkbox" name="selected_drivers[]" value="<?php echo $d['jeepID']; ?>" class="driver-checkbox w-4 h-4 text-blue-600 bg-slate-100 border-slate-300 rounded cursor-pointer">
                                            </td>
                                            <td class="p-4">
                                                <p class="font-bold text-slate-800"><?php echo htmlspecialchars($d['plateNo']); ?></p>
                                                <p class="text-[9px] font-bold text-slate-400 uppercase mt-0.5"><?php echo htmlspecialchars($d['jeepName'] ?? 'No Jeep Name'); ?></p>
                                            </td>
                                            <td class="p-4">
                                                <p class="font-medium text-slate-900"><?php echo htmlspecialchars($d['driver']); ?></p>
                                                <p class="text-[9px] font-bold text-slate-500 tracking-wider mt-0.5"><?php echo htmlspecialchars($d['contactNo'] ?? 'No Contact'); ?></p>
                                            </td>
                                            <td class="p-4">
                                                <p class="text-slate-700 font-semibold text-xs"><?php echo htmlspecialchars($d['route'] ?? 'Unassigned'); ?></p>
                                                <span class="px-2 py-0.5 mt-1 inline-block text-[9px] font-black uppercase rounded-md <?php echo ($d['route_type'] == 'Direct') ? 'bg-purple-100 text-purple-600' : 'bg-orange-100 text-orange-600'; ?>">
                                                    <?php echo htmlspecialchars($d['route_type'] ?? 'Robinsons'); ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </form>
            </div>

            <div id="tab-dispatchers" class="tab-content <?php echo $active_tab === 'dispatchers' ? 'active' : ''; ?>">
                <div class="flex flex-col lg:flex-row lg:justify-between lg:items-center gap-4 mb-6">
                    <h2 class="text-2xl font-black uppercase shrink-0">Dispatchers</h2>

                    <div class="flex flex-col sm:flex-row items-center gap-3 w-full lg:w-auto">
                        <form method="GET" class="flex flex-col sm:flex-row items-center gap-2 w-full sm:w-auto">
                            <input type="hidden" name="tab" value="dispatchers">

                            <div class="relative w-full sm:w-48 shrink-0">
                                <select name="disp_route" onchange="this.form.submit();" class="appearance-none w-full bg-white border border-slate-200 text-slate-700 text-sm font-semibold py-2.5 pl-4 pr-8 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 cursor-pointer transition-all">
                                    <option value="all" <?php echo $disp_route == 'all' ? 'selected' : ''; ?>>All Routes</option>
                                    <?php foreach ($route_options as $opt): ?>
                                        <option value="<?php echo htmlspecialchars($opt); ?>" <?php echo $disp_route == $opt ? 'selected' : ''; ?>><?php echo htmlspecialchars($opt); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-slate-400">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                    </svg>
                                </div>
                            </div>

                            <div class="relative w-full sm:w-64 shrink-0">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                    </svg>
                                </div>
                                <input type="text" name="disp_search" value="<?php echo htmlspecialchars($disp_search); ?>" placeholder="Search name or username..." class="w-full bg-white border border-slate-200 text-slate-700 text-sm py-2.5 pl-9 pr-16 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all placeholder:text-slate-400">
                                <button type="submit" class="absolute inset-y-0 right-1 my-1 px-3 bg-slate-100 hover:bg-slate-200 text-slate-600 text-[10px] font-black uppercase tracking-wider rounded-lg transition-colors border border-slate-200">Go</button>
                            </div>
                        </form>

                        <a href="../Dispatch_Side/dispatch_signUp.php" class="bg-blue-600 text-white px-5 py-2.5 rounded-xl text-sm font-bold shadow-sm hover:bg-blue-700 transition-colors w-full sm:w-auto text-center shrink-0">+ Add</a>
                    </div>
                </div>
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-black tracking-wider">
                            <tr>
                                <th class="p-4">Full Name</th>
                                <th class="p-4">Username</th>
                                <th class="p-4">Contact</th>
                                <th class="p-4">Assigned Info</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-dispatchers" class="divide-y divide-slate-100">
                            <?php if (empty($dispatchers)): ?>
                                <tr>
                                    <td colspan="4" class="p-8 text-center text-slate-400 font-semibold">No dispatchers found for this filter.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($dispatchers as $disp): ?>
                                    <tr class="hover:bg-orange-50 transition-colors cursor-pointer" onclick="openDispatcherModal(
                                    <?php echo $disp['dispatcherID']; ?>, 
                                    '<?php echo addslashes($disp['full_name'] ?? ''); ?>', 
                                    '<?php echo addslashes($disp['username'] ?? ''); ?>', 
                                    '<?php echo addslashes($disp['contact_no'] ?? ''); ?>', 
                                    '<?php echo addslashes($disp['assigned_route'] ?? ''); ?>',
                                    '<?php echo addslashes($disp['type'] ?? 'Rob'); ?>'
                                )">
                                        <td class="p-4 font-bold text-slate-900"><?php echo htmlspecialchars($disp['full_name']); ?></td>
                                        <td class="p-4"><?php echo htmlspecialchars($disp['username']); ?></td>
                                        <td class="p-4"><?php echo htmlspecialchars($disp['contact_no']); ?></td>
                                        <td class="p-4">
                                            <p class="text-slate-700 font-semibold text-xs"><?php echo htmlspecialchars($disp['assigned_route'] ?? 'Unassigned'); ?></p>
                                            <span class="px-2 py-0.5 mt-1 inline-block text-[9px] font-black uppercase rounded-md <?php echo (($disp['type'] ?? 'Rob') == 'Direct') ? 'bg-purple-100 text-purple-600' : 'bg-orange-100 text-orange-600'; ?>">
                                                <?php echo htmlspecialchars($disp['type'] ?? 'Rob'); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div id="tab-lostfound" class="tab-content <?php echo $active_tab === 'lostfound' ? 'active' : ''; ?>">
                <div class="flex flex-col lg:flex-row lg:justify-between lg:items-center gap-4 mb-6">
                    <h2 class="text-2xl font-black uppercase shrink-0">Inquiry for Left Items</h2>

                    <div class="w-full lg:w-auto">
                        <form method="GET" class="flex items-center gap-2">
                            <input type="hidden" name="tab" value="lostfound">
                            <div class="relative w-full sm:w-48">
                                <select name="lf_status" onchange="this.form.submit();" class="appearance-none w-full bg-white border border-slate-200 text-slate-700 text-sm font-semibold py-2.5 pl-4 pr-8 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 cursor-pointer">
                                    <option value="all" <?php echo $lf_status == 'all' ? 'selected' : ''; ?>>All Statuses</option>
                                    <option value="Pending" <?php echo $lf_status == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="Resolved" <?php echo $lf_status == 'Resolved' ? 'selected' : ''; ?>>Resolved</option>
                                </select>
                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-slate-400">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                    </svg>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-black tracking-wider">
                            <tr>
                                <th class="p-4">Report Details</th>
                                <th class="p-4">Item Description</th>
                                <th class="p-4">Status</th>
                                <th class="p-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-lostfound" class="divide-y divide-slate-100">
                            <?php if (empty($lost_items)): ?>
                                <tr>
                                    <td colspan="4" class="p-8 text-center text-slate-400 font-semibold">No items found for this filter.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($lost_items as $item): ?>
                                    <tr class="hover:bg-slate-50 transition-colors">
                                        <td class="p-4">
                                            <p class="font-bold text-slate-800"><?php echo htmlspecialchars($item['passenger_name'] ?? 'Unknown'); ?></p>
                                            <p class="text-[9px] font-bold text-slate-400 uppercase mt-0.5"><?php echo htmlspecialchars($item['contact_number'] ?? 'No Contact'); ?></p>
                                            <p class="text-xs text-blue-600 font-medium mt-1"><?php echo date('M d, Y h:i A', strtotime($item['reported_at'])); ?></p>
                                        </td>
                                        <td class="p-4">
                                            <p class="font-semibold text-slate-700"><?php echo htmlspecialchars($item['description']); ?></p>
                                            <p class="text-[10px] font-bold text-slate-400 uppercase mt-1 px-2 py-0.5 bg-slate-100 inline-block rounded"><?php echo htmlspecialchars($item['route']); ?></p>
                                        </td>
                                        <td class="p-4">
                                            <span class="px-2 py-1 rounded-md text-[10px] font-black uppercase <?php echo ($item['status'] == 'Pending') ? 'bg-yellow-100 text-yellow-700' : 'bg-green-100 text-green-700'; ?>"><?php echo htmlspecialchars($item['status']); ?></span>
                                        </td>
                                        <td class="p-4 text-right space-x-2">
                                            <?php if ($item['status'] != 'Resolved'): ?>
                                                <form method="POST" class="inline" id="resolve-form-<?php echo $item['id']; ?>">
                                                    <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                                    <input type="hidden" name="resolve_item" value="1">
                                                    <button type="button" class="text-green-600 hover:text-green-700 font-bold text-xs"
                                                        onclick="pilaConfirm('Mark this item as resolved?', function(){ document.getElementById('resolve-form-<?php echo $item['id']; ?>').submit(); }, { icon:'✅', title:'Mark Resolved' })">Resolve</button>
                                                </form>
                                            <?php endif; ?>
                                            <form method="POST" class="inline" id="delete-lf-form-<?php echo $item['id']; ?>">
                                                <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                                <button type="button" class="text-red-400 hover:text-red-600 font-bold text-xs"
                                                    onclick="pilaConfirm('Permanently delete this record? This cannot be undone.', function(){ var f=document.getElementById('delete-lf-form-<?php echo $item['id']; ?>'); f.querySelector('[name=delete_item]').type='submit'; f.submit(); }, { icon:'🗑️', title:'Delete Record', danger:true })">Delete</button>
                                                <input type="hidden" name="delete_item" value="1" disabled>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div id="tab-logs" class="tab-content <?php echo $active_tab === 'logs' ? 'active' : ''; ?>">

                <div class="hidden print:block text-center mb-8 pb-4 border-b-2 border-black">
                    <h1 class="text-3xl font-black uppercase tracking-tight text-black">PilaDrive System</h1>
                    <h2 class="text-xl font-bold uppercase text-black mt-1">Driver Records & Dispatches</h2>
                    <p class="text-sm font-bold text-black mt-2">Report Date: <?php echo date('l, F j, Y', strtotime($report_date)); ?></p>
                </div>

                <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 mb-6 print:hidden">
                    <h2 class="text-2xl font-black uppercase tracking-tight">Daily Reports</h2>
                    <form method="GET" class="flex items-center gap-3 bg-white px-3 py-2 rounded-xl border border-slate-200 shadow-sm no-print w-full sm:w-auto">
                        <input type="hidden" name="tab" value="logs">
                        <label class="text-xs font-bold text-slate-400 uppercase tracking-wide">Date:</label>
                        <input type="date" name="report_date" value="<?php echo htmlspecialchars($report_date); ?>" onchange="this.form.submit();" class="text-sm font-semibold bg-transparent border-none outline-none cursor-pointer">
                    </form>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
                    
                    <div class="lg:col-span-1 space-y-4 print:hidden">
                        <h3 class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Driver Trip Totals</h3>
                        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-black">
                                    <tr>
                                        <th class="p-3 border-b border-slate-200">Driver</th>
                                        <th class="p-3 text-center border-b border-slate-200">Trips</th>
                                    </tr>
                                </thead>
                                <tbody id="driver-summary-tbody" class="divide-y divide-slate-100">
                                    <?php if (empty($driver_summaries)): ?>
                                        <tr>
                                            <td colspan="2" class="p-4 text-center text-xs text-slate-400">No trips completed.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($driver_summaries as $agg): ?>
                                            <tr class="hover:bg-orange-100 transition-colors">
                                                <td class="p-3 text-xs font-bold text-slate-700">
                                                    <?php echo htmlspecialchars($agg['driver']); ?><br>
                                                    <span class="text-[9px] text-slate-400 uppercase"><?php echo htmlspecialchars($agg['plateNo']); ?></span>
                                                </td>
                                                <td class="p-3 text-center font-black text-blue-600 text-base"><?php echo $agg['completed_trips']; ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="lg:col-span-3 space-y-4 print:w-full">
                        <div class="flex justify-between items-end print:hidden">
                            <h3 class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Log History</h3>
                            <button onclick="window.print()" class="text-[10px] bg-slate-800 text-white px-4 py-2 rounded-lg font-black tracking-widest uppercase hover:bg-slate-700 shadow-sm flex items-center gap-2 no-print">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                                </svg>
                                Print Report
                            </button>
                        </div>
                        
                        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                            <table class="w-full text-left text-sm print:text-black">
                                <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-black tracking-wider print:bg-gray-100 print:text-black">
                                    <tr>
                                        <th class="p-4 border-b border-gray-300">ID</th>
                                        <th class="p-4 border-b border-gray-300">Jeepney</th>
                                        <th class="p-4 hidden sm:table-cell print:table-cell border-b border-gray-300">Timestamps</th>
                                        <th class="p-4 border-b border-gray-300">Status</th>
                                    </tr>
                                </thead>
                                <tbody id="tbody-logs">
                                    <?php if (empty($logs)): ?>
                                        <tr>
                                            <td colspan="4" class="p-8 text-center text-slate-400 font-semibold print:text-black">No activity recorded for this date.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($logs as $log): ?>
                                            <tr class="hover:bg-slate-50 transition-colors cursor-pointer print:cursor-auto" onclick="openQueueModal(
                                                '<?php echo htmlspecialchars($log['plateNo']); ?>',
                                                '<?php echo htmlspecialchars($log['driver']); ?>',
                                                '<?php echo htmlspecialchars($log['route']); ?>',
                                                '<?php echo htmlspecialchars($log['status']); ?>',
                                                '<?php echo date('h:i A', strtotime($log['time'])); ?>',
                                                '<?php echo !empty($log['dispatched_at']) ? date('h:i A', strtotime($log['dispatched_at'])) : '-'; ?>',
                                                '<?php echo !empty($log['finished_at']) ? date('h:i A', strtotime($log['finished_at'])) : '-'; ?>'
                                            )">
                                                <td class="p-4 font-mono text-slate-400 text-xs print:text-black border-b border-gray-200">#<?php echo $log['queue_Id']; ?></td>
                                                <td class="p-4 border-b border-gray-200">
                                                    <p class="font-bold text-slate-800 print:text-black"><?php echo htmlspecialchars($log['plateNo']); ?></p>
                                                    <p class="text-[9px] font-bold text-slate-400 uppercase mt-0.5 print:text-black"><?php echo htmlspecialchars($log['driver']); ?></p>
                                                    <p class="text-[8px] text-blue-500 font-black mt-1 print:text-black"><?php echo htmlspecialchars($log['route']); ?></p>
                                                </td>
                                                <td class="p-4 text-[10px] space-y-1 hidden sm:table-cell print:table-cell print:text-black border-b border-gray-200">
                                                    <p class="text-slate-500 uppercase tracking-widest font-bold print:text-black">Log In: <span class="text-slate-900 font-mono"><?php echo date('h:i A', strtotime($log['time'])); ?></span></p>
                                                    <p class="text-slate-500 uppercase tracking-widest font-bold print:text-black">Dispatched: <span class="text-blue-600 font-mono print:text-black"><?php echo !empty($log['dispatched_at']) ? date('h:i A', strtotime($log['dispatched_at'])) : '-'; ?></span></p>
                                                    <p class="text-slate-500 uppercase tracking-widest font-bold print:text-black">Arrived Hub: <span class="text-green-600 font-mono print:text-black"><?php echo !empty($log['finished_at']) ? date('h:i A', strtotime($log['finished_at'])) : '-'; ?></span></p>
                                                </td>
                                                <td class="p-4 border-b border-gray-200">
                                                    <?php
                                                    $s_color = 'bg-slate-100 text-slate-600';
                                                    if ($log['status'] === 'Finished') $s_color = 'bg-green-100 text-green-700';
                                                    if ($log['status'] === 'Dispatched') $s_color = 'bg-blue-100 text-blue-700';
                                                    if ($log['status'] === 'In Rob') $s_color = 'bg-orange-100 text-orange-700';
                                                    ?>
                                                    <span class="px-2 py-1 text-[9px] font-black uppercase rounded-md print:border print:border-black <?php echo $s_color; ?>"><?php echo htmlspecialchars($log['status']); ?></span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div id="tab-qrgen" class="tab-content <?php echo $active_tab === 'qrgen' ? 'active' : ''; ?>">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">

                    <div class="space-y-6">
                        <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-200">
                            <h4 class="text-sm font-black uppercase text-slate-900 mb-1">Terminal Queue Check-in</h4>
                            <p class="text-xs font-medium text-slate-500 mb-4">Drivers scan this QR code when they arrive at the terminal to join the system.</p>

                            <div class="flex gap-2 mb-4">
                                <input type="text" id="qr-input-0" value="<?php echo htmlspecialchars($qr_terminal); ?>" class="w-full border border-slate-200 rounded-xl px-4 py-2 font-mono text-sm outline-none focus:ring-2 focus:ring-orange-500 bg-slate-50">
                                <button onclick="generateRandomQR(0)" class="bg-slate-900 text-white font-black uppercase tracking-wider text-[10px] px-4 py-2 rounded-xl hover:bg-slate-800 transition-colors">Random</button>
                                <button onclick="updateQR(0)" class="bg-orange-500 text-white font-black uppercase tracking-wider text-[10px] px-5 py-2.5 rounded-xl shadow-md hover:bg-orange-600 active:scale-95 transition-all">Save</button>
                            </div>

                            <div class="flex flex-col items-center border-t border-slate-100 pt-6">
                                <div id="qrcode-0" class="p-4 bg-white border-4 border-slate-900 rounded-2xl shadow-lg"></div>
                                <button onclick="window.print()" class="mt-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest hover:text-slate-900 transition-colors no-print">Print QR</button>
                            </div>
                        </div>

                        <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-200">
                            <h4 class="text-sm font-black uppercase text-slate-900 mb-1">Route Hub Check-in</h4>
                            <p class="text-xs font-medium text-slate-500 mb-4">Drivers scan this QR when they finish the route to start cooldown.</p>

                            <div class="flex gap-2 mb-4">
                                <input type="text" id="qr-input-1" value="<?php echo htmlspecialchars($qr_hub); ?>" class="w-full border border-slate-200 rounded-xl px-4 py-2 font-mono text-sm outline-none focus:ring-2 focus:ring-blue-500 bg-slate-50">
                                <button onclick="generateRandomQR(1)" class="bg-slate-900 text-white font-black uppercase tracking-wider text-[10px] px-4 py-2 rounded-xl hover:bg-slate-800 transition-colors">Random</button>
                                <button onclick="updateQR(1)" class="bg-blue-600 text-white font-black uppercase tracking-wider text-[10px] px-5 py-2.5 rounded-xl shadow-md hover:bg-blue-700 active:scale-95 transition-all">Save</button>
                            </div>

                            <div class="flex flex-col items-center border-t border-slate-100 pt-6">
                                <div id="qrcode-1" class="p-4 bg-white border-4 border-slate-900 rounded-2xl shadow-lg"></div>
                                <button onclick="window.print()" class="mt-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest hover:text-slate-900 transition-colors no-print">Print QR</button>
                            </div>
                        </div>
                    </div>

                    <div>
                        <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-200">
                            <h4 class="text-sm font-black uppercase text-slate-900 mb-1">Cooldown Timers</h4>
                            <p class="text-xs font-medium text-slate-500 mb-6">Set the required waiting time in minutes for each route.</p>

                            <table class="w-full text-left text-sm">
                                <tbody class="divide-y divide-slate-100">
                                    <?php if (empty($route_settings_data)): ?>
                                        <tr>
                                            <td class="p-4 text-center text-slate-400 text-xs font-semibold border border-slate-100 rounded-xl">No route settings found. Please add routes to the database.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($route_settings_data as $rs):
                                            $clean_id = preg_replace('/[^a-zA-Z0-9]/', '', $rs['route']);
                                        ?>
                                            <tr class="group">
                                                <td class="p-3">
                                                    <p class="font-bold text-slate-800 text-xs"><?php echo htmlspecialchars($rs['route']); ?></p>
                                                </td>
                                                <td class="p-3 w-24">
                                                    <input type="number" id="cd_<?php echo $clean_id; ?>" value="<?php echo $rs['cooldown_minutes']; ?>" min="0" class="w-full border-2 border-slate-100 focus:border-blue-500 text-center rounded-lg py-1.5 font-mono text-sm outline-none transition-all">
                                                </td>
                                                <td class="p-3 text-right">
                                                    <button onclick="saveCooldown('<?php echo addslashes($rs['route']); ?>', 'cd_<?php echo $clean_id; ?>')" class="text-[10px] font-black uppercase text-blue-600 bg-blue-50 hover:bg-blue-100 px-3 py-1.5 rounded-lg transition-colors">Update</button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                </div>
            </div>

        </main>
    </div>

    <nav class="md:hidden fixed bottom-0 left-0 right-0 bg-slate-900 border-t border-slate-800 flex justify-around p-2 pb-safe z-50 text-white shadow-2xl no-print mobile-nav">
        <button onclick="switchTab('queues')" class="flex flex-col items-center p-2 text-slate-400 hover:text-white transition-colors">
            <svg class="w-5 h-5 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"></path>
            </svg>
            <span class="text-[9px] font-black uppercase tracking-widest">Queues</span>
        </button>
        <button onclick="switchTab('drivers')" class="flex flex-col items-center p-2 text-slate-400 hover:text-white transition-colors">
            <svg class="w-5 h-5 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 01-5.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
            </svg>
            <span class="text-[9px] font-black uppercase tracking-widest">Drivers</span>
        </button>
        <button onclick="switchTab('dispatchers')" class="flex flex-col items-center p-2 text-slate-400 hover:text-white transition-colors">
            <svg class="w-5 h-5 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
            </svg>
            <span class="text-[9px] font-black uppercase tracking-widest">Dispatch</span>
        </button>
        <button onclick="switchTab('qrgen')" class="flex flex-col items-center p-2 text-slate-400 hover:text-white transition-colors">
            <svg class="w-5 h-5 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path>
            </svg>
            <span class="text-[9px] font-black uppercase tracking-widest">QR</span>
        </button>
    </nav>

    <div id="driverModal" class="fixed inset-0 bg-slate-900 bg-opacity-50 hidden flex items-center justify-center z-50">
        <div class="bg-white p-6 md:p-8 rounded-3xl shadow-2xl w-full max-w-md">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-2xl font-black uppercase italic">Edit Driver</h3>
                <button type="button" onclick="closeModal('driverModal')" class="text-slate-400 hover:text-slate-600 font-bold text-2xl leading-none">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="jeepID" id="edit_jeepID">
                <input type="hidden" name="driver_id" id="edit_driver_id">

                <div class="mb-4">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Driver Name</label>
                    <div class="grid grid-cols-2 gap-2 mb-2">
                        <div>
                            <input type="text" id="edit_driverLastName" placeholder="Last Name" required class="w-full border border-slate-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-blue-500 font-bold text-sm">
                            <span class="block text-[9px] text-slate-400 mt-1 uppercase tracking-wider">Last Name</span>
                        </div>
                        <div>
                            <input type="text" id="edit_driverFirstName" placeholder="First Name" required class="w-full border border-slate-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-blue-500 font-bold text-sm">
                            <span class="block text-[9px] text-slate-400 mt-1 uppercase tracking-wider">First Name</span>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <input type="text" id="edit_driverMI" placeholder="M.I." maxlength="3" class="w-full border border-slate-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-blue-500 text-sm uppercase">
                            <span class="block text-[9px] text-slate-400 mt-1 uppercase tracking-wider">Middle Initial <span class="normal-case">(optional)</span></span>
                        </div>
                        <div>
                            <select id="edit_driverSuffix" class="w-full border border-slate-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-blue-500 text-sm bg-white">
                                <option value="">None</option>
                                <option value="Jr.">Jr.</option>
                                <option value="Sr.">Sr.</option>
                                <option value="II">II</option>
                                <option value="III">III</option>
                                <option value="IV">IV</option>
                            </select>
                            <span class="block text-[9px] text-slate-400 mt-1 uppercase tracking-wider">Suffix <span class="normal-case">(optional)</span></span>
                        </div>
                    </div>
                    <!-- Hidden field that PHP reads -->
                    <input type="hidden" name="driver" id="edit_driverName">
                </div>

                <div class="grid grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Plate No</label>
                        <input type="text" name="plateNo" id="edit_plateNo" required class="w-full border border-slate-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-blue-500 font-bold">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Jeep Name</label>
                        <input type="text" name="jeepName" id="edit_jeepName" class="w-full border border-slate-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Contact No</label>
                        <div class="flex items-center border border-slate-200 rounded-lg overflow-hidden focus-within:ring-2 focus-within:ring-blue-500">
                            <span class="px-3 py-2 bg-slate-50 text-slate-500 font-mono text-sm border-r border-slate-200 shrink-0">+63</span>
                            <input type="tel" name="contactNo" id="edit_contactNo" maxlength="10" pattern="[0-9]{10}" placeholder="9xxxxxxxxx" class="w-full px-3 py-2 outline-none font-mono text-sm bg-white">
                        </div>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Assigned Route</label>
                    <select name="route" id="edit_driverRoute" required class="w-full border border-slate-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-blue-500 bg-white font-semibold text-sm">
                        <option value="">-- Select Route --</option>
                        <?php foreach ($route_options as $opt): ?>
                            <option value="<?php echo htmlspecialchars($opt); ?>"><?php echo htmlspecialchars($opt); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-4">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Route Type</label>
                    <select name="route_type" id="edit_driverRouteType" required class="w-full border border-slate-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-blue-500 bg-white font-semibold text-sm">
                        <option value="Robinsons">Robinsons Queue</option>
                        <option value="Direct">Direct Queue</option>
                    </select>
                </div>

                <div class="mb-6 bg-slate-50 p-3 rounded-xl border border-slate-100">
                    <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Change Password <span class="font-normal lowercase">(optional)</span></label>
                    <input type="text" name="new_password" placeholder="Leave blank to keep current" class="w-full border border-slate-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                </div>

                <div class="flex justify-between items-center pt-2 border-t border-slate-100">
                    <button type="button" class="text-xs font-black uppercase text-red-500 hover:text-red-700 transition-colors pila-delete-btn" data-type="driver" data-msg="Permanently delete this driver account? This cannot be undone." data-title="Delete Driver">Delete Driver</button>
                    <div class="flex gap-2">
                        <button type="button" onclick="closeModal('driverModal')" class="px-4 py-2 bg-slate-100 text-slate-600 rounded-lg font-bold text-sm hover:bg-slate-200 transition-colors">Cancel</button>
                        <button type="submit" name="edit_driver" class="px-4 py-2 bg-blue-600 text-white rounded-lg font-bold text-sm hover:bg-blue-700 transition-colors">Save Changes</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div id="dispatcherModal" class="fixed inset-0 bg-slate-900 bg-opacity-50 hidden flex items-center justify-center z-50">
        <div class="bg-white p-6 md:p-8 rounded-3xl shadow-2xl w-full max-w-md">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-2xl font-black uppercase italic">Edit Dispatcher</h3>
                <button type="button" onclick="closeModal('dispatcherModal')" class="text-slate-400 hover:text-slate-600 font-bold text-2xl leading-none">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="dispatcherID" id="edit_dispatcherID">
                <input type="hidden" name="dispatch_id" id="edit_dispatch_id">

                <div class="mb-4">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Full Name</label>
                    <div class="grid grid-cols-2 gap-2 mb-2">
                        <div>
                            <input type="text" id="edit_dispLastName" placeholder="Last Name" required class="w-full border border-slate-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-blue-500 font-bold text-sm">
                            <span class="block text-[9px] text-slate-400 mt-1 uppercase tracking-wider">Last Name</span>
                        </div>
                        <div>
                            <input type="text" id="edit_dispFirstName" placeholder="First Name" required class="w-full border border-slate-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-blue-500 font-bold text-sm">
                            <span class="block text-[9px] text-slate-400 mt-1 uppercase tracking-wider">First Name</span>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <input type="text" id="edit_dispMI" placeholder="M.I." maxlength="3" class="w-full border border-slate-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-blue-500 text-sm uppercase">
                            <span class="block text-[9px] text-slate-400 mt-1 uppercase tracking-wider">Middle Initial <span class="normal-case">(optional)</span></span>
                        </div>
                        <div>
                            <select id="edit_dispSuffix" class="w-full border border-slate-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-blue-500 text-sm bg-white">
                                <option value="">None</option>
                                <option value="Jr.">Jr.</option>
                                <option value="Sr.">Sr.</option>
                                <option value="II">II</option>
                                <option value="III">III</option>
                                <option value="IV">IV</option>
                            </select>
                            <span class="block text-[9px] text-slate-400 mt-1 uppercase tracking-wider">Suffix <span class="normal-case">(optional)</span></span>
                        </div>
                    </div>
                    <!-- Hidden field that PHP reads -->
                    <input type="hidden" name="full_name" id="edit_fullName">
                </div>

                <div class="grid grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Username</label>
                        <input type="text" name="username" id="edit_username" required class="w-full border border-slate-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-blue-500 font-bold text-blue-600">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Contact No</label>
                        <div class="flex items-center border border-slate-200 rounded-lg overflow-hidden focus-within:ring-2 focus-within:ring-blue-500">
                            <span class="px-3 py-2 bg-slate-50 text-slate-500 font-mono text-sm border-r border-slate-200 shrink-0">+63</span>
                            <input type="tel" name="contact_no" id="edit_contact_no" maxlength="10" pattern="[0-9]{10}" placeholder="9xxxxxxxxx" required class="w-full px-3 py-2 outline-none font-mono text-sm bg-white">
                        </div>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Assigned Route</label>
                    <select name="assigned_route" id="edit_route" required class="w-full border border-slate-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-blue-500 bg-white font-semibold text-sm">
                        <option value="">-- Select Route --</option>
                        <?php foreach ($route_options as $opt): ?>
                            <option value="<?php echo htmlspecialchars($opt); ?>"><?php echo htmlspecialchars($opt); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-4">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Dispatcher Type</label>
                    <select name="type" id="edit_dispatcherType" required class="w-full border border-slate-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-blue-500 bg-white font-semibold text-sm">
                        <option value="Rob">Robinsons Dispatcher</option>
                        <option value="Direct">Direct Dispatcher</option>
                    </select>
                </div>

                <div class="mb-6 bg-slate-50 p-3 rounded-xl border border-slate-100">
                    <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Change Password <span class="font-normal lowercase">(optional)</span></label>
                    <input type="text" name="new_password" placeholder="Leave blank to keep current" class="w-full border border-slate-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                </div>

                <div class="flex justify-between items-center pt-2 border-t border-slate-100">
                    <button type="button" class="text-xs font-black uppercase text-red-500 hover:text-red-700 transition-colors pila-delete-btn" data-type="dispatcher" data-msg="Permanently delete this dispatcher account? This cannot be undone." data-title="Delete Dispatcher">Delete</button>
                    <div class="flex gap-2">
                        <button type="button" onclick="closeModal('dispatcherModal')" class="px-4 py-2 bg-slate-100 text-slate-600 rounded-lg font-bold text-sm hover:bg-slate-200 transition-colors">Cancel</button>
                        <button type="submit" name="edit_dispatcher" class="px-4 py-2 bg-blue-600 text-white rounded-lg font-bold text-sm hover:bg-blue-700 transition-colors">Save</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div id="queueModal" class="fixed inset-0 bg-slate-900 bg-opacity-50 hidden flex items-center justify-center z-50">
        <div class="bg-white p-6 rounded-2xl shadow-2xl w-full max-w-sm max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-xl font-black uppercase">Activity Details</h3>
                <button type="button" onclick="closeModal('queueModal')" class="text-slate-400 hover:text-slate-600 font-bold text-2xl leading-none">&times;</button>
            </div>

            <div class="space-y-6">
                <div class="bg-slate-50 p-4 rounded-xl border border-slate-100 grid grid-cols-2 gap-4">
                    <div>
                        <p class="text-[10px] font-bold text-slate-400 uppercase">Plate Number</p>
                        <p id="qModal_plate" class="font-black text-blue-600 text-lg leading-tight"></p>
                    </div>
                    <div>
                        <p class="text-[10px] font-bold text-slate-400 uppercase">Status</p>
                        <p id="qModal_status" class="font-black text-slate-700 uppercase tracking-widest text-xs mt-1"></p>
                    </div>
                    <div class="col-span-2">
                        <p class="text-[10px] font-bold text-slate-400 uppercase">Driver & Route</p>
                        <p id="qModal_driver" class="font-bold text-slate-800 text-sm"></p>
                        <p id="qModal_route" class="text-xs font-semibold text-slate-500 uppercase tracking-wider"></p>
                    </div>
                </div>

                <div>
                    <h4 class="text-[10px] font-black text-slate-400 uppercase tracking-widest border-b border-slate-100 pb-2 mb-3">Timeline</h4>

                    <div class="space-y-3 relative before:absolute before:inset-0 before:ml-2 before:-translate-x-px md:before:mx-auto md:before:translate-x-0 before:h-full before:w-0.5 before:bg-gradient-to-b before:from-transparent before:via-slate-200 before:to-transparent">

                        <div class="relative flex items-center justify-between md:justify-normal md:odd:flex-row-reverse group is-active">
                            <div class="flex items-center justify-center w-4 h-4 rounded-full border-2 border-white bg-slate-300 group-[.is-active]:bg-blue-500 text-slate-500 group-[.is-active]:text-white shadow shrink-0 md:order-1 md:group-odd:-translate-x-1/2 md:group-even:translate-x-1/2"></div>
                            <div class="w-[calc(100%-2rem)] md:w-[calc(50%-1.5rem)] pl-2 md:pl-0">
                                <div class="flex flex-col">
                                    <span class="text-[10px] font-bold uppercase text-slate-400">Terminal Entry</span>
                                    <span id="qModal_loggedIn" class="font-mono text-sm font-semibold text-slate-800"></span>
                                </div>
                            </div>
                        </div>

                        <div class="relative flex items-center justify-between md:justify-normal md:odd:flex-row-reverse group is-active">
                            <div class="flex items-center justify-center w-4 h-4 rounded-full border-2 border-white bg-slate-300 group-[.is-active]:bg-orange-500 text-slate-500 group-[.is-active]:text-white shadow shrink-0 md:order-1 md:group-odd:-translate-x-1/2 md:group-even:translate-x-1/2"></div>
                            <div class="w-[calc(100%-2rem)] md:w-[calc(50%-1.5rem)] pl-2 md:pl-0 md:text-right">
                                <div class="flex flex-col">
                                    <span class="text-[10px] font-bold uppercase text-slate-400">Dispatched</span>
                                    <span id="qModal_dispatched" class="font-mono text-sm font-semibold text-blue-600"></span>
                                </div>
                            </div>
                        </div>

                        <div class="relative flex items-center justify-between md:justify-normal md:odd:flex-row-reverse group is-active">
                            <div class="flex items-center justify-center w-4 h-4 rounded-full border-2 border-white bg-slate-300 group-[.is-active]:bg-green-500 text-slate-500 group-[.is-active]:text-white shadow shrink-0 md:order-1 md:group-odd:-translate-x-1/2 md:group-even:translate-x-1/2"></div>
                            <div class="w-[calc(100%-2rem)] md:w-[calc(50%-1.5rem)] pl-2 md:pl-0">
                                <div class="flex flex-col">
                                    <span class="text-[10px] font-bold uppercase text-slate-400">Arrived Hub</span>
                                    <span id="qModal_finished" class="font-mono text-sm font-semibold text-green-600"></span>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

            <div class="mt-8">
                <button type="button" onclick="closeModal('queueModal')" class="w-full px-5 py-3 bg-slate-100 text-slate-600 rounded-xl font-bold text-sm hover:bg-slate-200 transition-colors">Close Window</button>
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
            // Auto-detect type from message content
            if (/delet|remov/i.test(msg)) { icon='🗑️'; title='Deleted'; }
            else if (/updat|edit|chang/i.test(msg)) { icon='✏️'; title='Updated'; }
            else if (/success|saved/i.test(msg)) { icon='✅'; title='Success'; }
            else if (/error|fail/i.test(msg)) { icon='❌'; title='Error'; }
            else if (/no driver|no |empty/i.test(msg)) { icon='⚠️'; title='Warning'; }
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

        <?php echo $alert_script; ?>

        // TAB NAVIGATION
        function switchTab(tabName) {
            document.querySelectorAll('.tab-content').forEach(tab => tab.classList.remove('active'));
            const targetTab = document.getElementById('tab-' + tabName);
            if (targetTab) targetTab.classList.add('active');

            document.querySelectorAll('.nav-btn').forEach(btn => {
                btn.classList.remove('bg-orange-500', 'text-white');
                btn.classList.add('text-slate-400', 'hover:bg-slate-800');
            });
            const activeBtn = document.getElementById('btn-' + tabName);
            if (activeBtn) {
                activeBtn.classList.add('bg-orange-500', 'text-white');
                activeBtn.classList.remove('text-slate-400', 'hover:bg-slate-800');
            }

            if (history.pushState) {
                const currentUrl = new URL(window.location.href);
                const searchParams = currentUrl.searchParams;
                const currentTab = searchParams.get('tab') || 'queues';

                if (currentTab !== tabName) {
                    // Changed tab: Reset filters
                    Array.from(searchParams.keys()).forEach(key => searchParams.delete(key));
                    searchParams.set('tab', tabName);
                } else {
                    // Staying on the same tab: Retain the dates/filters!
                    searchParams.set('tab', tabName);
                }

                const newurl = currentUrl.pathname + '?' + searchParams.toString();
                window.history.pushState({path: newurl}, '', newurl);
            }
        }

        // INIT LOAD
        window.addEventListener('DOMContentLoaded', () => {
            switchTab('<?php echo $active_tab; ?>');
            renderQR(0, document.getElementById('qr-input-0').value);
            renderQR(1, document.getElementById('qr-input-1').value);

            // Delete confirmation via pilaConfirm for driver/dispatcher delete buttons
            document.addEventListener('click', function(e) {
                const btn = e.target.closest('.pila-delete-btn');
                if (!btn) return;
                e.preventDefault();
                const msg = btn.dataset.msg || 'Are you sure?';
                const title = btn.dataset.title || 'Delete';
                const type = btn.dataset.type;
                pilaConfirm(msg, function() {
                    if (type === 'driver') {
                        document.getElementById('delete-driver-id').value = document.getElementById('edit_driver_id').value;
                        document.getElementById('delete-driver-form').submit();
                    } else if (type === 'dispatcher') {
                        document.getElementById('delete-dispatcher-id').value = document.getElementById('edit_dispatch_id').value;
                        document.getElementById('delete-dispatcher-form').submit();
                    }
                }, { icon:'🗑️', title, danger:true });
            });
        });

        // --- BULK CHECKBOX LOGIC ---
        document.addEventListener('change', function(e) {
            if (e.target.id === 'selectAllDrivers') {
                const checkboxes = document.querySelectorAll('.driver-checkbox');
                checkboxes.forEach(cb => cb.checked = e.target.checked);
                updateBulkActions();
            } else if (e.target.classList.contains('driver-checkbox')) {
                updateBulkActions();
            }
        });

        function updateBulkActions() {
            const checkboxes = document.querySelectorAll('.driver-checkbox');
            const checkedCount = document.querySelectorAll('.driver-checkbox:checked').length;
            const bulkActions = document.getElementById('bulk-actions');
            const selectedCountDisplay = document.getElementById('selected-count');
            const selectAll = document.getElementById('selectAllDrivers');

            if (bulkActions) {
                if (checkedCount > 0) {
                    bulkActions.classList.remove('hidden');
                    if (selectedCountDisplay) selectedCountDisplay.innerText = checkedCount;
                } else {
                    bulkActions.classList.add('hidden');
                }
            }
            if (selectAll && checkboxes.length > 0) {
                selectAll.checked = checkedCount === checkboxes.length;
            }
        }

        // MODAL FUNCTIONS
        function openDriverModal(id, plate, driver, jeepName, description, contact, route, routeType) {
            document.getElementById('edit_jeepID').value = id;
            document.getElementById('edit_driver_id').value = id;
            document.getElementById('edit_plateNo').value = plate;
            document.getElementById('edit_jeepName').value = jeepName;

            // Split stored "Last, First M.I. Suffix" back into parts
            var nameParts = splitStoredName(driver);
            document.getElementById('edit_driverLastName').value  = nameParts.last;
            document.getElementById('edit_driverFirstName').value = nameParts.first;
            document.getElementById('edit_driverMI').value        = nameParts.mi;
            document.getElementById('edit_driverSuffix').value    = nameParts.suffix;
            document.getElementById('edit_driverName').value      = driver;

            // DB stores 09xxxxxxxxx — strip leading 0 to show as +63 | 9xxxxxxxxx
            var displayContact = contact.startsWith('0') ? contact.substring(1) : contact;
            document.getElementById('edit_contactNo').value = displayContact;
            document.getElementById('edit_driverRoute').value = route;
            document.getElementById('edit_driverRouteType').value = routeType;

            document.querySelector('#driverModal input[name="new_password"]').value = '';
            document.getElementById('driverModal').classList.remove('hidden');
        }

        // Before driver form submits, assemble name + reattach leading 0
        document.getElementById('driverModal').querySelector('form').addEventListener('submit', function() {
            var last   = document.getElementById('edit_driverLastName').value.trim();
            var first  = document.getElementById('edit_driverFirstName').value.trim();
            var mi     = document.getElementById('edit_driverMI').value.trim();
            var suffix = document.getElementById('edit_driverSuffix').value.trim();
            var full   = last + ', ' + first;
            if (mi)     full += ' ' + mi.replace(/\.$/,'') + '.';
            if (suffix) full += ' ' + suffix;
            document.getElementById('edit_driverName').value = full;

            var el = document.getElementById('edit_contactNo');
            var val = el.value.replace(/\D/g,'');
            if (val.length === 10 && val.startsWith('9')) { el.value = '0' + val; }
        });

        function openDispatcherModal(id, name, username, contact_no, route, type) {
            document.getElementById('edit_dispatcherID').value = id;
            document.getElementById('edit_dispatch_id').value = id;

            // Split stored "Last, First M.I. Suffix" back into parts
            var nameParts = splitStoredName(name);
            document.getElementById('edit_dispLastName').value  = nameParts.last;
            document.getElementById('edit_dispFirstName').value = nameParts.first;
            document.getElementById('edit_dispMI').value        = nameParts.mi;
            document.getElementById('edit_dispSuffix').value    = nameParts.suffix;
            document.getElementById('edit_fullName').value      = name;

            document.getElementById('edit_username').value = username;
            // DB stores 09xxxxxxxxx — strip leading 0 to show as +63 | 9xxxxxxxxx
            var displayContact = contact_no.startsWith('0') ? contact_no.substring(1) : contact_no;
            document.getElementById('edit_contact_no').value = displayContact;
            document.getElementById('edit_route').value = route;
            document.getElementById('edit_dispatcherType').value = type;

            document.querySelector('#dispatcherModal input[name="new_password"]').value = '';
            document.getElementById('dispatcherModal').classList.remove('hidden');
        }

        // Helper: split "Last, First M.I. Suffix" back into parts
        function splitStoredName(full) {
            var result = { last: '', first: '', mi: '', suffix: '' };
            if (!full) return result;
            var suffixes = ['Jr.','Sr.','II','III','IV'];
            var suffix = '';
            suffixes.forEach(function(s) {
                if (full.endsWith(' ' + s)) { suffix = s; full = full.slice(0, -(s.length + 1)).trim(); }
            });
            result.suffix = suffix;
            var commaIdx = full.indexOf(',');
            if (commaIdx !== -1) {
                result.last = full.slice(0, commaIdx).trim();
                var rest = full.slice(commaIdx + 1).trim();
                // Last token if it's a single letter + dot = MI
                var tokens = rest.split(' ');
                if (tokens.length > 1 && /^[A-Za-z]\.?$/.test(tokens[tokens.length - 1])) {
                    result.mi    = tokens.pop().replace('.','');
                }
                result.first = tokens.join(' ');
            } else {
                result.first = full;
            }
            return result;
        }

        // Before dispatcher form submits, assemble name + reattach leading 0
        document.getElementById('dispatcherModal').querySelector('form').addEventListener('submit', function() {
            var last   = document.getElementById('edit_dispLastName').value.trim();
            var first  = document.getElementById('edit_dispFirstName').value.trim();
            var mi     = document.getElementById('edit_dispMI').value.trim();
            var suffix = document.getElementById('edit_dispSuffix').value.trim();
            var full   = last + ', ' + first;
            if (mi)     full += ' ' + mi.replace(/\.$/,'') + '.';
            if (suffix) full += ' ' + suffix;
            document.getElementById('edit_fullName').value = full;

            var el = document.getElementById('edit_contact_no');
            var val = el.value.replace(/\D/g,'');
            if (val.length === 10 && val.startsWith('9')) { el.value = '0' + val; }
        });

        function openQueueModal(plate, driver, route, status, loggedIn, dispatched, finished) {
            document.getElementById('qModal_plate').textContent = plate;
            document.getElementById('qModal_driver').textContent = driver;
            document.getElementById('qModal_route').textContent = route;
            document.getElementById('qModal_status').textContent = status;

            document.getElementById('qModal_loggedIn').textContent = loggedIn || 'Awaiting Data';
            document.getElementById('qModal_dispatched').textContent = dispatched || 'Pending';
            document.getElementById('qModal_finished').textContent = finished || 'Pending';

            document.getElementById('queueModal').classList.remove('hidden');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.add('hidden');
        }

        // --- QR GENERATION & AJAX SAVING ---
        let qrInstances = {};

        function renderQR(id, txt) {
            if (!txt) return;
            const container = document.getElementById("qrcode-" + id);
            container.innerHTML = "";
            qrInstances[id] = new QRCode(container, {
                text: txt,
                width: 220,
                height: 220,
                colorDark: "#0f172a",
                colorLight: "#ffffff",
                correctLevel: QRCode.CorrectLevel.H
            });
        }

        function updateQR(id) {
            const val = document.getElementById('qr-input-' + id).value.trim();
            if (!val) return pilaAlert("Please enter content for the QR code first.", { icon:'⚠️', title:'Empty Input' });
            renderQR(id, val);

            const fd = new FormData();
            fd.append('action', 'save_qr');
            fd.append('qr_type', id);
            fd.append('qr_content', val);

            fetch('admin_dashboard.php', {
                    method: 'POST',
                    body: fd
                })
                .then(r => r.text())
                .then(data => {
                    if (data.trim() === 'Success') pilaAlert("QR Code successfully updated in the database!", { icon:'✅', title:'QR Saved' });
                    else pilaAlert("Failed to save QR code. Please try again.", { icon:'❌', title:'Save Failed' });
                })
                .catch(err => pilaAlert("Connection error. Please check your network.", { icon:'📡', title:'Connection Error' }));
        }

        function generateRandomQR(id) {
            const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
            let randomCode = 'PILA-';
            for (let i = 0; i < 6; i++) {
                randomCode += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            document.getElementById('qr-input-' + id).value = randomCode;
            updateQR(id);
        }

        // --- COOLDOWN SAVING LOGIC ---
        function saveCooldown(route, inputId) {
            const minutes = document.getElementById(inputId).value;
            const fd = new FormData();
            fd.append('action', 'update_cooldown');
            fd.append('route', route);
            fd.append('minutes', minutes);

            fetch('admin_dashboard.php', {
                    method: 'POST',
                    body: fd
                })
                .then(r => r.text())
                .then(data => {
                    if (data.trim() === 'Success') pilaAlert("Cooldown for " + route + " updated to " + minutes + " minutes!", { icon:'⏱️', title:'Cooldown Updated' });
                    else pilaAlert("Failed to update cooldown. Please try again.", { icon:'❌', title:'Update Failed' });
                })
                .catch(err => pilaAlert("Connection error. Please check your network.", { icon:'📡', title:'Connection Error' }));
        }

        // --- SEAMLESS AJAX LIVE UPDATING ---
        function autoUpdateAdmin() {
            if (!document.getElementById('driverModal').classList.contains('hidden') ||
                !document.getElementById('dispatcherModal').classList.contains('hidden') ||
                !document.getElementById('queueModal').classList.contains('hidden') ||
                document.querySelectorAll('.driver-checkbox:checked').length > 0) {
                return;
            }

            let url = new URL(window.location.href);
            fetch(url.toString())
                .then(res => res.text())
                .then(html => {
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    const idsToUpdate = [
                        'tbody-queues', 'tbody-drivers', 'tbody-dispatchers',
                        'tbody-lostfound', 'tbody-logs', 'driver-summary-tbody'
                    ];
                    idsToUpdate.forEach(id => {
                        const newEl = doc.getElementById(id);
                        const currEl = document.getElementById(id);
                        if (newEl && currEl && newEl.innerHTML !== currEl.innerHTML) {
                            currEl.innerHTML = newEl.innerHTML;
                        }
                    });
                })
                .catch(err => console.error("Live Update Error:", err));
        }
        setInterval(autoUpdateAdmin, 5000);
    </script>
    <!-- Hidden delete forms for driver and dispatcher -->
    <form method="POST" id="delete-driver-form" style="display:none;">
        <input type="hidden" name="driver_id" id="delete-driver-id">
        <input type="hidden" name="delete_driver" value="1">
    </form>
    <form method="POST" id="delete-dispatcher-form" style="display:none;">
        <input type="hidden" name="dispatch_id" id="delete-dispatcher-id">
        <input type="hidden" name="delete_dispatcher" value="1">
    </form>

</body>

</html>