<?php

namespace Database\Seeders;

use App\Enums\Ask;
use App\Enums\ItemType;
use App\Enums\Status;
use App\Enums\TaxType;
use App\Models\Branch;
use App\Models\Coupon;
use App\Models\Item;
use App\Models\ItemAttribute;
use App\Models\ItemCategory;
use App\Models\ItemExtra;
use App\Models\ItemVariation;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

class FitPantherDemoSeeder extends Seeder
{
    /**
     * Configure INR, Asia/Kolkata, Erode branches, FitPanther healthy meals,
     * subscription plans, and FIT10 promo coupon idempotently.
     */
    public function run(): void
    {
        $this->call(CompanyTableSeeder::class);
        $this->call(SiteTableSeeder::class);

        // Update branches 1 & 2 to Erode, Tamil Nadu
        Branch::where('id', 1)->update([
            'name'      => 'Erode Main (FitPanther Kitchen)',
            'email'     => 'erode@food.animazon.in',
            'phone'     => '+919842212345',
            'latitude'  => 11.3410,
            'longitude' => 77.7172,
            'zone'      => json_encode('[{"lat":11.3800,"lng":77.6700},{"lat":11.3800,"lng":77.7600},{"lat":11.3000,"lng":77.7600},{"lat":11.3000,"lng":77.6700}]'),
            'city'      => 'Erode',
            'state'     => 'Tamil Nadu',
            'zip_code'  => '638001',
            'address'   => 'Perundurai Road, Erode, Tamil Nadu 638001',
            'status'    => Status::ACTIVE,
        ]);

        Branch::where('id', 2)->update([
            'name'      => 'Thindal - Perundurai Rd',
            'email'     => 'thindal@food.animazon.in',
            'phone'     => '+919842267890',
            'latitude'  => 11.3315,
            'longitude' => 77.6850,
            'zone'      => json_encode('[{"lat":11.3650,"lng":77.6500},{"lat":11.3650,"lng":77.7200},{"lat":11.2950,"lng":77.7200},{"lat":11.2950,"lng":77.6500}]'),
            'city'      => 'Erode',
            'state'     => 'Tamil Nadu',
            'zip_code'  => '638012',
            'address'   => 'Thindal Medu, Perundurai Road, Erode, Tamil Nadu 638012',
            'status'    => Status::ACTIVE,
        ]);

        // Create top FitPanther categories (sort 1 & 2)
        $alreadyHasFitCat = ItemCategory::whereIn('slug', ['fitpanther-meals', 'meal-subscriptions'])->exists();
        if (!$alreadyHasFitCat) {
            ItemCategory::query()->increment('sort', 2);
        }

        $mealsCat = $this->upsertCategory(
            'FitPanther Meals',
            'fitpanther-meals',
            1,
            'Chef-cooked, high-protein, macro-portioned healthy meals.',
            'house_special_salads.png'
        );

        $subsCat = $this->upsertCategory(
            'Meal Subscriptions',
            'meal-subscriptions',
            2,
            'Trial, Weekly, and Monthly healthy meal plans with 4-week rotating menus.',
            'seafood_entrees.png'
        );

        // Scale legacy USD demo items (< 50) to realistic INR and unfeature them
        $fitSlugs = [
            'royal-flank-steak',
            'berry-glazed-salmon',
            'wild-rice-chicken-bowl',
            'turkey-macro-lean-burger',
            'sesame-veggie-bowl',
            'lavender-tofu-salad',
            'amethyst-protein-shake',
            'trial-meal-plan',
            'weekly-meal-plan',
            'monthly-meal-plan',
        ];

        Item::whereNotIn('slug', $fitSlugs)->get()->each(function (Item $item) {
            $updates = ['is_featured' => Ask::NO];
            if ((float) $item->price > 0 && (float) $item->price < 50) {
                $updates['price'] = max(50, round(((float) $item->price * 60) / 10) * 10);
            }
            $item->update($updates);
        });

        ItemVariation::whereHas('item', fn ($q) => $q->whereNotIn('slug', $fitSlugs))
            ->where('price', '>', 0)
            ->where('price', '<', 50)
            ->get()
            ->each(function (ItemVariation $v) {
                $v->update(['price' => max(20, round(((float) $v->price * 60) / 10) * 10)]);
            });

        ItemExtra::whereHas('item', fn ($q) => $q->whereNotIn('slug', $fitSlugs))
            ->where('price', '>', 0)
            ->where('price', '<', 50)
            ->get()
            ->each(function (ItemExtra $e) {
                $e->update(['price' => max(20, round(((float) $e->price * 60) / 10) * 10)]);
            });

        // Attributes for FitPanther items
        $portionAttr = ItemAttribute::firstOrCreate(
            ['name' => 'Portion & Protein'],
            ['status' => Status::ACTIVE]
        );
        $planPrefAttr = ItemAttribute::firstOrCreate(
            ['name' => 'Meal Plan Preference'],
            ['status' => Status::ACTIVE]
        );

        // 7 FitPanther signature healthy meals
        $meals = [
            [
                'name'        => 'Royal Flank Steak',
                'slug'        => 'royal-flank-steak',
                'price'       => 320,
                'type'        => ItemType::NON_VEG,
                'image'       => 'pepper_steak_with_onions.png',
                'description' => '610 kcal | 48g Protein | 38g Carbs | 22g Fat — Chef-seared lean flank steak with herb-roasted veggies and macro-portioned sides.',
                'caution'     => 'High Protein • Gluten-Free Option • Contains Trace Soy',
            ],
            [
                'name'        => 'Berry Glazed Salmon',
                'slug'        => 'berry-glazed-salmon',
                'price'       => 350,
                'type'        => ItemType::NON_VEG,
                'image'       => 'salmon_with_mix_vegetables.png',
                'description' => '520 kcal | 44g Protein | 34g Carbs | 19g Fat — Omega-3 rich grilled salmon fillet finished with low-sugar berry reduction and greens.',
                'caution'     => 'Omega-3 Rich • Contains Fish • Dairy-Free',
            ],
            [
                'name'        => 'Wild Rice Chicken Bowl',
                'slug'        => 'wild-rice-chicken-bowl',
                'price'       => 250,
                'type'        => ItemType::NON_VEG,
                'image'       => 'plain_grilled_chicken.png',
                'description' => '495 kcal | 45g Protein | 46g Carbs | 12g Fat — Char-grilled herb chicken breast over nutty wild rice and steamed seasonal vegetables.',
                'caution'     => 'Lean Muscle Meal • Gluten-Free • Dairy-Free',
            ],
            [
                'name'        => 'Turkey Macro Lean Burger',
                'slug'        => 'turkey-macro-lean-burger',
                'price'       => 280,
                'type'        => ItemType::NON_VEG,
                'image'       => 'american_bbq_single.png',
                'description' => '540 kcal | 40g Protein | 42g Carbs | 16g Fat — High-protein seasoned lean patty on a whole-wheat bun with crisp greens.',
                'caution'     => 'Whole-Wheat Bun • Contains Gluten (Bun-Free Lettuce Wrap Available)',
            ],
            [
                'name'        => 'Sesame Veggie Bowl',
                'slug'        => 'sesame-veggie-bowl',
                'price'       => 220,
                'type'        => ItemType::VEG,
                'image'       => 'mix_vegetables_salad.png',
                'description' => '410 kcal | 22g Protein | 52g Carbs | 11g Fat — Roasted seasonal vegetables, edamame, and roasted sesame dressing over brown rice.',
                'caution'     => '100% Vegetarian • Contains Sesame • Dairy-Free',
            ],
            [
                'name'        => 'Lavender Tofu Salad',
                'slug'        => 'lavender-tofu-salad',
                'price'       => 230,
                'type'        => ItemType::VEG,
                'image'       => 'poached_pear_salad.png',
                'description' => '410 kcal | 26g Protein | 30g Carbs | 18g Fat — Herb-marinated grilled tofu over crunchy garden greens with light citrus vinaigrette.',
                'caution'     => 'Plant-Based Protein • Contains Soy • Gluten-Free',
            ],
            [
                'name'        => 'Amethyst Protein Shake',
                'slug'        => 'amethyst-protein-shake',
                'price'       => 180,
                'type'        => ItemType::VEG,
                'image'       => 'Iced_coffee.png',
                'description' => '320 kcal | 30g Protein | 28g Carbs | 6g Fat — Antioxidant berry blend with 30g clean whey isolate for post-workout recovery.',
                'caution'     => 'Post-Workout Recovery • Contains Whey / Dairy (Almond Milk Option)',
            ],
        ];

        foreach ($meals as $idx => $m) {
            $item = $this->upsertItem($mealsCat->id, $m, $idx + 1);
            $this->syncVariations($item, $portionAttr->id, [
                ['name' => 'Standard Portion', 'price' => 0],
                ['name' => 'High-Protein (+50g)', 'price' => 80],
            ]);
            $this->syncExtras($item, [
                ['name' => 'Gluten-Free Prep', 'price' => 0],
                ['name' => 'Dairy-Free Prep', 'price' => 0],
                ['name' => 'Extra Grilled Protein', 'price' => 70],
                ['name' => 'Extra Avocado / Healthy Fats', 'price' => 60],
            ]);
        }

        // 3 FitPanther Meal Subscription Plans
        $plans = [
            [
                'name'        => 'Trial Meal Plan (1 Meal)',
                'slug'        => 'trial-meal-plan',
                'price'       => 250,
                'type'        => ItemType::VEG,
                'image'       => 'roasted_salmon_salad.png',
                'description' => 'Experience FitPanther macro-portioned chef meals with a 1-day Trial Plan (₹250/meal). Freshly cooked and delivered hot in Erode.',
                'caution'     => 'Select Non-Veg / Veg / High-Protein below • Scheduled Lunch or Dinner Slot',
                'hp_add'      => 50,
            ],
            [
                'name'        => 'Weekly Meal Plan (6 Days)',
                'slug'        => 'weekly-meal-plan',
                'price'       => 1320,
                'type'        => ItemType::VEG,
                'image'       => 'plain_grilled_chicken.png',
                'description' => '6-day rotating healthy meal subscription (₹220/meal). Zero menu fatigue with chef-curated Week 1-4 menus. Pause or swap anytime.',
                'caution'     => 'Save ₹180 vs Trial • Free Delivery in Erode • Custom Dietary Exclusions Included',
                'hp_add'      => 240,
            ],
            [
                'name'        => 'Monthly Meal Plan (24 Days)',
                'slug'        => 'monthly-meal-plan',
                'price'       => 4800,
                'type'        => ItemType::VEG,
                'image'       => 'salmon_with_mix_vegetables.png',
                'description' => '24-day complete fitness meal transformation (₹200/meal). Tailored for Weight Loss or Muscle Gain with macro tracking on every box.',
                'caution'     => 'Best Value — Save ₹1,200/month • Free Delivery in Erode • Priority Slot Selection',
                'hp_add'      => 720,
            ],
        ];

        foreach ($plans as $idx => $p) {
            $item = $this->upsertItem($subsCat->id, $p, $idx + 1);
            $this->syncVariations($item, $planPrefAttr->id, [
                ['name' => 'Standard (Non-Veg)', 'price' => 0],
                ['name' => 'Pure Vegetarian', 'price' => 0],
                ['name' => 'High-Protein Muscle Gain', 'price' => $p['hp_add']],
            ]);
            $this->syncExtras($item, [
                ['name' => 'Gluten-Free Exclusion', 'price' => 0],
                ['name' => 'Dairy-Free Exclusion', 'price' => 0],
            ]);
        }

        // FitPanther Welcome Coupon
        $coupon = Coupon::updateOrCreate(
            ['code' => 'FIT10'],
            [
                'name'             => 'FitPanther Welcome 10%',
                'discount'         => '10.00',
                'discount_type'    => TaxType::PERCENTAGE,
                'start_date'       => Carbon::now()->subDay(),
                'end_date'         => Carbon::now()->addDays(365),
                'minimum_order'    => '200.00',
                'maximum_discount' => '500.00',
                'limit_per_user'   => '5',
            ]
        );
        if ($coupon->getMedia('coupon')->isEmpty()) {
            $couponImg = public_path('/images/seeder/coupon/fairy.png');
            if (file_exists($couponImg)) {
                $coupon->addMedia($couponImg)->preservingOriginal()->toMediaCollection('coupon');
            }
        }

        Artisan::call('optimize:clear');
    }

    private function upsertCategory(string $name, string $slug, int $sort, string $desc, string $imageFile): ItemCategory
    {
        $cat = ItemCategory::updateOrCreate(
            ['slug' => $slug],
            [
                'name'        => $name,
                'description' => $desc,
                'status'      => Status::ACTIVE,
                'sort'        => $sort,
            ]
        );
        if ($cat->getMedia('item-category')->isEmpty()) {
            $path = public_path('/images/seeder/item-category/' . $imageFile);
            if (file_exists($path)) {
                $cat->addMedia($path)->preservingOriginal()->toMediaCollection('item-category');
            }
        }
        return $cat;
    }

    private function upsertItem(int $categoryId, array $data, int $order): Item
    {
        $item = Item::updateOrCreate(
            ['slug' => $data['slug']],
            [
                'name'             => $data['name'],
                'item_category_id' => $categoryId,
                'price'            => $data['price'],
                'status'           => Status::ACTIVE,
                'tax_id'           => 1,
                'item_type'        => $data['type'],
                'order'            => $order,
                'is_featured'      => Ask::YES,
                'caution'          => $data['caution'],
                'description'      => $data['description'],
            ]
        );
        if ($item->getMedia('item')->isEmpty()) {
            $path = public_path('/images/seeder/item/' . $data['image']);
            if (file_exists($path)) {
                $item->addMedia($path)->preservingOriginal()->toMediaCollection('item');
            }
        }
        return $item;
    }

    private function syncVariations(Item $item, int $attrId, array $rows): void
    {
        foreach ($rows as $row) {
            ItemVariation::updateOrCreate(
                [
                    'item_id'           => $item->id,
                    'item_attribute_id' => $attrId,
                    'name'              => $row['name'],
                ],
                [
                    'price'  => $row['price'],
                    'status' => Status::ACTIVE,
                ]
            );
        }
    }

    private function syncExtras(Item $item, array $rows): void
    {
        foreach ($rows as $row) {
            ItemExtra::updateOrCreate(
                [
                    'item_id' => $item->id,
                    'name'    => $row['name'],
                ],
                [
                    'price'  => $row['price'],
                    'status' => Status::ACTIVE,
                ]
            );
        }
    }
}
