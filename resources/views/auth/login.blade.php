@extends('layouts.app')

@section('title', 'Login - CargoTrace Platform')

@section('content')
<div class="max-w-md mx-auto my-12 bg-white border-2 border-slate-200 rounded-2xl p-7 shadow-xl space-y-6">
    <div class="text-center space-y-1">
        <div class="w-12 h-12 mx-auto rounded-xl bg-blue-950 flex items-center justify-center text-white font-extrabold text-lg shadow-md border border-slate-900 mb-2">
            CT
        </div>
        <h2 class="text-2xl font-black text-blue-950 tracking-tight">Masuk ke CargoTrace</h2>
        <p class="text-xs text-slate-500">Platform Pelacakan Pengiriman & Visibilitas Global</p>
    </div>

    <!-- Quick Demo Accounts (Warna Hitam, Kuning, Hijau) -->
    <div class="bg-slate-50 border-2 border-slate-200 p-3.5 rounded-xl space-y-2">
        <span class="text-[11px] font-extrabold text-slate-700 uppercase tracking-wider block">⚡ Akun Demo Pengujian (1-Klik):</span>
        <div class="grid grid-cols-3 gap-2">
            <button type="button" onclick="quickFill('admin@cargotrace.com')" class="px-2.5 py-2 text-xs font-extrabold bg-slate-900 text-white rounded-lg hover:bg-black transition shadow-sm">
                Admin
            </button>
            <button type="button" onclick="quickFill('operator@cargotrace.com')" class="px-2.5 py-2 text-xs font-extrabold bg-amber-100 text-amber-950 border border-amber-400 rounded-lg hover:bg-amber-200 transition shadow-sm">
                Operator
            </button>
            <button type="button" onclick="quickFill('customer@cargotrace.com')" class="px-2.5 py-2 text-xs font-extrabold bg-emerald-100 text-emerald-950 border border-emerald-400 rounded-lg hover:bg-emerald-200 transition shadow-sm">
                Customer
            </button>
        </div>
    </div>

    <!-- Form Login -->
    <form action="{{ route('login') }}" method="POST" class="space-y-4 text-xs">
        @csrf
        <div>
            <label class="block font-bold text-slate-800 mb-1">Email Akun</label>
            <input type="email" id="email" name="email" value="{{ old('email', 'admin@cargotrace.com') }}" required class="w-full bg-slate-50 border-2 border-slate-300 rounded-xl px-3.5 py-2.5 text-black font-medium focus:outline-none focus:border-blue-950 transition">
        </div>

        <div>
            <label class="block font-bold text-slate-800 mb-1">Password</label>
            <input type="password" id="password" name="password" value="password" required class="w-full bg-slate-50 border-2 border-slate-300 rounded-xl px-3.5 py-2.5 text-black font-medium focus:outline-none focus:border-blue-950 transition">
        </div>

        <div class="flex items-center justify-between text-[11px] text-slate-600">
            <label class="flex items-center space-x-2 cursor-pointer">
                <input type="checkbox" name="remember" class="rounded border-slate-300 text-blue-950 focus:ring-0">
                <span>Ingat saya</span>
            </label>
            <span class="text-slate-500 font-mono">Password: password</span>
        </div>

        <button type="submit" class="w-full py-3 bg-blue-950 hover:bg-black text-white rounded-xl font-extrabold shadow-md transition text-sm border border-slate-900">
            Masuk ke Sistem
        </button>
    </form>
</div>

<script>
    function quickFill(email) {
        document.getElementById('email').value = email;
        document.getElementById('password').value = 'password';
    }
</script>
@endsection
