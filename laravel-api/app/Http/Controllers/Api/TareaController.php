<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Tarea;
use App\Models\Usuario;
// Eliminado uso de Maatwebsite Excel para exportar CSV manualmente

class TareaController extends Controller
{
    // Controlador para CRUD básico + exportación CSV de tareas pendientes.
    // Se decidió exportar manualmente para evitar dependencias adicionales.
    /**
     * Listado de tareas con usuario asignado
     */
    public function index()
    {
        $tareas = Tarea::with('usuario:id,nombre,email')
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($t) {
                return [
                    'id' => $t->id,
                    'titulo' => $t->titulo,
                    'descripcion' => $t->descripcion,
                    'estado' => $t->estado,
                    'fecha_vencimiento' => $t->fecha_vencimiento?->format('Y-m-d'),
                    'usuario' => [
                        'id' => $t->usuario->id,
                        'nombre' => $t->usuario->nombre,
                        'email' => $t->usuario->email,
                    ],
                    'created_at' => $t->created_at,
                    'created_at_formatted' => $t->created_at?->format('Y-m-d H:i:s'),
                ];
            });

        return response()->json($tareas);
    }

    /**
     * Crear nueva tarea
     * Si no se envía 'estado', se aplica 'pendiente'.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'usuario_id' => 'required|exists:usuarios,id',
            'titulo' => 'required|string|max:150',
            'descripcion' => 'nullable|string',
            'estado' => 'nullable|in:pendiente,en_progreso,completada',
            'fecha_vencimiento' => 'nullable|date',
        ]);

        // Si no envían estado, se usa default del modelo/migración
        if (!isset($validated['estado'])) {
            $validated['estado'] = 'pendiente';
        }

        $tarea = Tarea::create($validated);

        return response()->json([
            'message' => 'Tarea creada correctamente',
            'status' => true,
            'data' => [
                'id' => $tarea->id,
                'titulo' => $tarea->titulo,
                'descripcion' => $tarea->descripcion,
                'estado' => $tarea->estado,
                'fecha_vencimiento' => $tarea->fecha_vencimiento?->format('Y-m-d'),
                'usuario_id' => $tarea->usuario_id,
                'created_at' => $tarea->created_at,
                'created_at_formatted' => $tarea->created_at?->format('Y-m-d H:i:s'),
            ]
        ], 201);
    }

    /**
     * Exportar tareas pendientes en CSV (sin dependencia de Excel)
     * Incluye BOM UTF-8 para compatibilidad con Excel en Windows.
     */
    public function exportPendientes()
    {
        $tareas = Tarea::with('usuario:id,nombre,email')
            ->where('estado','pendiente')
            ->orderBy('fecha_vencimiento')
            ->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="tareas_pendientes_'.now()->format('Ymd_His').'.csv"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'no-store, no-cache',
        ];

        $columns = [
            'ID','Titulo','Descripcion','Estado','Usuario','Email Usuario','Fecha Vencimiento','Creada'
        ];

        $callback = function() use ($tareas, $columns){
            $output = fopen('php://output','w');
            // BOM UTF-8 para Excel/Windows
            fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($output, $columns, ';');
            foreach($tareas as $t){
                fputcsv($output, [
                    $t->id,
                    $t->titulo,
                    $t->descripcion,
                    $t->estado,
                    optional($t->usuario)->nombre,
                    optional($t->usuario)->email,
                    optional($t->fecha_vencimiento)->format('Y-m-d'),
                    optional($t->created_at)->format('Y-m-d H:i:s'),
                ], ';');
            }
            fclose($output);
        };

        return response()->stream($callback, 200, $headers);
    }
}
