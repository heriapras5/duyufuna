<?php

namespace App\Exports;

use App\Models\Customer;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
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

class LeadsExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithColumnFormatting, WithColumnWidths, WithEvents
{
    private int $rowNumber = 0;

    public function __construct(private Collection $leads)
    {
    }

    public function collection(): Collection
    {
        $this->rowNumber = 0;

        return $this->leads;
    }

    public function headings(): array
    {
        return ['No', 'Nama', 'No. Handphone', 'Kategori Layanan', 'Layanan', 'Item', 'Alamat', 'Status', 'Tanggal Rekam'];
    }

    public function map($lead): array
    {
        $this->rowNumber++;

        return [
            $this->rowNumber,
            $lead->nama ?: '-',
            $lead->no_hp ?: '-',
            $lead->sumber ?: '-',
            $lead->layanan ?: '-',
            $lead->item ?: '-',
            $lead->alamat ?: '-',
            Customer::STATUSES[$lead->status] ?? ucfirst((string) $lead->status),
            $lead->created_at->format('d/m/Y'),
        ];
    }

    public function columnFormats(): array
    {
        return [
            'C' => '@',
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 6,
            'B' => 28,
            'C' => 18,
            'D' => 20,
            'E' => 26,
            'F' => 28,
            'G' => 42,
            'H' => 14,
            'I' => 16,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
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
                $count = $this->leads->count();
                $lastRow = $count > 0 ? $count + 1 : 1;
                $totalRow = $lastRow + 1;

                $sheet->setTitle('Data Leads');
                $sheet->freezePane('A2');
                $sheet->setAutoFilter('A1:I1');

                $sheet->getRowDimension(1)->setRowHeight(28);

                $sheet->getStyle('A1:I1')->getFont()
                    ->setName('Calibri')
                    ->setBold(true)
                    ->setSize(11)
                    ->getColor()->setRGB('FFFFFF');

                $borderStyle = [
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => 'DDE3EA'],
                        ],
                    ],
                ];
                $sheet->getStyle('A1:I' . $lastRow)->applyFromArray($borderStyle);

                if ($count > 0) {
                    $sheet->getStyle('A2:I' . $lastRow)
                        ->getFont()
                        ->setName('Calibri')
                        ->setSize(10);
                    $sheet->getStyle('A2:I' . $lastRow)
                        ->getAlignment()
                        ->setVertical(Alignment::VERTICAL_CENTER)
                        ->setWrapText(true);

                    $sheet->getStyle('A2:A' . $lastRow)->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle('H2:H' . $lastRow)->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle('I2:I' . $lastRow)->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER);

                    for ($r = 2; $r <= $lastRow; $r++) {
                        if ($r % 2 === 0) {
                            $sheet->getStyle('A' . $r . ':I' . $r)
                                ->getFill()
                                ->setFillType(Fill::FILL_SOLID)
                                ->getStartColor()
                                ->setRGB('F8FAFC');
                        }
                    }

                    $widths = $this->columnWidths();
                    $rowIndex = 2;
                    foreach ($this->leads as $lead) {
                        $lines = 1;
                        foreach (['B' => $lead->nama, 'D' => $lead->sumber, 'E' => $lead->layanan, 'F' => $lead->item, 'G' => $lead->alamat] as $column => $value) {
                            $perLine = max(8, $widths[$column] - 2);
                            $length = mb_strlen((string) ($value ?: '-'));
                            $lines = max($lines, (int) ceil($length / $perLine));
                        }
                        $sheet->getRowDimension($rowIndex)->setRowHeight(max(18, $lines * 13 + 6));
                        $rowIndex++;
                    }
                }

                if ($count > 0) {
                    $sheet->mergeCells('A' . $totalRow . ':I' . $totalRow);
                    $sheet->setCellValue('A' . $totalRow, 'Total: ' . $count . ' lead');
                    $sheet->getStyle('A' . $totalRow . ':I' . $totalRow)
                        ->getFont()
                        ->setBold(true)
                        ->getColor()->setRGB('005C3B');
                    $sheet->getStyle('A' . $totalRow . ':I' . $totalRow)
                        ->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_RIGHT)
                        ->setVertical(Alignment::VERTICAL_CENTER);
                    $sheet->getStyle('A' . $totalRow . ':I' . $totalRow)
                        ->getBorders()
                        ->getTop()
                        ->setBorderStyle(Border::BORDER_MEDIUM)
                        ->getColor()->setRGB('005C3B');
                    $sheet->getStyle('A' . $totalRow . ':I' . $totalRow)
                        ->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()
                        ->setRGB('F8FAFC');
                    $sheet->getRowDimension($totalRow)->setRowHeight(22);
                }

                $pageSetup = $sheet->getPageSetup();
                $pageSetup->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
                $pageSetup->setFitToPage(true);
                $pageSetup->setFitToWidth(1);
                $pageSetup->setFitToHeight(0);
                $pageSetup->setHorizontalCentered(true);
                $pageSetup->setRowsToRepeatAtTopByStartAndEnd(1, 1);
                $pageSetup->setPrintArea('A1:I' . ($count > 0 ? $totalRow : $lastRow));
            },
        ];
    }
}
