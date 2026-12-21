<?php

namespace App\Services\Pdf;

use App\Services\ComponentManager;
use App\Services\PdfService;
use Illuminate\Http\Response;

/**
 * Renders labels with a QR code onto A4 sheets with 3 × 8 labels of 70 × 37 mm (e.g. Herma 4453, Avery 3475).
 */
class LabelSheetPdf
{
    public const COLUMNS = 3;

    public const ROWS = 8;

    public const LABELS_PER_SHEET = self::COLUMNS * self::ROWS;

    protected const LABEL_WIDTH = 70.0;

    protected const LABEL_HEIGHT = 37.0;

    protected const SHEET_TOP = 0.5;

    protected const PADDING = 3.0;

    protected const QR_SIZE = 31.0;

    public function __construct(
        protected PdfService $pdf,
        protected ComponentManager $components,
    ) {}

    /**
     * Render the labels and return them as a PDF response.
     *
     * @param  iterable<int, Label>  $labels
     * @param  int  $skip  Number of labels already used on the first sheet.
     */
    public function download(iterable $labels, string $filename, int $skip = 0): Response
    {
        $this->pdf->init('Etiketten', ['PL' => 0.0, 'PR' => 0.0, 'CT' => 0.0, 'CB' => 0.0]);

        $caption = $this->components->setting('storage', 'label_caption') ?? config('app.name');
        $position = max(0, $skip) % self::LABELS_PER_SHEET;

        foreach ($labels as $label) {
            if ($position === self::LABELS_PER_SHEET) {
                $this->pdf->addPage();
                $position = 0;
            }

            $this->renderLabel(
                $label,
                (string) $caption,
                ($position % self::COLUMNS) * self::LABEL_WIDTH,
                self::SHEET_TOP + intdiv($position, self::COLUMNS) * self::LABEL_HEIGHT,
            );

            $position++;
        }

        return response($this->pdf->output($filename), 200)
            ->header('Content-Type', 'application/pdf');
    }

    protected function renderLabel(Label $label, string $caption, float $x, float $y): void
    {
        $this->pdf->renderBarcode('QRCODE,M', $label->url, $x + self::PADDING, $y + self::PADDING, self::QR_SIZE, self::QR_SIZE);

        $textX = $x + self::PADDING * 2 + self::QR_SIZE;
        $textWidth = self::LABEL_WIDTH - self::QR_SIZE - self::PADDING * 3;

        $this->pdf->setTextColor(110, 110, 110);
        $this->pdf->setFont('helvetica', '', 6.5);
        $this->pdf->renderTextCell(mb_strtoupper($label->kind), $textX, $y + self::PADDING, $textWidth, 3, 'L', 'T', clip: true);

        $this->pdf->setTextColor(0, 0, 0);
        $this->pdf->setFont('helvetica', 'B', 11);
        $this->pdf->renderTextCell($label->title, $textX, $y + self::PADDING + 3.5, $textWidth, 12, 'L', 'T', clip: true, fit: true);

        $this->pdf->setFont('helvetica', '', 7);
        $this->pdf->renderTextCell($label->subtitle, $textX, $y + self::PADDING + 16, $textWidth, 11, 'L', 'T', clip: true, fit: true);

        $this->pdf->setTextColor(110, 110, 110);
        $this->pdf->setFont('helvetica', 'I', 6);
        $this->pdf->renderTextCell($caption, $textX, $y + self::LABEL_HEIGHT - self::PADDING - 3, $textWidth, 3, 'L', 'T', clip: true);
    }
}
