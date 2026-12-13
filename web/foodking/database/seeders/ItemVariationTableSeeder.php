<?php

namespace Database\Seeders;

use App\Enums\Status;
use App\Models\Item;
use App\Models\ItemAttribute;
use App\Models\ItemVariation;
use Dipokhalder\EnvEditor\EnvEditor;
use Illuminate\Database\Seeder;

class ItemVariationTableSeeder extends Seeder
{
    public function run(): void
    {
        $envService = new EnvEditor();
        if ($envService->getValue('DEMO')) {
            $attr = ItemAttribute::firstOrCreate(
                ['name' => 'Portion & Protein'],
                ['status' => Status::ACTIVE]
            );
            foreach (Item::all() as $item) {
                ItemVariation::updateOrCreate(
                    ['item_id' => $item->id, 'item_attribute_id' => $attr->id, 'name' => 'Standard Portion'],
                    ['price' => 0, 'status' => Status::ACTIVE]
                );
                ItemVariation::updateOrCreate(
                    ['item_id' => $item->id, 'item_attribute_id' => $attr->id, 'name' => 'High-Protein (+50g)'],
                    ['price' => 80, 'status' => Status::ACTIVE]
                );
            }
        }
    }
}
