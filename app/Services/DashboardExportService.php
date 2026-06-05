<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardExportService {
    /**
     * @author Alonso Coronado Alcalde
     * @param array $data
     * @param array<string, string|null> $chartImages
     * @return \Illuminate\Http\Response
     * Genera el PDF del dashboard con KPIs, tablas y capturas de gráficos
     */
    public static function exportarPdf(array $data, array $chartImages = []) {
        $fecha = Carbon::now()->translatedFormat('d/m/Y H:i');

        $pdfStyles = file_get_contents(public_path('css/dashboard-pdf.css'));

        $pdf = Pdf::loadView('gestion.dashboard-pdf', array_merge($data, [
            'fecha_exportacion' => $fecha,
            'chart_images' => $chartImages,
            'pdf_styles' => $pdfStyles,
        ]))->setPaper('a4', 'portrait');

        $nombre = 'dashboard-simulador-' . Carbon::now()->format('Y-m-d') . '.pdf';

        return $pdf->download($nombre);
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param array $data
     * @return StreamedResponse
     * Genera un Excel (.xlsx) con las secciones de datos del dashboard
     */
    public static function exportarExcel(array $data): StreamedResponse {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Dashboard');

        $fecha = Carbon::now()->translatedFormat('d/m/Y H:i');
        $row = 1;

        $sheet->setCellValue("A{$row}", 'Informe Dashboard - Simulador de Incidencias');
        $sheet->mergeCells("A{$row}:D{$row}");
        $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(14);
        $row++;

        $sheet->setCellValue("A{$row}", "Generado: {$fecha}");
        $sheet->mergeCells("A{$row}:D{$row}");
        $row += 2;

        //Resumen KPIs
        $row = self::escribirTituloSeccion($sheet, $row, 'Resumen');
        $kpis = [
            ['Simulacros este mes', $data['simulacros_este_mes']],
            ['Nota media global', $data['nota_media_global']],
            ['Tasa de aprobados (%)', $data['tasa_aprobados']],
            ['Técnicos activos este mes', $data['tecnicos_activos']],
            ['Asignaciones pendientes', $data['asignaciones_pendientes']],
        ];
        foreach ($kpis as [$label, $valor]) {
            $sheet->setCellValue("A{$row}", $label);
            $sheet->setCellValue("B{$row}", $valor);
            $row++;
        }
        $row++;

        //Top 10 modos
        $row = self::escribirTituloSeccion($sheet, $row, 'Top 10 modos más realizados');
        $sheet->fromArray(['Modo', 'Simulacros', 'Nota media'], null, "A{$row}");
        self::estilarCabecera($sheet, $row);
        $row++;
        foreach ($data['chart_labels'] as $i => $nombre) {
            $sheet->fromArray([
                $nombre,
                $data['chart_totales'][$i] ?? 0,
                $data['chart_notas'][$i] ?? 0,
            ], null, "A{$row}");
            $row++;
        }
        $row++;

        //Voz vs texto
        $row = self::escribirTituloSeccion($sheet, $row, 'Distribución por tipo');
        $sheet->fromArray(['Tipo', 'Cantidad'], null, "A{$row}");
        self::estilarCabecera($sheet, $row);
        $row++;
        $sheet->fromArray(['Voz', $data['chart_tipo']['voz'] ?? 0], null, "A{$row}");
        $row++;
        $sheet->fromArray(['Texto', $data['chart_tipo']['texto'] ?? 0], null, "A{$row}");
        $row += 2;

        //Ranking técnicos
        $row = self::escribirTituloSeccion($sheet, $row, 'Ranking top 5 técnicos');
        $sheet->fromArray(['#', 'Técnico', 'Simulacros', 'Nota media'], null, "A{$row}");
        self::estilarCabecera($sheet, $row);
        $row++;
        foreach ($data['top_tecnicos'] as $index => $tecnico) {
            $sheet->fromArray([
                $index + 1,
                $tecnico->name,
                $tecnico->conversaciones_count,
                round($tecnico->conversaciones_avg_nota, 1),
            ], null, "A{$row}");
            $row++;
        }
        $row++;

        //Distribución de notas
        $row = self::escribirTituloSeccion($sheet, $row, 'Distribución de calificaciones');
        $sheet->fromArray(['Rango', 'Cantidad'], null, "A{$row}");
        self::estilarCabecera($sheet, $row);
        $row++;
        foreach ($data['distribucion_notas'] as $rango => $cantidad) {
            $sheet->fromArray([$rango, $cantidad], null, "A{$row}");
            $row++;
        }
        $row++;

        //Evolución global
        $row = self::escribirTituloSeccion($sheet, $row, 'Evolución global (nota media)');
        $sheet->fromArray(['Mes', 'Nota media'], null, "A{$row}");
        self::estilarCabecera($sheet, $row);
        $row++;
        foreach ($data['evolucion_labels'] as $i => $mes) {
            $sheet->fromArray([
                $mes,
                $data['evolucion_notas'][$i] ?? 0,
            ], null, "A{$row}");
            $row++;
        }

        foreach (range('A', 'D') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $nombre = 'dashboard-simulador-' . Carbon::now()->format('Y-m-d') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $nombre, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * @param \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet
     * @param int $row
     * @param string $titulo
     * @return int
     */
    private static function escribirTituloSeccion($sheet, int $row, string $titulo): int {
        $sheet->setCellValue("A{$row}", $titulo);
        $sheet->mergeCells("A{$row}:D{$row}");
        $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle("A{$row}")->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB('E8F4FC');
        return $row + 1;
    }

    /**
     * @param \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet
     * @param int $row
     */
    private static function estilarCabecera($sheet, int $row): void {
        $sheet->getStyle("A{$row}:D{$row}")->getFont()->setBold(true);
        $sheet->getStyle("A{$row}:D{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("A{$row}:D{$row}")->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB('08B1A9');
        $sheet->getStyle("A{$row}:D{$row}")->getFont()->getColor()->setRGB('FFFFFF');
    }
}
