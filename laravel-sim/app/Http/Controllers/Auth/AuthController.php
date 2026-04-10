<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    // ─── API: Login desde Flutter ──────────────────────────────────
    public function loginApi(Request $request): JsonResponse
    {
        $request->validate([
            'nombre_usuario' => 'required|string',
            'password'       => 'required|string',
            'dispositivo'    => 'nullable|string', // nombre del celular
        ]);

        $usuario = Usuario::where('nombre_usuario', $request->nombre_usuario)
            ->where('activo', true)
            ->with('rol')
            ->first();

        if (!$usuario || !Hash::check($request->password, $usuario->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Credenciales incorrectas.',
            ], 401);
        }

        // Eliminar tokens anteriores del mismo dispositivo (opcional)
        $usuario->tokens()->where('name', $request->dispositivo ?? 'app-movil')->delete();

        // Crear token Sanctum con habilidades según rol
        $habilidades = $this->habilidadesPorRol($usuario->rol?->nombre);
        $token = $usuario->createToken(
            $request->dispositivo ?? 'app-movil',
            $habilidades
        )->plainTextToken;

        return response()->json([
            'success' => true,
            'token'   => $token,
            'usuario' => [
                'id'             => $usuario->id,
                'nombre'         => $usuario->nombre,
                'nombre_usuario' => $usuario->nombre_usuario,
                'email'          => $usuario->email,
                'cargo'          => $usuario->cargo,
                'foto'           => $usuario->foto_url,
                'rol'            => $usuario->rol?->nombre,
                'permisos'       => $habilidades,
            ],
        ]);
    }

    // ─── API: Logout desde Flutter ────────────────────────────────
    public function logoutApi(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['success' => true, 'message' => 'Sesión cerrada.']);
    }

    // ─── API: Datos del usuario autenticado ───────────────────────
    public function me(Request $request): JsonResponse
    {
        $usuario = $request->user()->load('rol');
        return response()->json([
            'id'             => $usuario->id,
            'nombre'         => $usuario->nombre,
            'nombre_usuario' => $usuario->nombre_usuario,
            'email'          => $usuario->email,
            'cargo'          => $usuario->cargo,
            'foto'           => $usuario->foto_url,
            'rol'            => $usuario->rol?->nombre,
            'notificaciones_sin_leer' => $usuario->notificacionesSinLeer(),
        ]);
    }

    // ─── Web: Login en panel web ───────────────────────────────────
    public function loginWeb(Request $request)
    {
        $request->validate([
            'nombre_usuario' => 'required|string',
            'password'       => 'required|string',
        ]);

        $usuario = Usuario::where('nombre_usuario', $request->nombre_usuario)
            ->where('activo', true)
            ->first();

        if (!$usuario || !Hash::check($request->password, $usuario->password)) {
            return back()->withErrors(['nombre_usuario' => 'Credenciales incorrectas.']);
        }

        auth()->login($usuario, $request->boolean('recordar'));
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function logoutWeb(Request $request)
    {
        auth()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }

    // ─── Habilidades por rol (para tokens Sanctum) ────────────────
    private function habilidadesPorRol(?string $rol): array
    {
        return match($rol) {
            'Admin'     => ['*'], // Todo permitido
            'Supervisor'=> ['equipos:ver', 'fallas:*', 'ot:*', 'inventario:ver', 'combustible:*', 'reportes:ver'],
            'Operador'  => ['equipos:ver', 'fallas:crear', 'partes:crear', 'combustible:crear', 'notificaciones:ver'],
            'Mecanico'  => ['equipos:ver', 'fallas:ver', 'ot:*', 'inventario:ver', 'materiales:*'],
            'Bodeguero' => ['inventario:*', 'repuestos:*', 'movimientos:*'],
            'Compras'   => ['compras:*', 'proveedores:*', 'inventario:ver'],
            'Gerencia'  => ['reportes:*', 'kpis:ver', 'equipos:ver'],
            default     => ['equipos:ver'],
        };
    }
}
