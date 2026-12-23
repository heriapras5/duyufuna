<?php

namespace App\Exports;

use App\Models\Customer;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TrafficExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithColumnFormatting, WithColumnWidths, WithEvents, WithCustomStartCell
{
    private const TITLE_ROW = 1;
    private const SUBTITLE_ROW = 2;
    private const HEADER_ROW = 3;
    private const FIRST_DATA_ROW = 4;

    private int $rowNumber = 0;

    public function __construct(private Collection $traffics)
    {
    }

    public function collection(): Collection
    {
        $this->rowNumber = 0;

        return $this->traffics;
    }

    public function startCell(): string
    {
        return 'A' . self::HEADER_ROW;
    }

    public function headings(): array
    {
        return ['No', 'Waktu', 'Halaman', 'Nama', 'No. Handphone', 'Kategori', 'Layanan', 'Item', 'Asal Kunjungan', 'Device', 'Status'];
    }

    public function map($traffic): array
    {
        $this->rowNumber++;
        $context = $traffic->resolvedContext();

        return [
            $this->rowNumber,
            $traffic->created_at->format('d/m/Y H:i'),
            $traffic->pageLabel() ?: '-',
            $traffic->nama ?: '-',
            $traffic->no_hp ?: '-',
            $context['category'] ?: '-',
            $context['service'] ?: '-',
            $context['item'] ?: '-',
            $traffic->referrer ?: '-',
            $traffic->device ?: '-',
            Customer::STATUSES[$traffic->status] ?? ucfirst((string) $traffic->status),
        ];
    }

    public function columnFormats(): array
    {
        return [
            'E' => '@',
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 6,
            'B' => 18,
            'C' => 28,
            'D' => 26,
            'E' => 18,
            'F' => 20,
            'G' => 26,
            'H' => 30,
            'I' => 40,
            'J' => 12,
            'K' => 14,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            self::HEADER_ROW => [
                'font' => ['name' => 'Calibri', 'bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '005C3B']],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                    'wrapText' => true,
                ],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $count = $this->traffics->count();
                $lastRow = $count > 0 ? self::HEADER_ROW + $count : self::HEADER_ROW;
                $totalRow = $lastRow + 1;

                $sheet->setTitle('Data Traffic');
                $sheet->freezePane('A' . self::FIRST_DATA_ROW);
                $sheet->setAutoFilter('A' . self::HEADER_ROW . ':K' . self::HEADER_ROW);

                $sheet->mergeCells('A' . self::TITLE_ROW . ':K' . self::TITLE_ROW);
                $sheet->setCellValue('A' . self::TITLE_ROW, 'Data Traffic');
                $sheet->getStyle('A' . self::TITLE_ROW . ':K' . self::TITLE_ROW)
                    ->getFont()
                    ->setName('Calibri')
                    ->setBold(true)
                    ->setSize(15)
                    ->getColor()->setRGB('005C3B');
                $sheet->getStyle('A' . self::TITLE_ROW . ':K' . self::TITLE_ROW)
                    ->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_LEFT)
                    ->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getRowDimension(self::TITLE_ROW)->setRowHeight(26);

                $sheet->mergeCells('A' . self::SUBTITLE_ROW . ':K' . self::SUBTITLE_ROW);
                $sheet->setCellValue(
                    'A' . self::SUBTITLE_ROW,
                    'Zafar Group Travel Umroh & Haji · Diekspor pada: ' . now()->format('d/m/Y H:i')
                );
                $sheet->getStyle('A' . self::SUBTITLE_ROW . ':K' . self::SUBTITLE_ROW)
                    ->getFont()
                    ->setName('Calibri')
                    ->setItalic(true)
                    ->setSize(9)
                    ->getColor()->setRGB('6B7280');
                $sheet->getStyle('A' . self::SUBTITLE_ROW . ':K' . self::SUBTITLE_ROW)
                    ->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_LEFT)
                    ->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getRowDimension(self::SUBTITLE_ROW)->setRowHeight(18);

                $sheet->getRowDimension(self::HEADER_ROW)->setRowHeight(30);
                $sheet->getStyle('A' . self::HEADER_ROW . ':K' . self::HEADER_ROW)
                    ->getFont()
                    ->setName('Calibri')
                    ->setBold(true)
                    ->setSize(11)
                    ->getColor()->setRGB('FFFFFF');
                $sheet->getStyle('A' . self::HEADER_ROW . ':K' . self::HEADER_ROW)
                    ->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('005C3B');
                $sheet->getStyle('A' . self::HEADER_ROW . ':K' . self::HEADER_ROW)
                    ->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                    ->setVertical(Alignment::VERTICAL_CENTER)
                    ->setWrapText(true);

                $borderStyle = [
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => 'DDE3EA'],
                        ],
                    ],
                ];
                $sheet->getStyle('A' . self::HEADER_ROW . ':K' . $lastRow)->applyFromArray($borderStyle);
                $sheet->getStyle('A' . self::HEADER_ROW . ':K' . self::HEADER_ROW)
                    ->getBorders()
                    ->getBottom()
                    ->setBorderStyle(Border::BORDER_MEDIUM)
                    ->getColor()->setRGB('00452C');

                if ($count > 0) {
                    $sheet->getStyle('A' . self::FIRST_DATA_ROW . ':K' . $lastRow)
                        ->getFont()
                        ->setName('Calibri')
                        ->setSize(10);
                    $sheet->getStyle('A' . self::FIRST_DATA_ROW . ':K' . $lastRow)
                        ->getAlignment()
                        ->setVertical(Alignment::VERTICAL_CENTER)
                        ->setWrapText(true);

                    foreach (['A', 'B', 'J', 'K'] as $column) {
                        $sheet->getStyle($column . self::FIRST_DATA_ROW . ':' . $column . $lastRow)
                            ->getAlignment()
                            ->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    }

                    $statusFills = [
                        'baru' => ['FEF3C7', '92400E'],
                        'dihubungi' => ['DBEAFE', '1E40AF'],
                        'pelanggan' => ['D1FAE5', '065F46'],
                        'konversi' => ['D1FAE5', '065F46'],
                        'batal' => ['FEE2E2', '991B1B'],
                    ];
                    $widths = $this->columnWidths();
                    $rowIndex = self::FIRST_DATA_ROW;
                    $dataIndex = 1;

                    foreach ($this->traffics as $traffic) {
                        if ($dataIndex % 2 === 0) {
                            $sheet->getStyle('A' . $rowIndex . ':K' . $rowIndex)
                                ->getFill()
                                ->setFillType(Fill::FILL_SOLID)
                                ->getStartColor()->setRGB('F8FAFC');
                        }

                        $lines = 1;
                        $context = $traffic->resolvedContext();
                        foreach (['C' => $traffic->pageLabel(), 'D' => $traffic->nama, 'F' => $context['category'], 'G' => $context['service'], 'H' => $context['item'], 'I' => $traffic->referrer] as $column => $value) {
                            $perLine = max(8, $widths[$column] - 2);
                            $length = mb_strlen((string) ($value ?: '-'));
                            $lines = max($lines, (int) ceil($length / $perLine));
                        }
                        $sheet->getRowDimension($rowIndex)->setRowHeight(max(20, $lines * 13 + 6));

                        $status = (string) $traffic->status;
                        if (isset($statusFills[$status])) {
                            [$fill, $textColor] = $statusFills[$status];
                            $sheet->getStyle('K' . $rowIndex)
                                ->getFill()
                                ->setFillType(Fill::FILL_SOLID)
                                ->getStartColor()->setRGB($fill);
                            $sheet->getStyle('K' . $rowIndex)
                                ->getFont()
                                ->setBold(true)
                                ->getColor()->setRGB($textColor);
                        }

                        $rowIndex++;
                        $dataIndex++;
                    }
                }

                if ($count > 0) {
                    $sheet->mergeCells('A' . $totalRow . ':K' . $totalRow);
                    $sheet->setCellValue('A' . $totalRow, 'Total: ' . $count . ' data');
                    $sheet->getStyle('A' . $totalRow . ':K' . $totalRow)
                        ->getFont()
                        ->setBold(true)
                        ->getColor()->setRGB('005C3B');
                    $sheet->getStyle('A' . $totalRow . ':K' . $totalRow)
                        ->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_RIGHT)
                        ->setVertical(Alignment::VERTICAL_CENTER);
                    $sheet->getStyle('A' . $totalRow . ':K' . $totalRow)
                        ->getBorders()
                        ->getTop()
                        ->setBorderStyle(Border::BORDER_MEDIUM)
                        ->getColor()->setRGB('005C3B');
                    $sheet->getStyle('A' . $totalRow . ':K' . $totalRow)
                        ->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()->setRGB('F0FDF4');
                    $sheet->getRowDimension($totalRow)->setRowHeight(24);
                }

                $pageSetup = $sheet->getPageSetup();
                $pageSetup->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
                $pageSetup->setFitToPage(true);
                $pageSetup->setFitToWidth(1);
                $pageSetup->setFitToHeight(0);
                $pageSetup->setHorizontalCentered(true);
                $pageSetup->setRowsToRepeatAtTopByStartAndEnd(self::TITLE_ROW, self::HEADER_ROW);
                $pageSetup->setPrintArea('A1:K' . ($count > 0 ? $totalRow : $lastRow));

                $sheet->getPageMargins()
                    ->setTop(0.5)
                    ->setBottom(0.55)
                    ->setLeft(0.35)
                    ->setRight(0.35)
                    ->setHeader(0.2)
                    ->setFooter(0.25);
                $sheet->getHeaderFooter()->setOddFooter('&R&"Calibri"&8Halaman &P dari &N');
            },
        ];
    }
}
