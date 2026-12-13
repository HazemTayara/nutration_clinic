<?php

namespace App\Exports;

use App\Models\Diet;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class DietExport implements FromArray, WithStyles, WithTitle, ShouldAutoSize, WithEvents
{
    protected $diet;
    protected $dietIndex;
    protected $mealTypes = [];
    protected $mealTypeOrder = [];
    protected $columnsMap = [];
    protected $lastColumn = 'A';

    public function __construct(Diet $diet)
    {
        $this->diet = $diet->load([
            'patient.diets',
            'dietDays.meals.mealItems.foodItem.unit'
        ]);

        // Calculate which diet this is for the patient (1-based index)
        $this->dietIndex = $this->diet->patient->diets
            ->sortBy('start_date')
            ->search(fn($d) => $d->id === $this->diet->id) + 1;

        $this->discoverMealTypes();
    }

    protected function discoverMealTypes(): void
    {
        $seen = [];

        foreach ($this->diet->dietDays as $day) {
            foreach ($day->meals as $meal) {
                $type = $meal->type;
                if (!isset($seen[$type])) {
                    $seen[$type] = $this->getMealLabel($type);
                    $this->mealTypeOrder[] = $type;
                }
            }
        }

        $this->mealTypes = $seen;

        $column = 'A';
        $this->columnsMap['day'] = $column;

        foreach ($this->mealTypeOrder as $type) {
            $column = $this->nextColumn($column);
            $this->columnsMap[$type] = $column;
        }

        $this->lastColumn = $column;
    }

    protected function nextColumn(string $col): string
    {
        return chr(ord($col) + 1);
    }

    protected function getMealLabel(string $type): string
    {
        return match ($type) {
            'breakfast' => 'إفطار',
            'lunch' => 'غداء',
            'dinner' => 'عشاء',
            'snack' => 'وجبة خفيفة',
            default => ucfirst($type),
        };
    }

    public function title(): string
    {
        return 'الخطة الغذائية';
    }

    public function array(): array
    {
        $data = [];

        // Patient info
        $data[] = ['اختصاصية التغذية: تبارك طيارة'];
        $data[] = [
            'الاسم: ' . $this->diet->patient->name .
            '    |    تاريخ البداية: ' . $this->diet->start_date->format('d M, Y')
        ];
        $data[] = [''];

        // One table per day
        foreach ($this->diet->dietDays as $index => $day) {
            // Day title
            $data[] = ['يوم ' . ($index + 1)];

            // Meal type headers
            // Meal type header row
            $headerRow = [''];
            foreach ($this->mealTypeOrder as $type) {
                // Get all meals of this type for the current day
                $mealsOfType = $day->meals->where('type', $type);

                $label = $this->mealTypes[$type];
                $names = $mealsOfType
                    ->pluck('name')
                    ->filter()
                    ->values();

                if ($names->isNotEmpty()) {
                    $label .= ' (' . $names->implode('، ') . ')';
                }

                $headerRow[] = $label;
            }
            $data[] = $headerRow;

            // Meal items
            $dataRow = [''];
            foreach ($this->mealTypeOrder as $type) {
                $mealsOfType = $day->meals->where('type', $type);
                $dataRow[] = $mealsOfType->isNotEmpty()
                    ? $this->mealItemsToMultiline($mealsOfType)
                    : '—';
            }
            $data[] = $dataRow;

            // Blank between days
            $data[] = [''];
        }

        return $data;
    }

    protected function mealItemsToMultiline($meals): string
    {
        $lines = [];

        foreach ($meals as $meal) {

            foreach ($meal->mealItems as $item) {
                $qty = round($item->quantity * $item->foodItem->portion_quantity, 1);
                $unit = $item->foodItem->unit->name ?? '';
                $servings = round($item->quantity, 2);
                $lines[] = '• ' . $item->foodItem->name . ' - ' . $qty . ' ' . $unit;
            }
        }

        return implode("\n", $lines);
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(9);
        $sheet->getParent()->getDefaultStyle()->getAlignment()->setVertical(Alignment::VERTICAL_TOP);

        // Patient info — larger, bold
        $sheet->getStyle('A1:A2')->applyFromArray([
            'font' => ['bold' => true, 'size' => 13],
        ]);

        // Wrap text
        $sheet->getStyle("A1:{$this->lastColumn}1000")->getAlignment()->setWrapText(true);
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet;
                $lastRow = $sheet->getHighestRow();
                $lastCol = $this->lastColumn;

                // Merge patient info rows
                $sheet->mergeCells("A1:{$lastCol}1");
                $sheet->mergeCells("A2:{$lastCol}2");

                // ---- Taller patient info rows + centered ----
                $sheet->getRowDimension(1)->setRowHeight(32);
                $sheet->getRowDimension(2)->setRowHeight(28);

                $sheet->getStyle("A1:{$lastCol}2")->applyFromArray([
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);

                // ---- Compact column widths ----
                $sheet->getColumnDimension('A')->setWidth(8);

                $col = 'B';
                foreach ($this->mealTypeOrder as $type) {
                    $sheet->getColumnDimension($col)->setWidth(18);
                    $col = $this->nextColumn($col);
                }

                // ---- Style day blocks ----
                $currentRow = 4;

                foreach ($this->diet->dietDays as $index => $day) {
                    $dayTitleRow = $currentRow;
                    $mealHeaderRow = $currentRow + 1;
                    $mealDataRow = $currentRow + 2;
                    $blankRow = $currentRow + 3;

                    // Day title
                    $sheet->mergeCells("A{$dayTitleRow}:{$lastCol}{$dayTitleRow}");
                    $sheet->getStyle("A{$dayTitleRow}")->applyFromArray([
                        'font' => [
                            'bold' => true,
                            'size' => 12,
                            'color' => ['rgb' => '1A5276'],
                        ],
                        'fill' => [
                            'fillType' => Fill::FILL_SOLID,
                            'startColor' => ['rgb' => 'D4E6F1'],
                        ],
                        'alignment' => [
                            'horizontal' => Alignment::HORIZONTAL_CENTER,
                            'vertical' => Alignment::VERTICAL_CENTER,
                        ],
                    ]);
                    $sheet->getRowDimension($dayTitleRow)->setRowHeight(24);

                    // Meal headers
                    $sheet->getStyle("A{$mealHeaderRow}:{$lastCol}{$mealHeaderRow}")->applyFromArray([
                        'font' => [
                            'bold' => true,
                            'size' => 9,
                            'color' => ['rgb' => 'FFFFFF'],
                        ],
                        'fill' => [
                            'fillType' => Fill::FILL_SOLID,
                            'startColor' => ['rgb' => '2E75B6'],
                        ],
                        'alignment' => [
                            'horizontal' => Alignment::HORIZONTAL_CENTER,
                            'vertical' => Alignment::VERTICAL_CENTER,
                        ],
                    ]);
                    $sheet->getRowDimension($mealHeaderRow)->setRowHeight(20);

                    // Data row
                    $sheet->getStyle("A{$mealDataRow}:{$lastCol}{$mealDataRow}")->applyFromArray([
                        'font' => ['size' => 9],
                        'alignment' => [
                            'vertical' => Alignment::VERTICAL_TOP,
                            'horizontal' => Alignment::HORIZONTAL_LEFT,
                        ],
                    ]);
                    $sheet->getRowDimension($mealDataRow)->setRowHeight(-1);

                    // Borders
                    $blockRange = "A{$dayTitleRow}:{$lastCol}{$mealDataRow}";
                    $sheet->getStyle($blockRange)->applyFromArray([
                        'borders' => [
                            'outline' => [
                                'borderStyle' => Border::BORDER_MEDIUM,
                                'color' => ['rgb' => '2E75B6'],
                            ],
                            'inside' => [
                                'borderStyle' => Border::BORDER_THIN,
                                'color' => ['rgb' => 'CCCCCC'],
                            ],
                        ],
                    ]);

                    // Center empty markers
                    for ($c = 'A'; $c <= $lastCol; $c++) {
                        $cell = $sheet->getCell("{$c}{$mealDataRow}");
                        if ($cell->getValue() === '—') {
                            $sheet->getStyle("{$c}{$mealDataRow}")->applyFromArray([
                                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                                'font' => ['color' => ['rgb' => '999999']],
                            ]);
                        }
                    }

                    $currentRow = $blankRow + 1;
                }
            },
        ];
    }

    /**
     * Generate a clean filename: "نظام-غذائي-1-أحمد.xlsx"
     */
    public function getFilename(): string
    {
        $patientName = str_replace(' ', '-', $this->diet->patient->name);
        return 'نظام-غذائي-' . $this->dietIndex . '-' . $patientName . '.xlsx';
    }
}