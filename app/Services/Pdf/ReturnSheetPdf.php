<?php

namespace App\Services\Pdf;

use App\Models\Order;

class ReturnSheetPdf extends OrderPdfDocument
{
    protected function fileSuffix(): string
    {
        return 'rueckgabe';
    }

    protected function relations(): array
    {
        return ['orderedItems.item', 'role', 'user', 'itemCollections'];
    }

    protected function render(Order $order): void
    {
        $this->begin(__('Retourenliste'), __('Retourenliste'), $order);

        $this->pdf->renderSectionTitle(__('Retoure'));

        $columns = [
            ['width' => 12, 'label' => __('Pos.'), 'align' => 'C'],
            ['width' => 88, 'label' => __('Bezeichnung'), 'align' => 'L'],
            ['width' => 25, 'label' => __('Geliefert'), 'align' => 'C'],
            ['width' => 25, 'label' => __('Retourniert'), 'align' => 'C'],
            ['width' => 30, 'label' => __('Defekt'), 'align' => 'C'],
        ];

        $this->pdf->renderTableHeader($columns);

        $fill = false;
        foreach ($order->orderedItems as $index => $orderedItem) {
            $this->pdf->checkPageBreak(250, $columns);
            $this->pdf->renderTableRow($columns, [
                $index + 1,
                $orderedItem->item->name,
                $orderedItem->delivered,
                '',
                '',
            ], backgroundColor: $fill ? 'rgb(250,250,250)' : null);
            $fill = ! $fill;
        }

        $this->pdf->renderSignatures($order->user->fullName());
    }
}
