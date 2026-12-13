<?php

namespace Database\Seeders;

use App\Models\Item;
use App\Models\ItemAddon;
use Dipokhalder\EnvEditor\EnvEditor;
use Illuminate\Database\Seeder;

class ItemAddonTableSeeder extends Seeder
{
    public function run(): void
    {
        $envService = new EnvEditor();
        if ($envService->getValue('DEMO')) {
            $salad = Item::where('slug', 'creamy-chicken-salad')->first();
            $vegSalad = Item::where('slug', 'creamy-paneer-salad')->first();
            foreach (Item::where('price', '<', 500)->take(10)->get() as $item) {
                $addonTarget = $item->item_type === \App\Enums\ItemType::VEG ? $vegSalad : $salad;
                if ($addonTarget && $addonTarget->id !== $item->id) {
                    ItemAddon::updateOrCreate(
                        ['item_id' => $item->id, 'addon_item_id' => $addonTarget->id],
                        ['addon_item_variation' => json_encode((object) [])]
                    );
                }
            }
        }
    }
}
