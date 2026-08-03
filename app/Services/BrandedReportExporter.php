<?php

namespace App\Services;

use App\Models\Company;
use Illuminate\Support\Facades\Response;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BrandedReportExporter
{
    private const GREEN = '166534';

    private const LIGHT_GREEN = 'DCFCE7';

    private const ORANGE = 'F97316';

    private const DARK = '1F2937';

    private const MUTED = '64748B';

    /**
     * Genera un archivo XLSX con la identidad visual de FreshMarket.
     *
     * @param  array<int, array{key: string, label: string, type?: string, width?: float, total?: bool}>  $columns
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<int, array{label: string, value: mixed, type?: string}>  $summaries
     */
    public function download(
        string $filename,
        string $title,
        string $subtitle,
        array $columns,
        array $rows,
        array $summaries,
        ?Company $company = null,
    ): StreamedResponse {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getProperties()
            ->setCreator('FreshMarket')
            ->setCompany($company?->name ?? 'FreshMarket')
            ->setTitle($title)
            ->setSubject($subtitle);

        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(mb_substr($title, 0, 31));
        $sheet->setShowGridlines(false);
        $sheet->getSheetView()->setZoomScale(90);
        $sheet->getDefaultRowDimension()->setRowHeight(20);
        $sheet->getParent()->getDefaultStyle()->getFont()
            ->setName('Aptos')
            ->setSize(10)
            ->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color(self::DARK));

        $lastColumn = Coordinate::stringFromColumnIndex(max(count($columns), 6));
        $this->addHeader($sheet, $lastColumn, $title, $subtitle, $company);
        $this->addSummaries($sheet, $summaries, count($columns));

        $headerRow = 9;
        foreach ($columns as $index => $column) {
            $columnLetter = Coordinate::stringFromColumnIndex($index + 1);
            $sheet->setCellValue("{$columnLetter}{$headerRow}", $column['label']);
            $sheet->getColumnDimension($columnLetter)->setWidth($column['width'] ?? 18);
        }

        $sheet->getStyle("A{$headerRow}:{$lastColumn}{$headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::GREEN]],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D1D5DB']],
            ],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(32);

        $firstDataRow = $headerRow + 1;
        foreach ($rows as $rowOffset => $row) {
            $rowNumber = $firstDataRow + $rowOffset;

            foreach ($columns as $columnIndex => $column) {
                $cell = Coordinate::stringFromColumnIndex($columnIndex + 1).$rowNumber;
                $value = $row[$column['key']] ?? null;
                $type = $column['type'] ?? 'text';

                if (in_array($type, ['currency', 'integer', 'decimal'], true) && is_numeric($value)) {
                    $sheet->setCellValue($cell, (float) $value);
                } else {
                    $sheet->setCellValueExplicit($cell, (string) ($value ?? ''), DataType::TYPE_STRING);
                }

                $this->formatCell($sheet, $cell, $type);
            }

            if ($rowOffset % 2 === 1) {
                $sheet->getStyle("A{$rowNumber}:{$lastColumn}{$rowNumber}")
                    ->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setRGB('F8FAFC');
            }
        }

        $lastDataRow = max($headerRow, $firstDataRow + count($rows) - 1);
        if ($rows !== []) {
            $sheet->getStyle("A{$firstDataRow}:{$lastColumn}{$lastDataRow}")->applyFromArray([
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                'borders' => [
                    'bottom' => ['borderStyle' => Border::BORDER_HAIR, 'color' => ['rgb' => 'E2E8F0']],
                ],
            ]);
        }

        $totalColumns = array_filter($columns, fn (array $column): bool => $column['total'] ?? false);
        if ($totalColumns !== []) {
            $totalRow = $lastDataRow + 1;
            $sheet->setCellValue("A{$totalRow}", 'TOTALES');

            foreach ($columns as $index => $column) {
                if (! ($column['total'] ?? false)) {
                    continue;
                }

                $letter = Coordinate::stringFromColumnIndex($index + 1);
                $sheet->setCellValue(
                    "{$letter}{$totalRow}",
                    count($rows) > 0 ? "=SUM({$letter}{$firstDataRow}:{$letter}{$lastDataRow})" : 0,
                );
                $this->formatCell($sheet, "{$letter}{$totalRow}", $column['type'] ?? 'currency');
            }

            $sheet->getStyle("A{$totalRow}:{$lastColumn}{$totalRow}")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => self::GREEN]],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::LIGHT_GREEN]],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => self::GREEN]],
                ],
            ]);
        }

        $sheet->freezePane("A{$firstDataRow}");
        $sheet->setAutoFilter("A{$headerRow}:{$lastColumn}{$lastDataRow}");
        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0);
        $sheet->getPageMargins()
            ->setTop(0.35)
            ->setRight(0.3)
            ->setBottom(0.5)
            ->setLeft(0.3);
        $sheet->getHeaderFooter()
            ->setOddFooter('&LFreshMarket · '.$title.'&R Página &P de &N');
        $sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd($headerRow, $headerRow);

        return Response::streamDownload(function () use ($spreadsheet): void {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0, no-cache, no-store, must-revalidate',
        ]);
    }

    private function addHeader($sheet, string $lastColumn, string $title, string $subtitle, ?Company $company): void
    {
        $logoPath = public_path('images/fresh-market-logo.png');
        if (is_file($logoPath)) {
            $drawing = new Drawing;
            $drawing->setName('FreshMarket');
            $drawing->setPath($logoPath);
            $drawing->setHeight(76);
            $drawing->setCoordinates('A1');
            $drawing->setOffsetX(8);
            $drawing->setOffsetY(4);
            $drawing->setWorksheet($sheet);
        }

        $sheet->mergeCells("C1:{$lastColumn}2");
        $sheet->setCellValue('C1', mb_strtoupper($title));
        $sheet->getStyle("C1:{$lastColumn}2")->applyFromArray([
            'font' => ['bold' => true, 'size' => 20, 'color' => ['rgb' => self::GREEN]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);

        $companyName = $company?->business_name ?: ($company?->name ?: 'FreshMarket');
        $sheet->mergeCells("C3:{$lastColumn}3");
        $sheet->setCellValue('C3', $companyName);
        $sheet->getStyle("C3:{$lastColumn}3")->getFont()->setBold(true)->setSize(11);

        $sheet->mergeCells("C4:{$lastColumn}4");
        $sheet->setCellValue('C4', $subtitle);
        $sheet->getStyle("C4:{$lastColumn}4")->getFont()->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color(self::MUTED));

        $contact = array_filter([
            $company?->address,
            $company?->phone,
            $company?->email,
        ]);
        $sheet->mergeCells("C5:{$lastColumn}5");
        $sheet->setCellValue('C5', implode(' · ', $contact).' · Generado: '.now()->format('d/m/Y H:i'));
        $sheet->getStyle("C5:{$lastColumn}5")->getFont()->setSize(9)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color(self::MUTED));

        $sheet->getRowDimension(1)->setRowHeight(30);
        $sheet->getRowDimension(2)->setRowHeight(30);
    }

    /**
     * @param  array<int, array{label: string, value: mixed, type?: string}>  $summaries
     */
    private function addSummaries($sheet, array $summaries, int $columnCount): void
    {
        foreach (array_slice($summaries, 0, $columnCount) as $index => $summary) {
            $letter = Coordinate::stringFromColumnIndex($index + 1);
            $sheet->setCellValue("{$letter}6", mb_strtoupper($summary['label']));

            $type = $summary['type'] ?? 'text';
            $value = $summary['value'];
            if (in_array($type, ['currency', 'integer', 'decimal'], true) && is_numeric($value)) {
                $sheet->setCellValue("{$letter}7", (float) $value);
            } else {
                $sheet->setCellValueExplicit("{$letter}7", (string) $value, DataType::TYPE_STRING);
            }
            $this->formatCell($sheet, "{$letter}7", $type);

            $sheet->getStyle("{$letter}6:{$letter}7")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::LIGHT_GREEN]],
                'borders' => [
                    'outline' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '86EFAC']],
                ],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
            $sheet->getStyle("{$letter}6")->getFont()->setBold(true)->setSize(8)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color(self::GREEN));
            $sheet->getStyle("{$letter}7")->getFont()->setBold(true)->setSize(12)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color(self::DARK));
        }

        $sheet->getRowDimension(6)->setRowHeight(20);
        $sheet->getRowDimension(7)->setRowHeight(25);
    }

    private function formatCell($sheet, string $cell, string $type): void
    {
        $style = $sheet->getStyle($cell);

        match ($type) {
            'currency' => $style->getNumberFormat()->setFormatCode('$ #,##0;[Red]-$ #,##0'),
            'integer' => $style->getNumberFormat()->setFormatCode('#,##0'),
            'decimal' => $style->getNumberFormat()->setFormatCode('#,##0.00'),
            default => null,
        };

        $style->getAlignment()->setHorizontal(
            in_array($type, ['currency', 'integer', 'decimal'], true)
                ? Alignment::HORIZONTAL_RIGHT
                : Alignment::HORIZONTAL_LEFT,
        );
    }
}
