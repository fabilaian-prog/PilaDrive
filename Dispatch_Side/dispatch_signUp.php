<?php
session_start();

// Connect to your database
require_once("driverdb.php");
/** @var mysqli $conn */

$success_msg = "";
$error_msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Assemble full name from parts: Last, First M.I. Suffix
    $name_last   = trim($_POST['name_last'] ?? '');
    $name_first  = trim($_POST['name_first'] ?? '');
    $name_mi     = trim($_POST['name_mi'] ?? '');
    $name_suffix = trim($_POST['name_suffix'] ?? '');
    $full_name   = $name_last . ', ' . $name_first;
    if ($name_mi !== '')     $full_name .= ' ' . rtrim($name_mi, '.') . '.';
    if ($name_suffix !== '') $full_name .= ' ' . $name_suffix;
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $assigned_route = trim($_POST['assigned_route'] ?? '');
    $contact_no = trim($_POST['contact_no'] ?? '');
    // Normalize: user types 9xxxxxxxxx (10 digits) with +63 prefix shown in UI → store as 09xxxxxxxxx
    if (substr($contact_no, 0, 3) === '+63') { $contact_no = '0' . substr($contact_no, 3); }
    elseif (strlen($contact_no) === 10 && substr($contact_no, 0, 1) === '9') { $contact_no = '0' . $contact_no; }
    elseif (substr($contact_no, 0, 2) === '63' && strlen($contact_no) === 12) { $contact_no = '0' . substr($contact_no, 2); }

    if (!empty($name_last) && !empty($name_first) && !empty($username) && !empty($password) && !empty($assigned_route)) {

        // 1. Check if username already exists
        $check_stmt = $conn->prepare("SELECT dispatcherID FROM dispatcher WHERE username = ?");
        $check_stmt->bind_param("s", $username);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {
            $error_msg = "That username is already taken. Please choose another one.";
        } else {
            // Hash the password securely
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // 2. Insert the new dispatcher into the database
            $insert_stmt = $conn->prepare("INSERT INTO dispatcher (username, password, full_name, assigned_route, contact_no) VALUES (?, ?, ?, ?, ?)");
            // Bind the $hashed_password instead of the raw $password
            $insert_stmt->bind_param("sssss", $username, $hashed_password, $full_name, $assigned_route, $contact_no);

            if ($insert_stmt->execute()) {
                $success_msg = "Account created successfully! They can now log in.";
            } else {
                $error_msg = "Error creating account: " . $conn->error;
            }
        }
    } else {
        $error_msg = "Please fill in all required fields.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>PilaDrive | Dispatcher Registration</title>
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

<body class="antialiased pb-10">

    <div class="bg-pattern pt-8 pb-14 w-full flex flex-col px-6 shrink-0 relative overflow-hidden">
        <div class="max-w-md mx-auto w-full">
            <div class="flex items-center justify-between w-full mb-4">
                <a href="../Admin_Side/admin_dashboard.php" class="w-10 h-10 bg-white/10 backdrop-blur-md flex items-center justify-center rounded-xl text-white active:scale-90 transition-all border border-white/10">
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
                <h2 class="text-white font-black text-2xl uppercase italic tracking-tight">New Dispatcher</h2>
                <p class="text-slate-400 text-[10px] font-bold uppercase tracking-widest mt-1">Admin Portal</p>
            </div>
        </div>
    </div>

    <div class="max-w-md mx-auto px-4 -mt-6 relative z-20 w-full">
        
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
                    <a href="../Admin_Side/admin_dashboard.php?tab=dispatchers" class="block w-full bg-green-600 hover:bg-green-700 text-white font-black text-[10px] tracking-widest uppercase py-3.5 rounded-xl transition-all shadow-md active:scale-95">Back to Dashboard</a>
                </div>
            <?php else: ?>

                <form method="POST" action="" class="space-y-4">

                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5">Full Name <span class="text-orange-500">*</span></label>
                        <div class="grid grid-cols-2 gap-2 mb-2">
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4 text-slate-400">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                                    </svg>
                                </div>
                                <input type="text" name="name_last" required placeholder="Last Name" class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-3 text-sm text-slate-900 font-medium focus:bg-white focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all placeholder:text-slate-300">
                                <span class="block text-[9px] text-slate-400 mt-1 pl-1 uppercase tracking-wider">Last Name</span>
                            </div>
                            <div class="relative">
                                <input type="text" name="name_first" required placeholder="First Name" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm text-slate-900 font-medium focus:bg-white focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all placeholder:text-slate-300">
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
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5">Username <span class="text-orange-500">*</span></label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4 text-slate-400">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 9h3.75M15 12h3.75M15 15h3.75M4.5 19.5h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5zm6-10.125a1.875 1.875 0 11-3.75 0 1.875 1.875 0 013.75 0zm1.294 6.336a6.721 6.721 0 01-3.17.789 6.721 6.721 0 01-3.168-.789 3.376 3.376 0 016.338 0z" />
                                </svg>
                            </div>
                            <input type="text" name="username" required placeholder="juandc" class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-3 text-sm text-slate-900 font-medium focus:bg-white focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all placeholder:text-slate-300">
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5">Password <span class="text-orange-500">*</span></label>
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

                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5">Assigned Route <span class="text-orange-500">*</span></label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4 text-slate-400">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 6.75V15m6-6v8.25m.503 3.498l4.875-2.437c.381-.19.622-.58.622-1.006V4.82c0-.836-.88-1.38-1.628-1.006l-3.869 1.934c-.317.159-.69.159-1.006 0L9.503 3.252a1.125 1.125 0 00-1.006 0L3.622 5.689C3.24 5.88 3 6.27 3 6.695V19.18c0 .836.88 1.38 1.628 1.006l3.869-1.934c.317-.159.69-.159 1.006 0l4.994 2.497c.317.158.69.158 1.006 0z" />
                                </svg>
                            </div>
                            <select name="assigned_route" required class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-10 py-3 text-sm text-slate-900 font-medium focus:bg-white focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-all cursor-pointer">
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
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5">Contact Number</label>
                        <div class="flex items-center border border-slate-200 rounded-xl overflow-hidden bg-slate-50 focus-within:bg-white focus-within:border-orange-500 focus-within:ring-2 focus-within:ring-orange-500/20 transition-all">
                            <span class="pl-3.5 pr-2 py-3 text-slate-400 font-mono text-sm shrink-0 border-r border-slate-200 bg-slate-100 select-none">+63</span>
                            <input type="tel" name="contact_no" id="contact_no" maxlength="10" pattern="[0-9]{10}" placeholder="9xxxxxxxxx" class="w-full bg-transparent px-3 py-3 text-sm text-slate-900 font-medium focus:outline-none placeholder:text-slate-300">
                        </div>
                    </div>

                    <div class="pt-4">
                        <button type="submit" onclick="if(navigator.vibrate) navigator.vibrate(50);" class="w-full bg-slate-900 hover:bg-black text-white font-black tracking-widest uppercase text-xs py-4 rounded-xl transition-all shadow-lg active:scale-[0.98] flex items-center justify-center gap-2">
                            Create Dispatcher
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