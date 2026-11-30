<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
  <title>PilaDrive | Select Destination</title>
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
  </style>
</head>
<body class="antialiased pb-6">

    <div class="bg-pattern pt-8 pb-14 w-full flex flex-col px-4 shrink-0 relative overflow-hidden rounded-b-[1.5rem] shadow-md">
        <div class="max-w-md mx-auto w-full text-center">
            
            <div class="inline-block bg-white/10 backdrop-blur-md px-4 py-1.5 rounded-lg border border-white/10 mb-4 shadow-sm">
                <h1 class="text-xl font-black text-white tracking-tighter uppercase italic leading-none">
                    Pila<span class="text-orange-500">Drive</span>
                </h1>
            </div>

            <h2 class="text-white text-2xl font-black uppercase tracking-tight leading-none">Where to?</h2>
            
            <div class="inline-flex items-center gap-1.5 mt-2.5 bg-slate-800/60 border border-white/5 px-2.5 py-1 rounded text-center">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-3 h-3 text-orange-500"><path fill-rule="evenodd" d="M11.54 22.351l.07.04.028.016a.76.76 0 00.723 0l.028-.015.071-.041a16.975 16.975 0 001.144-.742 19.58 19.58 0 002.683-2.282c1.944-1.99 3.963-4.98 3.963-8.827a8.25 8.25 0 00-16.5 0c0 3.846 2.02 6.837 3.963 8.827a19.58 19.58 0 002.682 2.282 16.975 16.975 0 001.145.742zM12 13.5a3 3 0 100-6 3 3 0 000 6z" clip-rule="evenodd" /></svg>
                <p class="text-slate-300 font-bold uppercase tracking-widest text-[9px]">Origin: Robinsons Antique</p>
            </div>
        </div>
    </div>

    <div class="max-w-md mx-auto px-4 -mt-8 relative z-20">
        
        <div class="space-y-3">
            
            <a href="passenger.php?route=guinsang-an" onclick="if(navigator.vibrate) navigator.vibrate(50);" class="flex items-center p-3.5 bg-white rounded-xl border border-slate-100 shadow-lg hover:border-orange-300 hover:shadow-orange-500/10 active:scale-[0.98] transition-all group">
                <div class="w-12 h-12 bg-slate-900 text-white rounded-xl flex items-center justify-center group-hover:bg-orange-500 transition-colors shadow-sm shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-5 h-5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 6.75V15m6-6v8.25m.503 3.498l4.875-2.437c.381-.19.622-.58.622-1.006V4.82c0-.836-.88-1.38-1.628-1.006l-3.869 1.934c-.317.159-.69.159-1.006 0L9.503 3.252a1.125 1.125 0 00-1.006 0L3.622 5.689C3.24 5.88 3 6.27 3 6.695V19.18c0 .836.88 1.38 1.628 1.006l3.869-1.934c.317-.159.69-.159 1.006 0l4.994 2.497c.317.158.69.158 1.006 0z" /></svg>
                </div>
                <div class="ml-3 flex-1 min-w-0">
                    <h3 class="text-base font-black uppercase text-slate-900 leading-tight truncate group-hover:text-orange-600 transition-colors">Guinsang-an</h3>
                    <div class="mt-0.5 text-[10px] text-slate-500 font-medium">~7.5 km • 12–15 mins</div>
                </div>
                <div class="text-slate-300 group-hover:text-orange-500 group-hover:translate-x-1 transition-all pl-2">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-6 h-6"><path fill-rule="evenodd" d="M16.28 11.47a.75.75 0 010 1.06l-7.5 7.5a.75.75 0 01-1.06-1.06L14.69 12 7.72 5.03a.75.75 0 011.06-1.06l7.5 7.5z" clip-rule="evenodd" /></svg>
                </div>
            </a>

            <a href="passenger.php?route=dao" onclick="if(navigator.vibrate) navigator.vibrate(50);" class="flex items-center p-3.5 bg-white rounded-xl border border-slate-100 shadow-lg hover:border-orange-300 hover:shadow-orange-500/10 active:scale-[0.98] transition-all group">
                <div class="w-12 h-12 bg-slate-900 text-white rounded-xl flex items-center justify-center group-hover:bg-orange-500 transition-colors shadow-sm shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-5 h-5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 6.75V15m6-6v8.25m.503 3.498l4.875-2.437c.381-.19.622-.58.622-1.006V4.82c0-.836-.88-1.38-1.628-1.006l-3.869 1.934c-.317.159-.69.159-1.006 0L9.503 3.252a1.125 1.125 0 00-1.006 0L3.622 5.689C3.24 5.88 3 6.27 3 6.695V19.18c0 .836.88 1.38 1.628 1.006l3.869-1.934c.317-.159.69-.159 1.006 0l4.994 2.497c.317.158.69.158 1.006 0z" /></svg>
                </div>
                <div class="ml-3 flex-1 min-w-0">
                    <h3 class="text-base font-black uppercase text-slate-900 leading-tight truncate group-hover:text-orange-600 transition-colors">Dao</h3>
                    <div class="mt-0.5 text-[10px] text-slate-500 font-medium">~22 km • 30–35 mins</div>
                </div>
                <div class="text-slate-300 group-hover:text-orange-500 group-hover:translate-x-1 transition-all pl-2">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-6 h-6"><path fill-rule="evenodd" d="M16.28 11.47a.75.75 0 010 1.06l-7.5 7.5a.75.75 0 01-1.06-1.06L14.69 12 7.72 5.03a.75.75 0 011.06-1.06l7.5 7.5z" clip-rule="evenodd" /></svg>
                </div>
            </a>

            <a href="passenger.php?route=anini-y" onclick="if(navigator.vibrate) navigator.vibrate(50);" class="flex items-center p-3.5 bg-white rounded-xl border border-slate-100 shadow-lg hover:border-orange-300 hover:shadow-orange-500/10 active:scale-[0.98] transition-all group">
                <div class="w-12 h-12 bg-slate-900 text-white rounded-xl flex items-center justify-center group-hover:bg-orange-500 transition-colors shadow-sm shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-5 h-5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 6.75V15m6-6v8.25m.503 3.498l4.875-2.437c.381-.19.622-.58.622-1.006V4.82c0-.836-.88-1.38-1.628-1.006l-3.869 1.934c-.317.159-.69.159-1.006 0L9.503 3.252a1.125 1.125 0 00-1.006 0L3.622 5.689C3.24 5.88 3 6.27 3 6.695V19.18c0 .836.88 1.38 1.628 1.006l3.869-1.934c.317-.159.69-.159 1.006 0l4.994 2.497c.317.158.69.158 1.006 0z" /></svg>
                </div>
                <div class="ml-3 flex-1 min-w-0">
                    <h3 class="text-base font-black uppercase text-slate-900 leading-tight truncate group-hover:text-orange-600 transition-colors">Anini-y</h3>
                    <div class="mt-0.5 text-[10px] text-slate-500 font-medium">~35 km • 50–60 mins</div>
                </div>
                <div class="text-slate-300 group-hover:text-orange-500 group-hover:translate-x-1 transition-all pl-2">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-6 h-6"><path fill-rule="evenodd" d="M16.28 11.47a.75.75 0 010 1.06l-7.5 7.5a.75.75 0 01-1.06-1.06L14.69 12 7.72 5.03a.75.75 0 011.06-1.06l7.5 7.5z" clip-rule="evenodd" /></svg>
                </div>
            </a>

            <a href="passenger.php?route=lindero" onclick="if(navigator.vibrate) navigator.vibrate(50);" class="flex items-center p-3.5 bg-white rounded-xl border border-slate-100 shadow-lg hover:border-orange-300 hover:shadow-orange-500/10 active:scale-[0.98] transition-all group">
                <div class="w-12 h-12 bg-slate-900 text-white rounded-xl flex items-center justify-center group-hover:bg-orange-500 transition-colors shadow-sm shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-5 h-5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 6.75V15m6-6v8.25m.503 3.498l4.875-2.437c.381-.19.622-.58.622-1.006V4.82c0-.836-.88-1.38-1.628-1.006l-3.869 1.934c-.317.159-.69.159-1.006 0L9.503 3.252a1.125 1.125 0 00-1.006 0L3.622 5.689C3.24 5.88 3 6.27 3 6.695V19.18c0 .836.88 1.38 1.628 1.006l3.869-1.934c.317-.159.69-.159 1.006 0l4.994 2.497c.317.158.69.158 1.006 0z" /></svg>
                </div>
                <div class="ml-3 flex-1 min-w-0">
                    <h3 class="text-base font-black uppercase text-slate-900 leading-tight truncate group-hover:text-orange-600 transition-colors">Lindero</h3>
                    <div class="mt-0.5 text-[10px] text-slate-500 font-medium">~30 km • 45–50 mins</div>
                </div>
                <div class="text-slate-300 group-hover:text-orange-500 group-hover:translate-x-1 transition-all pl-2">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-6 h-6"><path fill-rule="evenodd" d="M16.28 11.47a.75.75 0 010 1.06l-7.5 7.5a.75.75 0 01-1.06-1.06L14.69 12 7.72 5.03a.75.75 0 011.06-1.06l7.5 7.5z" clip-rule="evenodd" /></svg>
                </div>
            </a>

        </div>
        
        <div class="mt-8 text-center">
            <div class="inline-flex items-center justify-center gap-2 px-3 py-1 bg-slate-200/50 rounded-md border border-slate-200">
                <span class="w-1.5 h-1.5 rounded-full bg-green-500 animate-pulse"></span>
                <span class="text-[9px] font-bold uppercase tracking-widest text-slate-500">System Live</span>
            </div>
        </div>

    </div>

</body>
</html>