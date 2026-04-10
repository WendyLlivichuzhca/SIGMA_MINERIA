<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notificacion;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * API para Flutter: Notificaciones del usuario
 * Base URL: /api/notificaciones
 */
class NotificacionApiController extends Controller
{
    // GET /api/notificaciones
    public function index(Request $request): JsonResponse
    {
        $query = Notificacion::where('usuario_id', $request->user()->id)
            ->when($request->solo_no_leidas, fn($q) => $q->where('leida', false))
            ->orderBy('created_at', 'desc');

        $notifs = $query->paginate(30);

        return response()->json([
            'success'       => true,
            'data'          => $notifs->items(),
            'total'         => $notifs->total(),
            'sin_leer'      => Notificacion::where('usuario_id', $request->user()->id)
                                    ->where('leida', false)->count(),
        ]);
    }

    // PATCH /api/notificaciones/{id}/leer
    public function marcarLeida(Request $request, int $id): JsonResponse
    {
        $notif = Notificacion::where('usuario_id', $request->user()->id)
            ->findOrFail($id);

        $notif->update(['leida' => true, 'leida_en' => now()]);

        return response()->json(['success' => true, 'message' => 'Notificación marcada como leída.']);
    }

    // PATCH /api/notificaciones/leer-todas
    public function marcarTodasLeidas(Request $request): JsonResponse
    {
        Notificacion::where('usuario_id', $request->user()->id)
            ->where('leida', false)
            ->update(['leida' => true, 'leida_en' => now()]);

        return response()->json(['success' => true, 'message' => 'Todas las notificaciones marcadas como leídas.']);
    }
}
