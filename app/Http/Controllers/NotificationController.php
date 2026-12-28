<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */


namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        return response()->json([
            'avis' => $request->user()->unreadNotifications()->latest()->limit(20)->get()
                ->map(fn ($n) => ['id' => $n->id, ...$n->data, 'date' => $n->created_at->format('Y-m-d H:i')]),
            'total' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    /** Un avis, ou tous. */
    public function lire(Request $request)
    {
        $request->user()->unreadNotifications()->when($request->input('id'), fn ($q, $id) => $q->whereKey($id))->update(['read_at' => now()]);

        return response()->json(['success' => true]);
    }
}
