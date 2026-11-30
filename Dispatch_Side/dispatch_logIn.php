<?php
session_start();

// Connect to your database
require_once("driverdb.php"); 
/** @var mysqli $conn */

$error_msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!empty($username) && !empty($password)) {
        // Look up the dispatcher by username - ADDED 'type' TO THE SELECT QUERY!
        $stmt = $conn->prepare("SELECT dispatcherID, full_name, assigned_route, password, type FROM dispatcher WHERE username = ? LIMIT 1");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            
            // Check password using password_verify against the hashed database value
            if (password_verify($password, $row['password'])) {
                // Login successful! Save data to session
                $_SESSION['dispatcherID'] = $row['dispatcherID'];
                $_SESSION['dispatcher_name'] = $row['full_name'];
                $_SESSION['dispatcher_route'] = $row['assigned_route'];
                
                // CRITICAL ADDITION: Save the dispatcher type (Rob or Direct)
                $_SESSION['dispatcher_type'] = $row['type'] ?? 'Rob'; // Fallback to 'Rob' if empty
                
                // Send them to the dashboard
                header("Location: dispatch_dashboard.php");
                exit;
            } else {
                // Invalid password
                $error_msg = "Incorrect username or password.";
            }
        } else {
            // Username not found
            $error_msg = "Incorrect username or password.";
        }
    } else {
        $error_msg = "Please fill in all fields.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>PilaDrive | Dispatcher Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;800;900&display=swap" rel="stylesheet">
    <style>
        body { 
            font-family: 'Poppins', sans-serif; 
            background-color: #F8FAFC; 
            /* Smooth scrolling for mobile */
            scroll-behavior: smooth;
            -webkit-tap-highlight-color: transparent;
        }
        .bg-pattern {
            background-color: #0F172A;
            background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%231e293b' fill-opacity='0.4'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }
        /* Fix for mobile Safari height issues */
        .min-h-screen-ios {
            min-height: -webkit-fill-available;
        }
    </style>
</head>
<body class="antialiased min-h-screen flex flex-col min-h-screen-ios">

    <div class="bg-pattern h-[25vh] md:h-[30vh] w-full flex flex-col items-center justify-center px-6 text-center shrink-0">
        <a href="index.php" class="bg-white/10 backdrop-blur-md p-3 px-6 rounded-2xl mb-4 border border-white/10 shadow-2xl active:scale-95 transition-transform">
            <h1 class="text-2xl md:text-3xl font-black text-white tracking-tighter uppercase italic">
                Pila<span class="text-orange-500">Drive</span>
            </h1>
        </a>
        <p class="text-slate-400 font-bold uppercase tracking-[0.3em] text-[9px] md:text-[10px]">Dispatcher Management Access</p>
    </div>

    <div class="flex-grow flex items-start justify-center px-4 -mt-10 pb-12">
        <div class="bg-white w-full max-w-md p-6 md:p-10 rounded-[2rem] md:rounded-[2.5rem] shadow-2xl border border-slate-100">
            
            <div class="flex flex-col items-center mb-6 md:mb-8">
                <div class="w-14 h-14 md:w-16 md:h-16 bg-orange-50 text-orange-500 rounded-2xl md:rounded-3xl flex items-center justify-center mb-4 shadow-inner">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-8 h-8 md:w-10 md:h-10">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25a2.25 2.25 0 01-2.25 2.25h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25h-2.25a2.25 2.25 0 01-2.25-2.25v-2.25z" />
                    </svg>
                </div>
                <h2 class="text-lg md:text-xl font-black text-slate-900 uppercase italic">Welcome Back</h2>
                <p class="text-slate-400 text-[10px] font-bold uppercase tracking-widest mt-1">Log In to Your Dispatcher Account</p>
            </div>

            <?php if(!empty($error_msg)): ?>
                <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 text-red-700 text-[10px] font-bold rounded-r-xl uppercase tracking-wider">
                    <?php echo $error_msg; ?>
                </div>
            <?php endif; ?>

            <form action="" method="POST" class="space-y-4 md:space-y-5">
                <div class="space-y-2">
                    <label for="username" class="block text-[10px] font-black text-slate-400 uppercase tracking-widest ml-1">Username</label>
                    <input type="text" id="username" name="username" placeholder="e.g. admin_juan" required
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl md:rounded-2xl px-5 py-4 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition-all appearance-none">
                </div>

                <div class="space-y-2">
                    <label for="password" class="block text-[10px] font-black text-slate-400 uppercase tracking-widest ml-1">Password</label>
                    <input type="password" id="password" name="password" placeholder="••••••••" required
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl md:rounded-2xl px-5 py-4 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition-all appearance-none">
                </div>

                <button type="submit" class="w-full bg-slate-900 hover:bg-orange-500 text-white font-black uppercase tracking-widest py-4 rounded-xl md:rounded-2xl transition-all shadow-lg active:scale-[0.98] text-xs mt-2">
                    Log In
                </button>
            </form>

            <div class="mt-6 md:mt-8 pt-6 border-t border-slate-50 text-center">
                <a href="../Landing/landing.php" class="inline-block text-[10px] font-black text-slate-300 uppercase tracking-widest hover:text-orange-500 transition-colors py-2 px-4">
                    ← Back to selection
                </a>
            </div>
        </div>
    </div>

    <div class="mt-auto py-4 md:py-6 text-center">
        <p class="text-[8px] md:text-[9px] font-bold text-slate-400 uppercase tracking-[0.4em]">
            Developed for Robinsons Terminal &copy; 2026
        </p>
    </div>

</body>
</html>