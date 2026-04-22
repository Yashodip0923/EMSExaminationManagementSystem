<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Maintenance | Exam Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        body { 
            font-family: 'Nunito', sans-serif; 
            background-color: #f8fafc;
            color: #1e293b;
            overflow: hidden;
            margin: 0;
            padding: 0;
        }

        /* Soft light ambient glow */
        .ambient-glow {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 80vw;
            height: 80vw;
            background: radial-gradient(circle, rgba(99,102,241,0.05) 0%, rgba(248,250,252,0) 70%);
            z-index: -1;
            pointer-events: none;
        }

        /* Glassmorphism panel for light theme */
        .glass-panel {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.4);
            box-shadow: 0 20px 40px -10px rgba(0, 0, 0, 0.05), inset 0 0 0 1px rgba(255,255,255,0.5);
        }
        
        .pulse-slow {
            animation: pulse 4s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }

        .countdown-box {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.02), 0 2px 4px -1px rgba(0, 0, 0, 0.02);
            position: relative;
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center relative selection:bg-indigo-100 selection:text-indigo-900">
    
    <div class="ambient-glow"></div>
    
    <!-- Background grid - Light theme -->
    <div class="fixed inset-0" style="background-image: linear-gradient(#e2e8f0 1px, transparent 1px), linear-gradient(90deg, #e2e8f0 1px, transparent 1px); background-size: 50px 50px; z-index: -2; opacity: 0.4;"></div>

    <div class="w-full max-w-5xl px-6 relative z-10 flex flex-col items-center">
        
        <div class="glass-panel rounded-[2.5rem] p-10 md:p-16 w-full relative overflow-hidden text-center">

            <!-- Icon -->
            <div class="inline-flex items-center justify-center w-24 h-24 rounded-full bg-indigo-50 border border-indigo-100 mb-8 pulse-slow shadow-sm">
                <svg class="w-10 h-10 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                </svg>
            </div>

            <h1 class="text-4xl md:text-7xl font-light tracking-tight mb-6 text-slate-800">
                System <span class="text-indigo-600 font-medium">Maintenance</span>
            </h1>
            
            <p class="text-lg md:text-xl text-slate-500 max-w-2xl mx-auto leading-relaxed mb-12 font-normal">
                The institutional governance core is currently offline for a scheduled architectural expansion. Access will be temporarily restricted while we deploy enhancements.
            </p>

            @if($until)
                <div class="pt-8 border-t border-slate-200/60 inline-block w-full max-w-3xl">
                    <span class="block text-[11px] font-medium uppercase tracking-[0.25em] text-indigo-500 mb-6">Estimated Time to Restoration</span>
                    
                    <div x-data="countdown('{{ \Carbon\Carbon::parse($until)->toIso8601String() }}')" x-init="init()" class="grid grid-cols-4 gap-4 md:gap-8">
                        
                        <div class="countdown-box rounded-2xl p-4 flex flex-col items-center justify-center overflow-hidden group hover:border-indigo-300 hover:shadow-md transition-all">
                            <span class="text-4xl md:text-6xl font-light text-slate-800 mb-1" x-text="days">00</span>
                            <span class="text-[10px] md:text-xs font-medium uppercase tracking-[0.2em] text-slate-400">Days</span>
                        </div>

                        <div class="countdown-box rounded-2xl p-4 flex flex-col items-center justify-center overflow-hidden group hover:border-indigo-300 hover:shadow-md transition-all">
                            <span class="text-4xl md:text-6xl font-light text-slate-800 mb-1" x-text="hours">00</span>
                            <span class="text-[10px] md:text-xs font-medium uppercase tracking-[0.2em] text-slate-400">Hours</span>
                        </div>

                        <div class="countdown-box rounded-2xl p-4 flex flex-col items-center justify-center overflow-hidden group hover:border-indigo-300 hover:shadow-md transition-all">
                            <span class="text-4xl md:text-6xl font-light text-slate-800 mb-1" x-text="minutes">00</span>
                            <span class="text-[10px] md:text-xs font-medium uppercase tracking-[0.2em] text-slate-400">Mins</span>
                        </div>

                        <div class="countdown-box rounded-2xl p-4 flex flex-col items-center justify-center overflow-hidden group border-indigo-100 hover:border-indigo-300 hover:shadow-md transition-all bg-indigo-50/50">
                            <span class="text-4xl md:text-6xl font-light text-indigo-600 mb-1" x-text="seconds">00</span>
                            <span class="text-[10px] md:text-xs font-medium uppercase tracking-[0.2em] text-indigo-400">Secs</span>
                        </div>

                    </div>
                </div>
            @else
                <div class="inline-flex items-center gap-3 px-8 py-4 rounded-full bg-white border border-slate-200 shadow-sm">
                    <span class="w-2.5 h-2.5 rounded-full bg-indigo-500 animate-pulse"></span>
                    <span class="text-xs font-medium uppercase tracking-[0.2em] text-slate-600">Indefinite Override Active</span>
                </div>
            @endif
        </div>

        <!-- Footer signature -->
        <div class="mt-12 text-center text-xs text-slate-400 uppercase tracking-widest font-medium flex items-center gap-4">
            <span class="w-12 h-[2px] bg-slate-200"></span>
            Exam Management System Core
            <span class="w-12 h-[2px] bg-slate-200"></span>
        </div>
    </div>

    <!-- Alpine.js script to run the countdown logic entirely on the client without livewire -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script>
        function countdown(targetDate) {
            return {
                target: new Date(targetDate).getTime(),
                days: '00', hours: '00', minutes: '00', seconds: '00',
                init() {
                    this.update();
                    setInterval(() => this.update(), 1000);
                },
                update() {
                    const now = new Date().getTime();
                    const diff = this.target - now;
                    
                    // IF The countdown finishes, completely refresh the frontend to escape maintenance trap
                    if (diff <= 0) {
                        window.location.reload(true);
                        return;
                    }
                    
                    this.days = String(Math.floor(diff / (1000 * 60 * 60 * 24))).padStart(2, '0');
                    this.hours = String(Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60))).padStart(2, '0');
                    this.minutes = String(Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60))).padStart(2, '0');
                    this.seconds = String(Math.floor((diff % (1000 * 60)) / 1000)).padStart(2, '0');
                }
            }
        }
    </script>
</body>
</html>
