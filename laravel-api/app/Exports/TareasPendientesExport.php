<?php

namespace App\Exports;

use App\Models\Tarea;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TareasPendientesExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    public function collection()
    {
        return Tarea::with('usuario:id,nombre,email')
            ->where('estado', 'pendiente')
            ->orderBy('fecha_vencimiento')
            ->get();
    }

    public function headings(): array
    {
        return [
            'ID',
            'Título',
            'Descripción',
            'Estado',
            'Usuario',
            'Email Usuario',
            'Fecha Vencimiento',
            'Creada',
        ];
    }

    public function map($tarea): array
    {
        return [
            $tarea->id,
            $tarea->titulo,
            $tarea->descripcion,
            $tarea->estado,
            $tarea->usuario?->nombre,
            $tarea->usuario?->email,
            optional($tarea->fecha_vencimiento)->format('Y-m-d'),
            optional($tarea->created_at)->format('Y-m-d H:i:s'),
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1:H1')->getFont()->setBold(true);
        return [];
    }
}
