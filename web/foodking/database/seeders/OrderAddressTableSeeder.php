<?php

namespace Database\Seeders;

use App\Models\OrderAddress;
use Dipokhalder\EnvEditor\EnvEditor;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class OrderAddressTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $envService = new EnvEditor();
        if ($envService->getValue('DEMO')) {
            OrderAddress::insert([
                [
                    'order_id'   => 1,
                    'user_id'    => 3,
                    'label'      => "Home",
                    'address'    => "789 Perundurai Road, Erode, Tamil Nadu 638011",
                    'apartment'  => "15, VOC Park Street",
                    'latitude'   => "11.3422",
                    'longitude'  => "77.7210",
                    'created_at' => now(),
                    'updated_at' => now()
                ],
                [
                    'order_id'   => 2,
                    'user_id'    => 3,
                    'label'      => "Home",
                    'address'    => "789 Perundurai Road, Erode, Tamil Nadu 638011",
                    'apartment'  => "15, VOC Park Street",
                    'latitude'   => "11.3422",
                    'longitude'  => "77.7210",
                    'created_at' => now(),
                    'updated_at' => now()
                ],
                [
                    'order_id'   => 3,
                    'user_id'    => 3,
                    'label'      => "Home",
                    'address'    => "789 Perundurai Road, Erode, Tamil Nadu 638011",
                    'apartment'  => "15, VOC Park Street",
                    'latitude'   => "11.3422",
                    'longitude'  => "77.7210",
                    'created_at' => now(),
                    'updated_at' => now()
                ],
                [
                    'order_id'   => 4,
                    'user_id'    => 3,
                    'label'      => "Work",
                    'address'    => "Thindal Medu, Erode, Tamil Nadu 638012",
                    'apartment'  => "88, Thindal Ring Road",
                    'latitude'   => "11.3315",
                    'longitude'  => "77.6850",
                    'created_at' => now(),
                    'updated_at' => now()
                ]
            ]);
        }
    }
}
