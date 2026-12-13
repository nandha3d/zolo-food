<?php

namespace Database\Seeders;

use App\Enums\Status;
use App\Models\Item;
use App\Models\ItemExtra;
use Dipokhalder\EnvEditor\EnvEditor;
use Illuminate\Database\Seeder;

class ItemExtraTableSeeder extends Seeder
{
    public function run(): void
    {
        $envService = new EnvEditor();
        if ($envService->getValue('DEMO')) {
            $extras = [
                ['name' => 'Gluten-Free Prep', 'price' => 0],
                ['name' => 'Dairy-Free Prep', 'price' => 0],
                ['name' => 'Extra Grilled Protein (+50g)', 'price' => 70],
                ['name' => 'Extra Steamed Greens & Fiber', 'price' => 40],
            ];
            foreach (Item::all() as $item) {
                foreach ($extras as $ex) {
                    ItemExtra::updateOrCreate(
                        ['item_id' => $item->id, 'name' => $ex['name']],
                        ['price' => $ex['price'], 'status' => Status::ACTIVE]
                    );
                }
            }
        }
    }
}
