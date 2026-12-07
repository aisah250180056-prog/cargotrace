<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'CargoTrace - Global Shipment Tracking')</title>
    
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Leaflet.js CSS & JS untuk Peta Rute Interaktif -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

    <!-- Chart.js CDN untuk Grafik Analitik Dashboard -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        .pulse-marker {
            animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.5; transform: scale(1.2); }
        }
    </style>
</head>
<body class="bg-gray-100 text-slate-900 font-sans antialiased min-h-screen flex flex-col">

    <!-- Top Navigation Bar: Putih Bersih dengan Aksen Biru Tua & Hitam -->
    <header class="border-b-2 border-slate-200 bg-white sticky top-0 z-50 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <!-- Brand Logo: Biru Tua Pekat (Deep Navy) -->
            <div class="flex items-center space-x-3">
                <a href="{{ route('shipments.index') }}" class="flex items-center space-x-2.5">
                    <div class="w-10 h-10 rounded-xl bg-blue-950 flex items-center justify-center text-white font-extrabold text-sm shadow-md border border-slate-900">
                        CT
                    </div>
                    <div>
                        <span class="text-xl font-extrabold text-blue-950 tracking-tight">CargoTrace</span>
                        <span class="block text-[9px] font-bold text-slate-500 uppercase tracking-widest">Global Visibility</span>
                    </div>
                </a>
            </div>

            <!-- Navigation Links -->
            @auth
                            @if(auth()->user()->isAdmin())
                <a href="{{ route('audit-logs.index') }}" class="px-3.5 py-1.5 text-xs font-bold rounded-lg {{ request()->routeIs('audit-logs.*') ? 'bg-blue-950 text-white shadow-sm' : 'text-slate-700 hover:text-black hover:bg-slate-100' }} transition">
                    🛡️ Audit Trail
                </a>
                @endif
            <nav class="hidden md:flex items-center space-x-1">
                <a href="{{ route('shipments.index') }}" class="px-3.5 py-1.5 text-xs font-bold rounded-lg {{ request()->routeIs('shipments.*') ? 'bg-blue-950 text-white shadow-sm' : 'text-slate-700 hover:text-black hover:bg-slate-100' }} transition">
                    📦 Dashboard & Kargo
                </a>
                <a href="{{ route('carriers.index') }}" class="px-3.5 py-1.5 text-xs font-bold rounded-lg {{ request()->routeIs('carriers.*') ? 'bg-blue-950 text-white shadow-sm' : 'text-slate-700 hover:text-black hover:bg-slate-100' }} transition">
                    🚢 Maskapai (Carriers)
                </a>
                <a href="{{ route('locations.index') }}" class="px-3.5 py-1.5 text-xs font-bold rounded-lg {{ request()->routeIs('locations.*') ? 'bg-blue-950 text-white shadow-sm' : 'text-slate-700 hover:text-black hover:bg-slate-100' }} transition">
                    📍 Pelabuhan (Locations)
                </a>
            </nav>

            <!-- Notification Center & User Info -->
            <div class="flex items-center space-x-3">
                
                <!-- Notification Bell Icon (Aksen Merah) -->
                @php
                    $unreadNotifs = \App\Models\Notification::where('user_id', auth()->id())->where('is_read', false)->latest()->take(5)->get();
                @endphp
                <div class="relative">
                    <button onclick="document.getElementById('notif-dropdown').classList.toggle('hidden')" class="p-2 bg-slate-100 hover:bg-slate-200 rounded-lg text-slate-700 relative transition border border-slate-300">
                        🔔
                        @if ($unreadNotifs->count() > 0)
                            <span class="absolute -top-1.5 -right-1.5 w-5 h-5 bg-red-600 text-white text-[10px] font-extrabold rounded-full flex items-center justify-center shadow animate-pulse">
                                {{ $unreadNotifs->count() }}
                            </span>
                        @endif
                    </button>

                    <!-- Dropdown Notifikasi (Putih & Kuning/Merah) -->
                    <div id="notif-dropdown" class="hidden absolute right-0 mt-2 w-80 bg-white border-2 border-slate-200 rounded-xl shadow-2xl p-3 z-50 space-y-2 text-xs">
                        <div class="flex items-center justify-between border-b border-slate-200 pb-2">
                            <span class="font-extrabold text-blue-950">Notifikasi Kargo</span>
                            <div class="flex items-center space-x-2">
                                <span class="text-[10px] px-2 py-0.5 rounded-full bg-red-100 text-red-800 font-bold">{{ $unreadNotifs->count() }} baru</span>
                                @if ($unreadNotifs->count() > 0)
                                    <form action="{{ route('notifications.readAll') }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="text-[10px] font-bold text-blue-950 hover:underline">Tandai semua</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                        <div class="max-h-60 overflow-y-auto space-y-2">
                            @forelse ($unreadNotifs as $notif)
                                <div class="p-2.5 rounded-lg bg-amber-50 border border-amber-300 space-y-1.5">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="font-bold text-amber-950">{{ $notif->title }}</div>
                                        <form action="{{ route('notifications.read', $notif->id) }}" method="POST" class="shrink-0">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" title="Tandai dibaca" class="text-[10px] px-1.5 py-0.5 rounded bg-white border border-amber-400 text-amber-950 hover:bg-amber-100 font-bold">✓</button>
                                        </form>
                                    </div>
                                    <p class="text-[11px] text-slate-700">{{ $notif->message }}</p>
                                    <div class="flex items-center justify-between text-[9px] text-slate-500 font-medium">
                                        <span>{{ $notif->created_at->diffForHumans() }}</span>
                                        @if ($notif->shipment_id)
                                            <a href="{{ route('shipments.show', $notif->shipment_id) }}" class="text-blue-950 font-bold hover:underline">Lihat Kargo ➔</a>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <p class="text-slate-500 text-center py-3 text-[11px]">Tidak ada notifikasi baru.</p>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- User Role Badge (Warna-Warni: Hitam, Kuning, Hijau) -->
                <div class="text-right hidden sm:block">
                    <p class="text-xs font-bold text-slate-900">{{ auth()->user()->name }}</p>
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-extrabold uppercase
                        {{ auth()->user()->isAdmin() ? 'bg-slate-900 text-white border border-black' : '' }}
                        {{ auth()->user()->isOperator() ? 'bg-amber-100 text-amber-950 border border-amber-400' : '' }}
                        {{ auth()->user()->isCustomer() ? 'bg-emerald-100 text-emerald-950 border border-emerald-400' : '' }}">
                        {{ auth()->user()->role }}
                    </span>
                </div>

                <!-- Logout Form -->
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 bg-slate-100 hover:bg-red-50 text-slate-700 hover:text-red-700 border border-slate-300 rounded-lg text-xs font-bold transition">
                        Keluar
                    </button>
                </form>
            </div>
            @endauth
        </div>
    </header>

    <!-- Flash Messages (Hijau & Merah) -->
    <main class="flex-1 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 w-full space-y-4">
        @if (session('success'))
            <div class="p-4 rounded-xl bg-emerald-50 border-2 border-emerald-300 text-emerald-900 text-xs font-semibold flex items-center justify-between shadow-sm">
                <span>✓ {{ session('success') }}</span>
                <button onclick="this.parentElement.remove()" class="text-emerald-700 hover:text-emerald-950 font-bold">✕</button>
            </div>
        @endif

        @if ($errors->any())
            <div class="p-4 rounded-xl bg-red-50 border-2 border-red-300 text-red-900 text-xs font-medium space-y-1 shadow-sm">
                <strong class="font-extrabold">Ada beberapa kendala input:</strong>
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <!-- Footer: Hitam Pekat Elegan -->
    <footer class="border-t-2 border-slate-200 bg-slate-900 text-white py-4 mt-8">
        <div class="max-w-7xl mx-auto px-4 text-center text-xs text-slate-400">
            CargoTrace &bull; Global Shipment Visibility & Tracking Platform &bull; All rights reserved.
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
