<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ludo - Play Real-Time Multiplayer Ludo Online</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#fff1f2',
                            500: '#e11d48',
                            600: '#e11d48',
                            700: '#be123c',
                            dark: '#0f172a',
                            card: '#1e293b'
                        }
                    },
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'sans-serif'],
                        heading: ['Outfit', 'sans-serif'],
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-slate-950 text-slate-100 font-sans antialiased selection:bg-rose-500 selection:text-white min-h-screen flex flex-col justify-between">

    <!-- Header / Navbar -->
    <header class="border-b border-slate-800/80 bg-slate-950/80 backdrop-blur sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-rose-600 via-amber-500 to-emerald-400 p-[2px] shadow-lg shadow-rose-500/20">
                    <div class="w-full h-full bg-slate-950 rounded-[10px] flex items-center justify-center font-heading font-extrabold text-xl text-rose-500">
                        🎲
                    </div>
                </div>
                <span class="font-heading font-extrabold text-2xl tracking-tight bg-gradient-to-r from-white via-slate-200 to-slate-400 bg-clip-text text-transparent">
                    Ludo
                </span>
            </div>

            <nav class="flex items-center gap-4 sm:gap-6">
                <a href="#features" class="text-sm font-medium text-slate-400 hover:text-white transition-colors hidden sm:block">Features</a>
                <a href="#how-it-works" class="text-sm font-medium text-slate-400 hover:text-white transition-colors hidden sm:block">How to Play</a>
                <a href="{{ route('admin.login') }}" class="text-xs font-medium text-slate-400 hover:text-rose-400 transition-colors border border-slate-800 hover:border-slate-700 px-3 py-1.5 rounded-lg">
                    Admin Portal
                </a>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-grow">

        <!-- Hero Section -->
        <section class="relative pt-12 pb-20 md:pt-24 md:pb-32 overflow-hidden">
            <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_top,_var(--tw-gradient-stops))] from-rose-900/20 via-slate-950 to-slate-950 pointer-events-none"></div>

            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 text-center">
                <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full border border-rose-500/20 bg-rose-500/10 text-rose-400 text-xs font-semibold tracking-wide uppercase mb-8">
                    ✨ Next-Gen Multiplayer Ludo Gaming
                </div>

                <h1 class="font-heading font-extrabold text-4xl sm:text-6xl lg:text-7xl tracking-tight text-white max-w-4xl mx-auto leading-[1.1]">
                    Roll the Dice. <br class="hidden sm:inline" />
                    <span class="bg-gradient-to-r from-rose-500 via-amber-400 to-emerald-400 bg-clip-text text-transparent">
                        Win Real Cash Matches.
                    </span>
                </h1>

                <p class="mt-6 text-lg sm:text-xl text-slate-400 max-w-2xl mx-auto leading-relaxed">
                    Challenge opponents in real-time Ludo board matches with 3D dice physics, instant M-Pesa wallet payouts, and secure anti-cheat matchmaking.
                </p>

                <div class="mt-10 flex flex-col sm:flex-row items-center justify-center gap-4">
                    <a href="#" class="w-full sm:w-auto inline-flex items-center justify-center gap-3 px-8 py-4 rounded-xl bg-gradient-to-r from-rose-600 to-amber-600 hover:from-rose-500 hover:to-amber-500 text-white font-bold text-base shadow-xl shadow-rose-600/25 transition-all transform hover:-translate-y-0.5 active:translate-y-0">
                        <svg class="w-6 h-6 fill-current" viewBox="0 0 24 24">
                            <path d="M3.609 1.814L13.792 12 3.61 22.186a.996.996 0 0 1-.41-.806V2.62c0-.324.156-.626.409-.806zm12.3 8.772l2.49 1.414c.797.453.797 1.189 0 1.642l-2.49 1.414-2.825-2.825 2.825-2.645zM4.904.385l9.288 9.288-2.645 2.645L2.26 3.03a1.006 1.006 0 0 1 .408-1.839L4.904.385zM4.904 23.615L2.668 22.81a1.006 1.006 0 0 1-.408-1.839l9.288-9.288 2.645 2.645-9.289 9.287z"/>
                        </svg>
                        <span>Download Android App</span>
                    </a>
                </div>

                <!-- Stats Bar -->
                <div class="mt-16 grid grid-cols-2 md:grid-cols-4 gap-4 max-w-4xl mx-auto">
                    <div class="p-4 rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur">
                        <div class="font-heading font-extrabold text-2xl text-rose-400">Instant</div>
                        <div class="text-xs text-slate-400 mt-1">M-Pesa Deposits & Payouts</div>
                    </div>
                    <div class="p-4 rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur">
                        <div class="font-heading font-extrabold text-2xl text-amber-400">100%</div>
                        <div class="text-xs text-slate-400 mt-1">Fair Play & Anti-Cheat</div>
                    </div>
                    <div class="p-4 rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur">
                        <div class="font-heading font-extrabold text-2xl text-emerald-400">Real-Time</div>
                        <div class="text-xs text-slate-400 mt-1">Live Multiplayer Sync</div>
                    </div>
                    <div class="p-4 rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur">
                        <div class="font-heading font-extrabold text-2xl text-sky-400">3D Dice</div>
                        <div class="text-xs text-slate-400 mt-1">Interactive Board Physics</div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Features Section -->
        <section id="features" class="py-20 bg-slate-900/40 border-y border-slate-800/60">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center max-w-3xl mx-auto mb-16">
                    <h2 class="font-heading font-bold text-3xl sm:text-4xl text-white">Why Play Ludo With Us?</h2>
                    <p class="mt-4 text-slate-400 text-base">Built with high-performance Flutter mobile engine & robust Laravel backend for zero latency multiplayer gameplay.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                    <!-- Feature 1 -->
                    <div class="p-8 rounded-2xl bg-slate-900 border border-slate-800 hover:border-rose-500/40 transition-all group">
                        <div class="w-12 h-12 rounded-xl bg-rose-500/10 border border-rose-500/20 flex items-center justify-center text-2xl mb-6 group-hover:scale-110 transition-transform">
                            ⚔️
                        </div>
                        <h3 class="font-heading font-bold text-xl text-white mb-3">Live Multiplayer Matches</h3>
                        <p class="text-slate-400 text-sm leading-relaxed">
                            Join stakes tables, play with real opponents online, communicate with quick chat reactions, and track live game history.
                        </p>
                    </div>

                    <!-- Feature 2 -->
                    <div class="p-8 rounded-2xl bg-slate-900 border border-slate-800 hover:border-amber-500/40 transition-all group">
                        <div class="w-12 h-12 rounded-xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-center text-2xl mb-6 group-hover:scale-110 transition-transform">
                            ⚡
                        </div>
                        <h3 class="font-heading font-bold text-xl text-white mb-3">Instant Wallet Integration</h3>
                        <p class="text-slate-400 text-sm leading-relaxed">
                            Seamless M-Pesa STK push deposits and automated B2C instant payouts directly to your registered phone number.
                        </p>
                    </div>

                    <!-- Feature 3 -->
                    <div class="p-8 rounded-2xl bg-slate-900 border border-slate-800 hover:border-emerald-500/40 transition-all group">
                        <div class="w-12 h-12 rounded-xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-2xl mb-6 group-hover:scale-110 transition-transform">
                            🛡️
                        </div>
                        <h3 class="font-heading font-bold text-xl text-white mb-3">Server-Authoritative Security</h3>
                        <p class="text-slate-400 text-sm leading-relaxed">
                            All dice rolls, pawn moves, and turn timers are strictly validated by the server to guarantee 100% fair and trusted outcomes.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- How to Play Section -->
        <section id="how-it-works" class="py-20">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center max-w-3xl mx-auto mb-16">
                    <h2 class="font-heading font-bold text-3xl sm:text-4xl text-white">How It Works</h2>
                    <p class="mt-4 text-slate-400 text-base">Get started in just three simple steps.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                    <div class="text-center p-6">
                        <div class="w-14 h-14 rounded-full bg-rose-600/20 text-rose-400 border border-rose-500/30 flex items-center justify-center font-heading font-extrabold text-2xl mx-auto mb-6">1</div>
                        <h4 class="font-heading font-bold text-lg text-white mb-2">Create Account & Deposit</h4>
                        <p class="text-slate-400 text-sm">Download the app, register your mobile number, and top up your wallet easily via M-Pesa.</p>
                    </div>

                    <div class="text-center p-6">
                        <div class="w-14 h-14 rounded-full bg-amber-600/20 text-amber-400 border border-amber-500/30 flex items-center justify-center font-heading font-extrabold text-2xl mx-auto mb-6">2</div>
                        <h4 class="font-heading font-bold text-lg text-white mb-2">Select Table & Stake</h4>
                        <p class="text-slate-400 text-sm">Enter the lobby, choose your desired stake amount, and get matched with live players instantly.</p>
                    </div>

                    <div class="text-center p-6">
                        <div class="w-14 h-14 rounded-full bg-emerald-600/20 text-emerald-400 border border-emerald-500/30 flex items-center justify-center font-heading font-extrabold text-2xl mx-auto mb-6">3</div>
                        <h4 class="font-heading font-bold text-lg text-white mb-2">Play & Cash Out</h4>
                        <p class="text-slate-400 text-sm">Roll 6 to launch pawns, race to the home triangle, claim victory, and withdraw winnings instantly.</p>
                    </div>
                </div>
            </div>
        </section>

    </main>

    <!-- Footer -->
    <footer class="border-t border-slate-900 bg-slate-950 py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-6 text-sm text-slate-500">
            <div>
                &copy; {{ date('Y') }} {{ config('app.name', 'Ludo') }}. All rights reserved.
            </div>

            <div class="flex items-center gap-6">
                <a href="#" class="hover:text-slate-400 transition-colors">Privacy Policy</a>
                <a href="#" class="hover:text-slate-400 transition-colors">Terms of Service</a>
                <a href="{{ route('admin.login') }}" class="text-slate-400 hover:text-rose-400 transition-colors">Admin Login</a>
            </div>
        </div>
    </footer>

</body>
</html>
