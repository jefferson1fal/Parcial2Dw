<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tarea extends Model
{
    use HasFactory; // Factory útil para seeds/testing

    protected $table = 'tareas';

    protected $fillable = [
        'usuario_id',       // FK al usuario asignado
        'titulo',           // Título corto
        'descripcion',      // Texto opcional
        'estado',           // pendiente | en_progreso | completada
        'fecha_vencimiento' // Fecha límite opcional
    ];

    protected $casts = [
        'fecha_vencimiento' => 'date:Y-m-d', // Formato consistente en respuestas
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    public function usuario()
    {
        // Relación inversa: una tarea pertenece a un usuario
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}
