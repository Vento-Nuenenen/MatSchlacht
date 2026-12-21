<?php

namespace App\Services;

use App\Models\Order;
use Carbon\Carbon;
use Com\Tecnick\Pdf\Page\Unit;
use Com\Tecnick\Pdf\Tcpdf;

class PdfService
{
    private const PAGE_WIDTH = 210.0;

    /**
     * @var array{PL: float, PR: float, CT: float, CB: float}
     */
    private const DEFAULT_MARGINS = ['PL' => 15.0, 'PR' => 15.0, 'CT' => 20.0, 'CB' => 25.0];

    private Tcpdf $document;

    /**
     * @var array{PL: float, PR: float, CT: float, CB: float}
     */
    private array $margins = self::DEFAULT_MARGINS;

    private float $cursorY = 20.0;

    private ?string $currentFont = null;

    private string $textColor = 'rgb(0,0,0)';

    /**
     * Initialize a new PDF document with standard settings.
     *
     * @param  array{PL: float, PR: float, CT: float, CB: float}|null  $margins
     */
    public function init(string $title, ?array $margins = null): void
    {
        $this->document = new Tcpdf(unit: Unit::Millimeter);
        $this->margins = $margins ?? self::DEFAULT_MARGINS;
        $this->currentFont = null;
        $this->textColor = 'rgb(0,0,0)';

        $this->document->setCreator('MatSchlacht');
        $this->document->setAuthor('MatSchlacht');
        $this->document->setTitle($title);

        $this->addPage();
    }

    /**
     * Add an A4 page using this document's configured margins.
     */
    public function addPage(): void
    {
        $this->document->addPage([
            'format' => 'A4',
            'margin' => $this->margins,
        ]);

        $this->cursorY = $this->margins['CT'];
        $this->currentFont = null;
    }

    /**
     * Select a font for subsequent text cells.
     */
    public function setFont(string $family, string $style, float $size): void
    {
        $key = implode('|', [$family, $style, (string) $size]);
        if ($key === $this->currentFont) {
            return;
        }

        $font = $this->document->font->insert($this->document->pon, $family, $style, $size);
        $this->document->page->addContent($font['out']);
        $this->currentFont = $key;
    }

    /**
     * Set the text color for subsequent text cells.
     */
    public function setTextColor(int $red, int $green, int $blue): void
    {
        $this->textColor = "rgb({$red},{$green},{$blue})";
    }

    /**
     * Draw a barcode at an explicit position on the current page.
     */
    public function renderBarcode(string $type, string $code, float $x, float $y, float $width, float $height): void
    {
        $this->document->page->addContent($this->document->getBarcode(
            type: $type,
            code: $code,
            posx: $x,
            posy: $y,
            width: (int) round($width),
            height: (int) round($height),
            padding: [0, 0, 0, 0],
            style: [
                'lineWidth' => 0,
                'lineColor' => 'black',
                'fillColor' => 'black',
            ],
        ));
    }

    /**
     * Draw text in an explicitly positioned cell.
     */
    public function renderTextCell(
        string $text,
        float $x,
        float $y,
        float $width,
        float $height,
        string $horizontalAlign = 'L',
        string $verticalAlign = 'T',
        bool $clip = false,
        bool $fit = false,
    ): void {
        $this->document->page->addContent($this->document->color->getPdfColor($this->textColor));
        $this->document->page->addContent($this->document->getTextCell(
            txt: $text,
            posx: $x,
            posy: $y,
            width: $width,
            height: $height,
            valign: $verticalAlign,
            halign: $horizontalAlign,
            clip: $clip,
            drawcell: false,
            fit: $fit ? 'S' : '',
        ));
    }

    /**
     * Draw a table cell with a border and optional background.
     */
    public function renderTableCell(
        float $x,
        float $y,
        float $width,
        float $height,
        string $text,
        string $horizontalAlign = 'L',
        ?string $backgroundColor = null,
        float $fontSize = 10,
        string $fontStyle = '',
        bool $fit = true,
    ): void {
        $this->drawRectangle($x, $y, $width, $height, $backgroundColor, 'black', 0.2);
        $this->setFont('helvetica', $fontStyle, $fontSize);

        $inset = $horizontalAlign === 'L' ? 1.0 : 0.5;
        $this->renderTextCell(
            $text,
            $x + $inset,
            $y,
            max(0.0, $width - ($inset * 2)),
            $height,
            $horizontalAlign,
            'C',
            clip: true,
            fit: $fit,
        );
    }

    /**
     * Render flowing text and advance the document cursor by its measured height.
     */
    public function renderFlowingText(string $text, float $x, float $width, float $fontSize = 10, string $fontStyle = ''): void
    {
        $this->setFont('helvetica', $fontStyle, $fontSize);
        $this->renderTextCell($text, $x, $this->cursorY, $width, 0, 'L', 'T');

        $boundingBox = $this->document->getLastBBox();
        $this->cursorY = max($this->cursorY + 7, $boundingBox['y'] + $boundingBox['h']);
    }

    /**
     * Return the current vertical cursor position.
     */
    public function currentY(): float
    {
        return $this->cursorY;
    }

    /**
     * Advance the vertical cursor by a fixed amount.
     */
    public function advanceY(float $height): void
    {
        $this->cursorY += $height;
    }

    /**
     * Render the document title and date.
     */
    public function renderHeader(string $title, string $event): void
    {
        $left = $this->margins['PL'];
        $width = self::PAGE_WIDTH - $left - $this->margins['PR'];

        $this->setFont('helvetica', 'B', 18);
        $this->renderTextCell($title, $left, $this->cursorY, 130, 10, 'L', 'C', clip: true, fit: true);
        $this->setFont('helvetica', '', 10);
        $this->renderTextCell(__('Datum: ').date('d.m.Y'), $left + 130, $this->cursorY, 50, 10, 'R', 'C');
        $this->cursorY += 10;

        $this->setFont('helvetica', 'B', 22);
        $this->renderTextCell($event, $left, $this->cursorY, $width, 15, 'L', 'C', clip: true, fit: true);
        $this->cursorY += 20;
    }

    /**
     * Render order information section.
     */
    public function renderOrderInfo(Order $order): void
    {
        $left = $this->margins['PL'];
        $width = self::PAGE_WIDTH - $left - $this->margins['PR'];
        $this->drawRectangle($left, $this->cursorY, $width, 8, 'rgb(240,240,240)');
        $this->setFont('helvetica', 'B', 12);
        $this->renderTextCell(' '.__('Bestellinformationen'), $left + 1, $this->cursorY, $width - 2, 8, 'L', 'C');
        $this->cursorY += 10;

        $this->renderInfoRow(__('Einheit:'), $order->role->name);
        $this->renderInfoRow(__('Bestellt von:'), $order->user->fullName());

        $period = Carbon::parse($order->event_start)->format('d.m.Y').' bis '.Carbon::parse($order->event_end)->format('d.m.Y');
        $this->renderInfoRow(__('Zeitraum:'), $period);
        $this->cursorY += 5;
    }

    /**
     * Helper to render a label/value row.
     */
    protected function renderInfoRow(string $label, string $value): void
    {
        $left = $this->margins['PL'];
        $width = self::PAGE_WIDTH - $left - $this->margins['PR'];

        $this->setFont('helvetica', 'B', 10);
        $this->renderTextCell($label, $left, $this->cursorY, 40, 7, 'L', 'C', clip: true, fit: true);
        $this->setFont('helvetica', '', 10);
        $this->renderTextCell($value, $left + 40, $this->cursorY, $width - 40, 7, 'L', 'C', clip: true, fit: true);
        $this->cursorY += 7;
    }

    /**
     * Render section title.
     */
    public function renderSectionTitle(string $title): void
    {
        $left = $this->margins['PL'];
        $width = self::PAGE_WIDTH - $left - $this->margins['PR'];
        $this->drawRectangle($left, $this->cursorY, $width, 8, 'rgb(240,240,240)');
        $this->setFont('helvetica', 'B', 12);
        $this->renderTextCell(' '.$title, $left + 1, $this->cursorY, $width - 2, 8, 'L', 'C');
        $this->cursorY += 10;
    }

    /**
     * Render table header.
     *
     * @param  array<int, array{width: int, label: string, align: string}>  $columns
     */
    public function renderTableHeader(array $columns): void
    {
        $x = $this->margins['PL'];
        foreach ($columns as $column) {
            $this->renderTableCell($x, $this->cursorY, $column['width'], 8, $column['label'], $column['align'], 'rgb(220,220,220)', 10, 'B');
            $x += $column['width'];
        }
        $this->cursorY += 8;
    }

    /**
     * Render a row using the widths and alignment of its table columns.
     *
     * @param  array<int, array{width: int, label: string, align: string}>  $columns
     * @param  array<int, string|int>  $values
     * @param  array<int, float>  $fontSizes
     */
    public function renderTableRow(
        array $columns,
        array $values,
        float $height = 7,
        ?string $backgroundColor = null,
        array $fontSizes = [],
        string $fontStyle = '',
    ): void {
        $x = $this->margins['PL'];
        foreach ($columns as $index => $column) {
            $this->renderTableCell(
                $x,
                $this->cursorY,
                $column['width'],
                $height,
                (string) ($values[$index] ?? ''),
                $column['align'],
                $backgroundColor,
                $fontSizes[$index] ?? 10,
                $fontStyle,
            );
            $x += $column['width'];
        }

        $this->cursorY += $height;
    }

    /**
     * Check for page break and redraw header if necessary.
     *
     * @param  array<int, array{width: int, label: string, align: string}>  $columns
     */
    public function checkPageBreak(int $limit, array $columns): void
    {
        if ($this->cursorY > $limit) {
            $this->addPage();
            $this->renderTableHeader($columns);
        }
    }

    /**
     * Render signature section.
     */
    public function renderSignatures(string $userName): void
    {
        $y = $this->cursorY;
        if ($y > 240) {
            $this->addPage();
            $y = $this->cursorY;
        } else {
            $y += 25;
        }

        $this->drawLine(15, $y, 95, $y);
        $this->drawLine(115, $y, 195, $y);

        $this->setFont('helvetica', '', 10);
        $this->renderTextCell(__('Unterschrift Materialwart'), 15, $y + 2, 80, 5, 'C', 'T');
        $this->renderTextCell(__('Unterschrift Besteller (:name)', ['name' => $userName]), 115, $y + 2, 80, 5, 'C', 'T', clip: true, fit: true);
    }

    /**
     * Output the PDF.
     */
    public function output(string $filename): string
    {
        $this->document->setPDFFilename($filename);

        return $this->document->getOutPDFString();
    }

    /**
     * Add a rectangle to the current page.
     */
    private function drawRectangle(
        float $x,
        float $y,
        float $width,
        float $height,
        ?string $backgroundColor = null,
        string $lineColor = 'black',
        float $lineWidth = 0,
    ): void {
        $style = [
            'all' => [
                'lineWidth' => $lineWidth,
                'lineCap' => 'butt',
                'lineJoin' => 'miter',
                'dashArray' => [],
                'dashPhase' => 0,
                'lineColor' => $lineColor,
                'fillColor' => $backgroundColor ?? 'white',
            ],
        ];

        $this->document->page->addContent($this->document->graph->getRect(
            $x,
            $y,
            $width,
            $height,
            $backgroundColor === null ? 'D' : ($lineWidth === 0.0 ? 'F' : 'DF'),
            $style,
        ));
    }

    /**
     * Draw a line on the current page.
     */
    private function drawLine(float $startX, float $startY, float $endX, float $endY): void
    {
        $this->document->page->addContent($this->document->graph->getLine($startX, $startY, $endX, $endY, [
            'all' => [
                'lineWidth' => 0.2,
                'lineCap' => 'butt',
                'lineJoin' => 'miter',
                'dashArray' => [],
                'dashPhase' => 0,
                'lineColor' => 'black',
                'fillColor' => 'black',
            ],
        ]));
    }
}
