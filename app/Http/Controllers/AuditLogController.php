<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    /**
     * Menampilkan riwayat aktivitas sistem (Khusus Administrator)
     */
    public function index(Request $request)
    {
        $query = AuditLog::with('user:id,name,role')->latest();

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        $logs = $query->paginate(15)->withQueryString();

        return view('audit_logs.index', compact('logs'));
    }
}