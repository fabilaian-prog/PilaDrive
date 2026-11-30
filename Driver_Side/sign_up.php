<?php
session_start();

// 1. Include the connection
require ("driverdb.php"); 
/** @var mysqli $conn */

$success_msg = "";
$error_msg = "";

// Check if the form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 2. Grab and clean the data from the form
    // Assemble full name from parts: Last, First M.I. Suffix
    $name_last   = trim($_POST['name_last'] ?? '');
    $name_first  = trim($_POST['name_first'] ?? '');
    $name_mi     = trim($_POST['name_mi'] ?? '');
    $name_suffix = trim($_POST['name_suffix'] ?? '');
    $driver_name = $name_last . ', ' . $name_first;
    if ($name_mi !== '')     $driver_name .= ' ' . rtrim($name_mi, '.') . '.';
    if ($name_suffix !== '') $driver_name .= ' ' . $name_suffix;
    $contact_no  = trim($_POST['contactNo'] ?? '');
    // Normalize: user types 9xxxxxxxxx (10 digits) with +63 prefix shown in UI → store as 09xxxxxxxxx
    if (substr($contact_no, 0, 3) === '+63') { $contact_no = '0' . substr($contact_no, 3); }
    elseif (strlen($contact_no) === 10 && substr($contact_no, 0, 1) === '9') { $contact_no = '0' . $contact_no; }
    elseif (substr($contact_no, 0, 2) === '63' && strlen($contact_no) === 12) { $contact_no = '0' . substr($contact_no, 2); }
    $jeep_name   = trim($_POST['jeepName'] ?? '');
    $plate_no    = trim($_POST['plateNo'] ?? '');
    $description = trim($_POST['description'] ?? ''); 
    $route       = trim($_POST['route'] ?? '');
    
    // Grab the raw password and hash it immediately
    $raw_password = $_POST['password'] ?? ''; 
    
    if (!empty($name_last) && !empty($name_first) && !empty($plate_no) && !empty($route) && !empty($raw_password)) {
        $hashed_password = password_hash($raw_password, PASSWORD_DEFAULT);
        $queue = 0; 

        if (isset($conn) && $conn) {
            $sql = "INSERT INTO driver (driver, contactNo, jeepName, plateNo, description, route, password, queue) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            
            if ($stmt) {
                // Bind the $hashed_password instead of the raw password
                mysqli_stmt_bind_param($stmt, "sssssssi", $driver_name, $contact_no, $jeep_name, $plate_no, $description, $route, $hashed_password, $queue);
                
                if (mysqli_stmt_execute($stmt)) {
                    $success_msg = "Driver account created successfully! They can now log in.";
                } else {
                    $error_msg = "Error: " . mysqli_error($conn);
                }
                mysqli_stmt_close($stmt);
            } else {
                 $error_msg = "Database error: Statement failed.";
            }
        } else {
            $error_msg = "Connection failed.";
        }
    } else {
        $error_msg = "Please fill in all required fields.";
    }
}

if (isset($conn) && $conn) { mysqli_close($conn); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>PilaDrive | Driver Registration</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    <style>
        body { 
            font-family: 'Poppins', sans-serif; 
            background-color: #F8FAFC; 
            -webkit-tap-highlight-color: transparent;
        }
        .bg-pattern {
            background-color: #0F172A;
            background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%231e293b' fill-opacity='0.4'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }
        select {
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
        }
        .safe-bottom { padding-bottom: max(1.5rem, env(safe-area-inset-bottom)); }
    </style>

    <script>
        function togglePassword() {
            const pwdInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eye-icon');

            if (pwdInput.type === 'password') {
                pwdInput.type = 'text';
                eyeIcon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />';
            } else {
                pwdInput.type = 'password';
                eyeIcon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />';
            }
        }
    </script>
</head>

<body class="antialiased min-h-screen flex flex-col">

    <div class="bg-pattern pt-8 pb-14 w-full flex flex-col px-6 shrink-0 relative overflow-hidden">
        <div class="max-w-md mx-auto w-full">
            <div class="flex items-center justify-between w-full mb-4">
                <a href="../Admin_Side/admin_dashboard.php?tab=drivers" class="w-10 h-10 bg-white/10 backdrop-blur-md flex items-center justify-center rounded-xl text-white active:scale-90 transition-all border border-white/10">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor" class="w-5 h-5">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                    </svg>
                </a>
                <div class="bg-white/10 backdrop-blur-md p-2 px-4 rounded-xl border border-white/10">
                    <h1 class="text-xl font-black text-white tracking-tighter uppercase italic leading-none">
                        Pila<span class="text-orange-500">Drive</span>
                    </h1>
                </div>
                <div class="w-10"></div> </div>
            
            <div class="text-center mt-2">
                <h2 class="text-white font-black text-2xl uppercase italic tracking-tight">New Driver</h2>
                <p class="text-slate-400 text-[10px] font-bold uppercase tracking-widest mt-1">Admin Portal</p>
            </div>
        </div>
    </div>

    <div class="flex-grow max-w-md mx-auto px-4 -mt-6 relative z-20 w-full mb-6">
        
        <div class="bg-white rounded-[1.5rem] border border-slate-100 p-6 md:p-8 shadow-xl shadow-slate-200/50 w-full">

            <?php if (!empty($error_msg)): ?>
                <div class="flex gap-3 bg-red-50 border border-red-100 text-red-600 text-xs font-bold p-4 rounded-xl mb-6 items-start uppercase tracking-wide">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-4 h-4 shrink-0 mt-0.5">
                        <path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12zM12 8.25a.75.75 0 01.75.75v3.75a.75.75 0 01-1.5 0V9a.75.75 0 01.75-.75zm0 8.25a.75.75 0 100-1.5.75.75 0 000 1.5z" clip-rule="evenodd" />
                    </svg>
                    <p><?php echo $error_msg; ?></p>
                </div>
            <?php endif; ?>

            <?php if (!empty($success_msg)): ?>
                <div class="bg-green-50 border border-green-100 text-green-700 text-sm p-6 rounded-xl mb-2 text-center">
                    <div class="mx-auto w-12 h-12 bg-green-500 text-white rounded-full flex items-center justify-center mb-4 shadow-lg shadow-green-500/30">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor" class="w-6 h-6">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                        </svg>
                    </div>
                    <p class="font-black uppercase tracking-widest text-xs mb-6 text-green-800"><?php echo $success_msg; ?></p>
                    <a href="../Admin_Side/admin_dashboard.php?tab=drivers" class="block w-full bg-green-600 hover:bg-green-700 text-white font-black text-[10px] tracking-widest uppercase py-3.5 rounded-xl transition-all shadow-md active:scale-95">Back to Dashboard</a>
                </div>
            <?php else: ?>

                <form method="POST" action="" class="space-y-4">

                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5">Driver Name <span class="text-orange-500">*</span></label>
                        <div class="grid grid-cols-2 gap-2 mb-2">
                            <div>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4 text-slate-400">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                                        </svg>
                                    </div>
                                    <input type="text" name="name_last" required placeholder="Last Name" class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-3 text-sm text-slate-900 font-medium focus:bg-white focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all placeholder:text-slate-300">
                                </div>
                                <span class="block text-[9px] text-slate-400 mt-1 pl-1 uppercase tracking-wider">Last Name</span>
                            </div>
                            <div>
                                <div class="relative">
                                    <input type="text" name="name_first" required placeholder="First Name" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm text-slate-900 font-medium focus:bg-white focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all placeholder:text-slate-300">
                                </div>
                                <span class="block text-[9px] text-slate-400 mt-1 pl-1 uppercase tracking-wider">First Name</span>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div class="relative">
                                <input type="text" name="name_mi" placeholder="M.I." maxlength="3" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm text-slate-900 font-medium focus:bg-white focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all placeholder:text-slate-300 uppercase">
                                <span class="block text-[9px] text-slate-400 mt-1 pl-1 uppercase tracking-wider">Middle Initial <span class="normal-case">(optional)</span></span>
                            </div>
                            <div class="relative">
                                <select name="name_suffix" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm text-slate-900 font-medium focus:bg-white focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all">
                                    <option value="">None</option>
                                    <option value="Jr.">Jr.</option>
                                    <option value="Sr.">Sr.</option>
                                    <option value="II">II</option>
                                    <option value="III">III</option>
                                    <option value="IV">IV</option>
                                </select>
                                <span class="block text-[9px] text-slate-400 mt-1 pl-1 uppercase tracking-wider">Suffix <span class="normal-case">(optional)</span></span>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5">Contact Number <span class="text-orange-500">*</span></label>
                        <div class="flex items-center border border-slate-200 rounded-xl overflow-hidden bg-slate-50 focus-within:bg-white focus-within:border-orange-500 focus-within:ring-2 focus-within:ring-orange-500/20 transition-all">
                            <span class="pl-3.5 pr-2 py-3 text-slate-400 font-mono text-sm shrink-0 border-r border-slate-200 bg-slate-100 select-none">+63</span>
                            <input type="tel" name="contactNo" id="contactNo" required maxlength="10" pattern="[0-9]{10}" placeholder="9xxxxxxxxx" class="w-full bg-transparent px-3 py-3 text-sm text-slate-900 font-medium focus:outline-none placeholder:text-slate-300">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5">Jeep Name <span class="text-orange-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4 text-slate-400">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12" />
                                    </svg>
                                </div>
                                <input type="text" name="jeepName" required placeholder="e.g. Sweet Princess" class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-3 text-sm text-slate-900 font-medium focus:bg-white focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all placeholder:text-slate-300">
                            </div>
                        </div>

                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5">Plate No. <span class="text-orange-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4 text-slate-400">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6z" />
                                    </svg>
                                </div>
                                <input type="text" name="plateNo" required placeholder="ABC 1234" class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-3 text-sm text-slate-900 font-medium focus:bg-white focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all placeholder:text-slate-300 uppercase">
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5">Description <span class="text-orange-500">*</span></label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4 text-slate-400">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m6.75 12H9m1.5-12H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                                </svg>
                            </div>
                            <input type="text" name="description" required placeholder="Color / Unique Mark" class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-3 text-sm text-slate-900 font-medium focus:bg-white focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all placeholder:text-slate-300">
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5">Assigned Route <span class="text-orange-500">*</span></label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4 text-slate-400">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                                </svg>
                            </div>
                            <select name="route" required class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-10 py-3 text-sm text-slate-900 font-medium focus:bg-white focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all cursor-pointer">
                                <option value="" disabled selected>Select Route</option>
                                <option value="San Jose to Guinsang-an">San Jose to Guinsang-an</option>
                                <option value="San Jose to Dao">San Jose to Dao</option>
                                <option value="San Jose to Anini-y">San Jose to Anini-y</option>
                                <option value="San Jose to Lindero">San Jose to Lindero</option>
                            </select>
                            <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-5 h-5 text-slate-400">
                                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5">Create Password <span class="text-orange-500">*</span></label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4 text-slate-400">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                                </svg>
                            </div>
                            <input type="password" id="password" name="password" required placeholder="••••••••" class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-12 py-3 text-sm text-slate-900 font-medium focus:bg-white focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all placeholder:text-slate-300 tracking-widest">
                            <button type="button" onclick="togglePassword()" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600 focus:outline-none">
                                <svg id="eye-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="pt-4">
                        <button type="submit" onclick="if(navigator.vibrate) navigator.vibrate(50);" class="w-full bg-slate-900 hover:bg-black text-white font-black tracking-widest uppercase text-xs py-4 rounded-xl transition-all shadow-lg active:scale-[0.98] flex items-center justify-center gap-2">
                            Create Driver Account
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-4 h-4">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                            </svg>
                        </button>
                    </div>

                </form>
            <?php endif; ?>
        </div>
    </div>



</body>
</html>