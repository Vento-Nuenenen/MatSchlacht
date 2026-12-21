<?php

namespace App\Services\Pdf;

use App\Models\Order;

class PackingListPdf extends OrderPdfDocument
{
    protected function fileSuffix(): string
    {
        return 'packliste';
    }

    protected function relations(): array
    {
        return ['orderedItems.item.contents', 'role', 'user'];
    }

    protected function render(Order $order): void
    {
        $this->begin(__('Packliste'), __('Packliste (Inhalte)'), $order);

        $this->pdf->renderSectionTitle(__('Inhaltsübersicht'));

        $itemsWithContents = $order->orderedItems->filter(
            fn ($orderedItem): bool => $orderedItem->item->contents->isNotEmpty()
        );

        if ($itemsWithContents->isEmpty()) {
            $this->pdf->setFont('helvetica', 'I', 10);
            $this->pdf->renderTextCell(
                __('Keine Materialien mit Inhalten in dieser Bestellung gefunden.'),
                15,
                $this->pdf->currentY(),
                180,
                10,
                'L',
                'C',
                clip: true,
                fit: true,
            );

            return;
        }

        $columns = [
            ['width' => 150, 'label' => __('Material / Inhalt'), 'align' => 'L'],
            ['width' => 30, 'label' => __('Anzahl / Menge'), 'align' => 'C'],
        ];

        $this->pdf->renderTableHeader($columns);

        $fill = false;

        foreach ($itemsWithContents as $orderedItem) {
            $this->pdf->checkPageBreak(250, $columns);

            $this->pdf->renderTableRow(
                $columns,
                [$orderedItem->item->name, $orderedItem->quantity],
                backgroundColor: 'rgb(245,245,245)',
                fontStyle: 'B',
            );

            foreach ($orderedItem->item->contents as $content) {
                $this->pdf->checkPageBreak(250, $columns);
                $this->pdf->renderTableRow(
                    $columns,
                    ['    - '.$content->name, $content->quantity],
                    height: 6,
                    backgroundColor: $fill ? 'rgb(250,250,250)' : null,
                    fontSizes: [9, 9],
                );
                $fill = ! $fill;
            }
            $this->pdf->advanceY(2);
        }
    }
}
