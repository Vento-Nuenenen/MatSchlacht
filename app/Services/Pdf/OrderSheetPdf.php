<?php

namespace App\Services\Pdf;

use App\Models\Order;
use App\Models\OrderedItem;
use App\Models\StorageUnit;
use App\Services\ComponentManager;
use Illuminate\Support\Collection;

class OrderSheetPdf extends OrderPdfDocument
{
    protected function fileSuffix(): string
    {
        return 'auftragsliste';
    }

    protected function relations(): array
    {
        $relations = ['orderedItems.item', 'role', 'user', 'itemCollections'];

        if ($this->isStorageEnabled()) {
            $relations[] = 'orderedItems.item.stocks.storageUnit.'.StorageUnit::ANCESTORS;
        }

        return $relations;
    }

    protected function render(Order $order): void
    {
        $this->begin(__('Auftragsliste'), __('Auftragsliste'), $order);

        $this->pdf->renderSectionTitle(__('Materialkollektionen'));

        if ($order->itemCollections->isNotEmpty()) {
            $collections = $order->itemCollections->groupBy('id')->map(function ($group): string {
                $count = $group->count();

                return $count > 1 ? $group->first()->name.' ('.$count.'x)' : (string) $group->first()->name;
            })->implode(', ');
            $this->pdf->renderFlowingText($collections, 15, 180);
        } else {
            $this->pdf->setFont('helvetica', '', 10);
            $this->pdf->renderTextCell(__('Es wurden keine Materialkollektionen angefordert.'), 15, $this->pdf->currentY(), 180, 7, 'L', 'C');
            $this->pdf->advanceY(7);
        }
        $this->pdf->advanceY(5);

        $this->pdf->renderSectionTitle(__('Ausgegebene Materialien'));

        $isStorageEnabled = $this->isStorageEnabled();

        $columns = $isStorageEnabled
            ? [
                ['width' => 12, 'label' => __('Pos.'), 'align' => 'C'],
                ['width' => 63, 'label' => __('Bezeichnung'), 'align' => 'L'],
                ['width' => 65, 'label' => __('Lagerplatz'), 'align' => 'L'],
                ['width' => 20, 'label' => __('Bestellt'), 'align' => 'C'],
                ['width' => 20, 'label' => __('Ausgeg.'), 'align' => 'C'],
            ]
            : [
                ['width' => 15, 'label' => __('Pos.'), 'align' => 'C'],
                ['width' => 105, 'label' => __('Bezeichnung'), 'align' => 'L'],
                ['width' => 30, 'label' => __('Bestellt'), 'align' => 'C'],
                ['width' => 30, 'label' => __('Ausgegeben'), 'align' => 'C'],
            ];

        $this->pdf->renderTableHeader($columns);

        $fill = false;
        $orderedItems = $isStorageEnabled ? $this->sortByStoragePath($order->orderedItems) : $order->orderedItems->values();

        foreach ($orderedItems as $index => $orderedItem) {
            $this->pdf->checkPageBreak(250, $columns);

            $values = [$index + 1, $orderedItem->item->name];
            if ($isStorageEnabled) {
                $values[] = $this->storageLabel($orderedItem);
            }

            $values[] = $orderedItem->quantity;
            $values[] = '';
            $fontSizes = $isStorageEnabled ? [10, 10, 8, 10, 10] : [10, 10, 10, 10];
            $this->pdf->renderTableRow(
                $columns,
                $values,
                backgroundColor: $fill ? 'rgb(250,250,250)' : null,
                fontSizes: $fontSizes,
            );
            $fill = ! $fill;
        }

        $this->pdf->renderSignatures($order->user->fullName());
    }

    protected function isStorageEnabled(): bool
    {
        return app(ComponentManager::class)->isEnabled('storage');
    }

    /**
     * Sort the ordered items by their first bin, so items stored close to each other follow each other.
     * Items without a bin come last, sorted by name.
     *
     * @param  Collection<int, OrderedItem>  $orderedItems
     * @return Collection<int, OrderedItem>
     */
    public function sortByStoragePath(Collection $orderedItems): Collection
    {
        return $orderedItems->sort(function (OrderedItem $first, OrderedItem $second): int {
            $firstBin = $first->item->primaryStorageUnit();
            $secondBin = $second->item->primaryStorageUnit();

            if ($firstBin === null || $secondBin === null) {
                return [$firstBin === null, $first->item->name] <=> [$secondBin === null, $second->item->name];
            }

            return StorageUnit::compareByPath($firstBin, $secondBin) ?: strnatcasecmp($first->item->name, $second->item->name);
        })->values();
    }

    protected function storageLabel(OrderedItem $orderedItem): string
    {
        $bin = $orderedItem->item->primaryStorageUnit();

        if ($bin === null) {
            return '–';
        }

        $furtherBins = $orderedItem->item->stocks->count() - 1;

        return $bin->path().($furtherBins > 0 ? " (+{$furtherBins})" : '');
    }
}
