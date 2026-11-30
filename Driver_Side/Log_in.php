<?php
session_start();
require("driverdb.php"); 
/** @var mysqli $conn */

$error_message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $input_jeepname = filter_input(INPUT_POST, "jeepName", FILTER_SANITIZE_SPECIAL_CHARS);
    // Grab the raw password directly without sanitizing, as sanitization might strip valid special characters
    $input_password = $_POST["password"] ?? '';

    if (empty($input_jeepname) || empty($input_password)) {
        $error_message = "Please enter both Jeep Name and Password.";
    } else {
        if (isset($conn) && $conn) {
            // 1. Search only by Jeep Name
            $sql = "SELECT * FROM driver WHERE jeepName = ?";
            $stmt = mysqli_prepare($conn, $sql);
            
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "s", $input_jeepname);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);

                // 2. Check if the Jeep Name exists
                if (mysqli_num_rows($result) > 0) {
                    $user = mysqli_fetch_assoc($result);
                    
                    // 3. Verify the entered password against the hashed password
                    if (password_verify($input_password, $user['password'])) {
                        // Password matches! Set session variables
                        $_SESSION['logged_in_driver'] = $user['driver'];
                        $_SESSION['logged_in_jeep'] = $user['jeepName']; 
                        $_SESSION['jeepID'] = $user['jeepID']; 
                        header("Location: driver_dashboard.php"); 
                        exit();
                    } else {
                        // Password did not match
                        $error_message = "Invalid Jeep Name or Password.";
                    }
                } else {
                    // Jeep Name not found
                    $error_message = "Invalid Jeep Name or Password.";
                }
                mysqli_stmt_close($stmt);
            } else {
                $error_message = "SQL Error: " . mysqli_error($conn);
            }
        } else {
            $error_message = "Database connection error.";
        }
    }
}
if (isset($conn) && $conn) { mysqli_close($conn); }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>PilaDrive | Driver Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;800;900&display=swap" rel="stylesheet">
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
        /* Fix for high-input accessibility on mobile */
        input, button {
            min-height: 48px;
        }
    </style>
</head>
<body class="antialiased min-h-screen flex flex-col">

    <div class="bg-pattern h-[25vh] md:h-[30vh] w-full flex flex-col items-center justify-center px-6 text-center shrink-0">
        <a href="index.php" class="bg-white/10 backdrop-blur-md p-3 px-6 rounded-2xl mb-4 border border-white/10 shadow-2xl active:scale-95 transition-transform">
            <h1 class="text-2xl md:text-3xl font-black text-white tracking-tighter uppercase italic">
                Pila<span class="text-orange-500">Drive</span>
            </h1>
        </a>
        <p class="text-slate-400 font-bold uppercase tracking-[0.3em] text-[9px] md:text-[10px]">Driver Access Portal</p>
    </div>

    <div class="flex-grow flex items-start justify-center px-4 -mt-10 pb-12">
        <div class="bg-white w-full max-w-md p-6 md:p-10 rounded-[2rem] md:rounded-[2.5rem] shadow-2xl border border-slate-100">
            
            <div class="flex flex-col items-center mb-6 md:mb-8">
                <div class="w-14 h-14 md:w-16 md:h-16 bg-blue-50 text-blue-600 rounded-2xl md:rounded-3xl flex items-center justify-center mb-4 shadow-inner">
                    <svg viewBox="0 0 24 24" fill="currentColor" class="w-8 h-8 md:w-10 md:h-10" xmlns="http://www.w3.org/2000/svg">
                        <path d="M21 11.5L20.5 7.5H19.5L19 6C19 5.44772 18.5523 5 18 5H6C5.44772 5 5 5.44772 5 6L4.5 7.5H3.5L3 11.5V17C3 17.5523 3.44772 18 4 18H5C5 19.1046 5.89543 20 7 20C8.10457 20 9 19.1046 9 18H15C15 19.1046 15.8954 20 17 20C18.1046 20 19 19.1046 19 18H20C20.5523 18 21 17.5523 21 17V11.5ZM6.4 6.5H17.6L18 7.5H6L6.4 6.5ZM4.5 13H19.5V16.5H4.5V13ZM7 19C6.44772 19 6 18.5523 6 18H8C8 18.5523 7.55228 19 7 19ZM17 19C16.4477 19 16 18.5523 16 18H18C18 18.5523 17.5523 19 17 19Z" />
                    </svg>
                </div>
                <h2 class="text-lg md:text-xl font-black text-slate-900 uppercase italic">Welcome Back</h2>
                <p class="text-slate-400 text-[10px] md:text-[11px] font-bold uppercase tracking-widest mt-1 text-center">Log in to your Jeep account</p>
            </div>

            <?php if(!empty($error_message)): ?>
                <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 text-red-700 text-[10px] font-bold rounded-r-xl uppercase tracking-wider">
                    <?php echo $error_message; ?>
                </div>
            <?php endif; ?>

            <form action="" method="POST" class="space-y-4 md:space-y-5">
                <div class="space-y-2">
                    <label for="jeepName" class="block text-[10px] font-black text-slate-400 uppercase tracking-widest ml-1">Jeep Name</label>
                    <input type="text" id="jeepName" name="jeepName" placeholder="Enter Jeep Name" required
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl md:rounded-2xl px-5 py-3.5 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all appearance-none">
                </div>

                <div class="space-y-2">
                    <label for="password" class="block text-[10px] font-black text-slate-400 uppercase tracking-widest ml-1">Password</label>
                    <input type="password" id="password" name="password" placeholder="••••••••" required
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl md:rounded-2xl px-5 py-3.5 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all appearance-none">
                </div>

                <button type="submit" class="w-full bg-slate-900 hover:bg-blue-600 text-white font-black uppercase tracking-widest py-4 rounded-xl md:rounded-2xl transition-all shadow-lg active:scale-[0.98] text-xs mt-2">
                    Log In
                </button>
            </form>

            <div class="mt-8 pt-6 border-t border-slate-50 text-center space-y-4">
                <a href="../Landing/landing.php" class="inline-block text-[10px] font-black text-slate-300 uppercase tracking-widest hover:text-orange-500 transition-colors py-2 px-4">
                    ← Back to selection
                </a>
            </div>
        </div>
    </div>

    <div class="mt-auto py-4 md:py-6 text-center">
        <p class="text-[8px] md:text-[9px] font-bold text-slate-400 uppercase tracking-[0.4em]">
            Robinsons Terminal &copy; 2026
        </p>
    </div>

</body>
</html>