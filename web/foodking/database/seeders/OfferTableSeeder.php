<?php

namespace Database\Seeders;

use App\Models\Offer;
use Dipokhalder\EnvEditor\EnvEditor;
use Illuminate\Database\Seeder;
use App\Enums\Status;
use Carbon\Carbon;
use Illuminate\Support\Str;

class OfferTableSeeder extends Seeder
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
            $offers = [
                [
                    'name'       => 'High-Protein Weekly Specials',
                    'slug'       => Str::slug('High-Protein Weekly Specials'),
                    'amount'     => '10.00',
                    'status'     => Status::ACTIVE,
                    'start_date' => now(),
                    'end_date'   => Carbon::now()->addDay(365),
                    'created_at' => now(),
                    'updated_at' => now()
                ],
                [
                    'name'       => 'Clean Eating Transformation Deals',
                    'slug'       => Str::slug('Clean Eating Transformation Deals'),
                    'amount'     => '15.00',
                    'status'     => Status::ACTIVE,
                    'start_date' => now(),
                    'end_date'   => Carbon::now()->addDay(365),
                    'created_at' => now(),
                    'updated_at' => now()
                ]
            ];

            foreach ($offers as $offer) {
                $offerObject = Offer::create($offer);
                if (file_exists(
                    public_path('/images/seeder/offer/' . strtolower(str_replace(' ', '_', $offer['name'])) . '.png')
                )) {
                    $offerObject->addMedia(
                        public_path(
                            '/images/seeder/offer/' . strtolower(str_replace(' ', '_', $offer['name'])) . '.png'
                        )
                    )->preservingOriginal()->toMediaCollection('offer');
                }
            }
        }
    }
}
