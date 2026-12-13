<?php

namespace Database\Seeders;

use App\Models\Item;
use App\Models\OfferItem;
use Dipokhalder\EnvEditor\EnvEditor;
use Illuminate\Database\Seeder;

class OfferItemTableSeeder extends Seeder
{
    public function run(): void
    {
        $envService = new EnvEditor();
        if ($envService->getValue('DEMO')) {
            $items = Item::orderBy('id')->take(6)->pluck('id')->all();
            foreach ($items as $idx => $itemId) {
                OfferItem::updateOrCreate(
                    ['offer_id' => $idx < 3 ? 1 : 2, 'item_id' => $itemId],
                    []
                );
            }
        }
    }
}
