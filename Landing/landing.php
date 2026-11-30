<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>PilaDrive | Terminal Gateway</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        body { 
            font-family: 'Poppins', sans-serif; 
            background-color: #F8FAFC;
        }
        .action-card {
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .action-card:hover {
            transform: translateY(-8px);
        }
        .bg-pattern {
            background-color: #0F172A;
            background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%231e293b' fill-opacity='0.4'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }
    </style>
</head>
<body class="antialiased min-h-[100dvh] flex flex-col justify-between overflow-x-hidden">

    <div class="bg-pattern py-5 md:py-16 md:h-[30vh] w-full flex flex-col items-center justify-center px-4 text-center shrink-0">
        <div class="bg-white/10 backdrop-blur-md p-2 md:p-6 rounded-xl md:rounded-3xl mb-2 md:mb-6 border border-white/10 shadow-xl">
            <h1 class="text-2xl md:text-6xl font-black text-white tracking-tighter uppercase italic leading-none">
                Pila<span class="text-orange-500">Drive</span>
            </h1>
        </div>
        <p class="text-slate-400 font-bold uppercase tracking-[0.2em] md:tracking-[0.3em] text-[8px] md:text-xs">
            Southern-Bound PUJ Dispatch and queue management system
        </p>
    </div>

    <div class="flex-grow container mx-auto px-4 sm:px-6 relative z-10 flex flex-col justify-center mt-4 md:-mt-16 pb-4 md:pb-8">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6 max-w-5xl mx-auto w-full">
            
            <a href="../Dispatch_Side/dispatch_logIn.php" class="action-card group bg-white p-5 md:p-10 rounded-[1.5rem] md:rounded-[2.5rem] shadow-xl border border-slate-100 flex flex-col items-center text-center">
                <div class="w-14 h-14 md:w-20 md:h-20 bg-orange-50 text-orange-500 rounded-[1rem] md:rounded-[2rem] flex items-center justify-center mb-3 md:mb-6 group-hover:bg-orange-500 group-hover:text-white transition-all duration-300 shadow-inner">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-7 h-7 md:w-10 md:h-10">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25a2.25 2.25 0 01-2.25 2.25h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25h-2.25a2.25 2.25 0 01-2.25-2.25v-2.25z" />
                    </svg>
                </div>
                <h2 class="text-xl md:text-2xl font-black text-slate-900 mb-1 md:mb-3 uppercase tracking-tight">Dispatcher</h2>
                <p class="text-slate-500 text-xs md:text-sm font-medium leading-relaxed max-w-[240px]">
                    Manage Jeepney Slots, notify next drivers, and clear the queue.
                </p>
                <div class="mt-4 md:mt-8 px-6 py-2 md:py-3 bg-slate-900 text-white rounded-xl md:rounded-2xl text-[9px] md:text-[10px] font-black uppercase tracking-widest group-hover:bg-orange-500 transition-colors">
                    Dispatcher Login
                </div>
            </a>

            <a href="../Driver_Side/Log_in.php" class="action-card group bg-white p-5 md:p-10 rounded-[1.5rem] md:rounded-[2.5rem] shadow-xl border border-slate-100 flex flex-col items-center text-center">
                <div class="w-14 h-14 md:w-20 md:h-20 bg-blue-50 text-blue-600 rounded-[1rem] md:rounded-[2rem] flex items-center justify-center mb-3 md:mb-6 group-hover:bg-blue-600 group-hover:text-white transition-all duration-300 shadow-inner">
                    <svg viewBox="0 0 24 24" fill="currentColor" class="w-8 h-8 md:w-12 md:h-12" xmlns="http://www.w3.org/2000/svg">
                        <path d="M21 11.5L20.5 7.5H19.5L19 6C19 5.44772 18.5523 5 18 5H6C5.44772 5 5 5.44772 5 6L4.5 7.5H3.5L3 11.5V17C3 17.5523 3.44772 18 4 18H5C5 19.1046 5.89543 20 7 20C8.10457 20 9 19.1046 9 18H15C15 19.1046 15.8954 20 17 20C18.1046 20 19 19.1046 19 18H20C20.5523 18 21 17.5523 21 17V11.5ZM6.4 6.5H17.6L18 7.5H6L6.4 6.5ZM4.5 13H19.5V16.5H4.5V13ZM7 19C6.44772 19 6 18.5523 6 18H8C8 18.5523 7.55228 19 7 19ZM17 19C16.4477 19 16 18.5523 16 18H18C18 18.5523 17.5523 19 17 19Z" />
                        <rect x="7" y="9" width="3" height="2.5" rx="0.5" />
                        <rect x="11" y="9" width="2" height="2.5" rx="0.5" />
                        <rect x="14" y="9" width="3" height="2.5" rx="0.5" />
                    </svg>
                </div>
                <h2 class="text-xl md:text-2xl font-black text-slate-900 mb-1 md:mb-3 uppercase tracking-tight">Driver</h2>
                <p class="text-slate-500 text-xs md:text-sm font-medium leading-relaxed max-w-[240px]">
                    Check queue position, receive bay alerts, and view terminal status.
                </p>
                <div class="mt-4 md:mt-8 px-6 py-2 md:py-3 bg-slate-900 text-white rounded-xl md:rounded-2xl text-[9px] md:text-[10px] font-black uppercase tracking-widest group-hover:bg-blue-600 transition-colors">
                    Check My Position
                </div>
            </a>

        </div>
    </div>

    <div class="py-3 md:py-8 text-center shrink-0">
        <p class="text-[8px] md:text-[9px] font-bold text-slate-400 uppercase tracking-[0.4em]">
            Developed for Robinsons Terminal &copy; 2026
        </p>
    </div>

</body>
</html>