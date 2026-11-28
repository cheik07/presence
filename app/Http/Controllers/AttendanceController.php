<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * M6 — Tableau de bord des présences.
 *
 * Routes :
 *   GET /events/{event}/attendance          → vue tableau croisé
 *   GET /events/{event}/attendance/export   → CSV téléchargeable
 *   GET /events/{event}/attendance/excel    → Excel (.xlsx)
 *   GET /events/{event}/attendance/pdf      → PDF imprimable
 */
class AttendanceController extends Controller
{
    // ─── Tableau de bord ─────────────────────────────────────────────────────

    public function index(Event $event): View
    {
        $this->authorizeEvent($event);

        $participants = $event->participants()
            ->with('attendances:id,participant_id,day_number')
            ->orderBy('id')
            ->get();

        $byDay = [];
        for ($d = 1; $d <= $event->days_count; $d++) {
            $byDay[$d] = 0;
        }

        foreach ($participants as $p) {
            foreach ($p->attendances as $att) {
                $byDay[$att->day_number] = ($byDay[$att->day_number] ?? 0) + 1;
            }
        }

        $total = $participants->count();

        return view('attendance.index', compact('event', 'participants', 'byDay', 'total'));
    }

    // ─── Export CSV ───────────────────────────────────────────────────────────

    public function export(Event $event): Response
    {
        $this->authorizeEvent($event);

        [$headers, $rows] = $this->buildData($event);

        $filename = 'presences_' . $event->public_code . '_' . now()->format('Ymd_His') . '.csv';

        ob_start();
        $handle = fopen('php://output', 'w');
        fwrite($handle, "\xEF\xBB\xBF"); // BOM UTF-8 pour Excel
        fputcsv($handle, $headers, ';');
        foreach ($rows as $row) {
            fputcsv($handle, $row, ';');
        }
        fclose($handle);
        $csv = ob_get_clean();

        return response($csv, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    // ─── Export Excel ─────────────────────────────────────────────────────────

    public function excel(Event $event): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $this->authorizeEvent($event);

        [$headers, $rows] = $this->buildData($event);

        $days      = range(1, $event->days_count);
        $formCols  = count(collect($event->columns_def)->toArray());
        $totalCols = count($headers); // formCols + days + 1 (Total)

        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Présences');

        // ── En-tête du document ──────────────────────────────────────────────
        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($totalCols);

        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', 'Liste des présences — ' . $event->title);
        $sheet->getStyle('A1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 14, 'color' => ['argb' => 'FFFFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E3A5F']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A2',
            'Du ' . $event->start_date->translatedFormat('d F Y') .
            ($event->days_count > 1 ? ' — ' . $event->days_count . ' jours' : '')
        );
        $sheet->getStyle('A2')->applyFromArray([
            'font'      => ['italic' => true, 'color' => ['argb' => 'FF444444']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFE8EEF6']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        // ── Ligne d'en-têtes de colonnes ─────────────────────────────────────
        $headerRow = 4;
        foreach ($headers as $i => $h) {
            $col = $i + 1;
            $cell = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col) . $headerRow;
            $sheet->setCellValue($cell, $h);
        }

        $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF2563EB']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFFFFFFF']]],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(22);

        // ── Données ───────────────────────────────────────────────────────────
        foreach ($rows as $ri => $row) {
            $dataRow = $headerRow + 1 + $ri;
            $isEven  = ($ri % 2 === 0);

            foreach ($row as $ci => $value) {
                $col  = $ci + 1;
                $cell = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col) . $dataRow;
                $sheet->setCellValue($cell, $value);

                // Colonne Total jours : toujours numérique
                $isDayCol   = ($col > $formCols && $col <= $formCols + count($days));
                $isTotalCol = ($col === $totalCols);

                if ($isDayCol) {
                    // Cellule présence : vert si 1, rose pâle si 0
                    $bgColor = ($value == 1) ? 'FFD1FAE5' : 'FFFEF2F2';
                    $txColor = ($value == 1) ? 'FF065F46' : 'FF991B1B';
                    $displayVal = ($value == 1) ? '✓' : '–';
                    $sheet->setCellValue($cell, $displayVal);
                    $sheet->getStyle($cell)->applyFromArray([
                        'font'      => ['bold' => true, 'color' => ['argb' => $txColor]],
                        'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $bgColor]],
                        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                    ]);
                } elseif ($isTotalCol) {
                    $sheet->getStyle($cell)->applyFromArray([
                        'font'      => ['bold' => true],
                        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                        'fill'      => ['fillType' => Fill::FILL_SOLID,
                                        'startColor' => ['argb' => $isEven ? 'FFDBEAFE' : 'FFE0F2FE']],
                    ]);
                } else {
                    $bgColor = $isEven ? 'FFF9FAFB' : 'FFFFFFFF';
                    $sheet->getStyle($cell)->applyFromArray([
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $bgColor]],
                    ]);
                }

                // Bordures légères sur toutes les cellules
                $sheet->getStyle($cell)->getBorders()->getAllBorders()
                    ->setBorderStyle(Border::BORDER_HAIR)
                    ->setColor(new Color('FFD1D5DB'));
            }
        }

        // ── Largeurs de colonnes ──────────────────────────────────────────────
        foreach (range(1, $totalCols) as $col) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col);
            $isDayCol  = ($col > $formCols && $col <= $formCols + count($days));
            $isTotalCol = ($col === $totalCols);
            if ($isDayCol || $isTotalCol) {
                $sheet->getColumnDimension($colLetter)->setWidth(10);
            } else {
                $sheet->getColumnDimension($colLetter)->setAutoSize(true);
            }
        }

        // ── Ligne de totaux en bas ────────────────────────────────────────────
        $totalRow    = $headerRow + 1 + count($rows);
        $lastFormCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(max(1, $formCols));
        if ($formCols > 1) {
            $sheet->mergeCells("A{$totalRow}:{$lastFormCol}{$totalRow}");
        }
        $sheet->setCellValue("A{$totalRow}", 'TOTAL (' . count($rows) . ' inscrits)');

        // Total présents par jour
        foreach ($days as $di => $d) {
            $col  = $formCols + $di + 1;
            $colL = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col);
            if (count($rows) > 0) {
                $topRow    = $headerRow + 1;
                $bottomRow = $headerRow + count($rows);
                $sheet->setCellValue("{$colL}{$totalRow}", "=COUNTIF({$colL}{$topRow}:{$colL}{$bottomRow},\"✓\")");
            } else {
                $sheet->setCellValue("{$colL}{$totalRow}", 0);
            }
        }

        $sheet->getStyle("A{$totalRow}:{$lastCol}{$totalRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E3A5F']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        // ── Figer les en-têtes ────────────────────────────────────────────────
        $sheet->freezePane('A' . ($headerRow + 1));

        // ── Génération du fichier ─────────────────────────────────────────────
        $filename = 'presences_' . $event->public_code . '_' . now()->format('Ymd_His') . '.xlsx';

        $writer = new Xlsx($spreadsheet);

        return response()->stream(function () use ($writer) {
            $writer->save('php://output');
        }, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control'       => 'max-age=0',
        ]);
    }

    // ─── Export PDF ───────────────────────────────────────────────────────────

    public function pdf(Event $event): \Illuminate\Http\Response
    {
        $this->authorizeEvent($event);

        [$headers, $rows] = $this->buildData($event);

        $days     = range(1, $event->days_count);
        $formCols = count(collect($event->columns_def)->toArray());

        $pdf = Pdf::loadView('attendance.pdf', [
            'event'    => $event,
            'headers'  => $headers,
            'rows'     => $rows,
            'days'     => $days,
            'formCols' => $formCols,
        ])->setPaper('a4', $event->days_count > 4 ? 'landscape' : 'portrait');

        $filename = 'presences_' . $event->public_code . '_' . now()->format('Ymd_His') . '.pdf';

        return $pdf->download($filename);
    }

    // ─── Données partagées CSV / Excel / PDF ─────────────────────────────────

    private function buildData(Event $event): array
    {
        $participants = $event->participants()
            ->with('attendances:id,participant_id,day_number')
            ->orderBy('id')
            ->get();

        $days = range(1, $event->days_count);

        $headers = collect($event->columns_def)->pluck('header')->toArray();
        foreach ($days as $d) {
            $headers[] = 'Jour ' . $d;
        }
        $headers[] = 'Total jours';

        $rows = [];
        foreach ($participants as $p) {
            $attended = $p->attendances->pluck('day_number')->toArray();
            $row      = [];

            foreach ($event->columns_def as $col) {
                $row[] = $this->escapeSpreadsheetValue($p->answers[$col['key']] ?? '');
            }

            $dayCount = 0;
            foreach ($days as $d) {
                $present = in_array($d, $attended);
                $row[]   = $present ? 1 : 0;
                if ($present) $dayCount++;
            }

            $row[]  = $dayCount;
            $rows[] = $row;
        }

        return [$headers, $rows];
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    private function authorizeEvent(Event $event): void
    {
        if ($event->user_id !== Auth::id()) {
            abort(403);
        }
    }

    /** Prevent spreadsheet applications from interpreting participant input as a formula. */
    private function escapeSpreadsheetValue(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        return preg_match('/^[=+\-@]/', $value) ? "'{$value}" : $value;
    }
}
