<?php

namespace Database\Seeders;

use App\Enums\Ask;
use App\Enums\Status;
use App\Enums\TaxType;
use App\Models\Address;
use App\Models\Branch;
use App\Models\Coupon;
use App\Models\Item;
use App\Models\ItemAddon;
use App\Models\ItemAttribute;
use App\Models\ItemCategory;
use App\Models\ItemExtra;
use App\Models\ItemVariation;
use App\Models\KioskMachine;
use App\Models\OfferItem;
use App\Models\OrderAddress;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class FitPantherDemoSeeder extends Seeder
{
    /**
     * Configure INR, Asia/Kolkata, Tamil Nadu Erode branches/users/addresses,
     * purge legacy default FoodKing fast-food items, and sync all Fit Panther menu items.
     */
    public function run(): void
    {
        $this->call(CompanyTableSeeder::class);
        $this->call(SiteTableSeeder::class);
        $this->call(SocialMediaTableSeeder::class);

        // 1. Branches -> Erode, Tamil Nadu
        Branch::where('id', 1)->update([
            'name'      => 'Erode Main (Fit Panther Kitchen)',
            'email'     => 'erode@food.animazon.in',
            'phone'     => '+91 91765 43210',
            'latitude'  => 11.3410,
            'longitude' => 77.7172,
            'zone'      => json_encode('[{"lat":11.4200,"lng":77.6000},{"lat":11.4200,"lng":77.8200},{"lat":11.2600,"lng":77.8200},{"lat":11.2600,"lng":77.6000}]'),
            'city'      => 'Erode',
            'state'     => 'Tamil Nadu',
            'zip_code'  => '638011',
            'address'   => '789 Perundurai Road, Erode, Tamil Nadu 638011',
            'status'    => Status::ACTIVE,
        ]);

        Branch::where('id', 2)->update([
            'name'      => 'Thindal - Perundurai Rd',
            'email'     => 'thindal@food.animazon.in',
            'phone'     => '+91 98422 67890',
            'latitude'  => 11.3315,
            'longitude' => 77.6850,
            'zone'      => json_encode('[{"lat":11.4000,"lng":77.6000},{"lat":11.4000,"lng":77.7800},{"lat":11.2800,"lng":77.7800},{"lat":11.2800,"lng":77.6000}]'),
            'city'      => 'Erode',
            'state'     => 'Tamil Nadu',
            'zip_code'  => '638012',
            'address'   => 'Thindal Medu, Perundurai Road, Erode, Tamil Nadu 638012',
            'status'    => Status::ACTIVE,
        ]);

        // 2. Localize legacy seeded users, addresses & kiosks to Tamil names in Erode, TN
        $userRenames = [
            'admin@example.com'           => ['name' => 'Senthil Nathan',      'phone' => '9842210001', 'username' => 'admin'],
            'walkingcustomer@example.com' => ['name' => 'Erode Walk-in Customer', 'phone' => '9842210002', 'username' => 'default-customer'],
            'customer@example.com'        => ['name' => 'Karthik Selvam',      'phone' => '9842210003', 'username' => 'karthik-selvam'],
            'deliveryboy@example.com'     => ['name' => 'Vignesh Murugan',     'phone' => '9842210004', 'username' => 'vignesh-murugan'],
            'heron@example.com'           => ['name' => 'Aravind Kumar',       'phone' => '9842210005', 'username' => 'aravind-kumar'],
            'nurmahmud@example.com'       => ['name' => 'Saravanan Raj',       'phone' => '9842210006', 'username' => 'saravanan-raj'],
            'branchmanager@example.com'   => ['name' => 'Priya Dharshini',     'phone' => '9842210007', 'username' => 'priya-dharshini'],
            'shohag@example.com'          => ['name' => 'Anitha Baskaran',     'phone' => '9842210008', 'username' => 'anitha-baskaran'],
            'posoperator@example.com'     => ['name' => 'Kavitha Subramanian', 'phone' => '9842210009', 'username' => 'kavitha-subramanian'],
            'sahataz@example.com'         => ['name' => 'Deepak Chinnasamy',   'phone' => '9842210010', 'username' => 'deepak-chinnasamy'],
            'stuff@example.com'           => ['name' => 'Muthuvel Rajan',      'phone' => '9842210011', 'username' => 'muthuvel-rajan'],
            'kala@example.com'            => ['name' => 'Tamilarasan Mani',    'phone' => '9842210012', 'username' => 'tamilarasan-mani'],
            'waiter@example.com'          => ['name' => 'Surya Prakash',       'phone' => '9842210013', 'username' => 'surya-prakash'],
            'chef@example.com'            => ['name' => 'Chef Velmurugan',     'phone' => '9842210014', 'username' => 'velmurugan-chef'],
        ];
        foreach ($userRenames as $email => $attrs) {
            User::where('email', $email)->update([
                'name'         => $attrs['name'],
                'phone'        => $attrs['phone'],
                'country_code' => '+91',
            ]);
        }

        // Convert any Dhaka/Mirpur/Gulshan addresses & order_addresses to Erode, Tamil Nadu
        Address::where('address', 'like', '%Dhaka%')
            ->orWhere('address', 'like', '%Bangladesh%')
            ->orWhere('apartment', 'like', '%Mirpur%')
            ->orWhere('apartment', 'like', '%Gulshan%')
            ->update([
                'address'   => '789 Perundurai Road, Erode, Tamil Nadu 638011',
                'apartment' => 'VOC Park Nagar, Erode',
                'latitude'  => '11.3410',
                'longitude' => '77.7172',
            ]);

        OrderAddress::where('address', 'like', '%Dhaka%')
            ->orWhere('address', 'like', '%Bangladesh%')
            ->orWhere('apartment', 'like', '%Mirpur%')
            ->orWhere('apartment', 'like', '%Gulshan%')
            ->update([
                'address'   => '789 Perundurai Road, Erode, Tamil Nadu 638011',
                'apartment' => '15 VOC Park Street, Erode',
                'latitude'  => '11.3422',
                'longitude' => '77.7210',
            ]);

        KioskMachine::where('username', 'mirpur1')->update(['username' => 'erode1']);
        KioskMachine::where('username', 'gulshan1')->update(['username' => 'thindal1']);

        // 3. Seed/update ONLY Fit Panther categories & remove all non-FitPanther categories/items
        $catSeeder = new ItemCategoryTableSeeder();
        $fitCatSlugs = array_column($catSeeder->categories, 'slug');
        $catSeeder->run();
        $catMap = ItemCategory::whereIn('slug', $fitCatSlugs)->pluck('id', 'slug')->toArray();

        $catalog = ItemTableSeeder::catalog();
        $fitItemSlugs = array_column($catalog, 'slug');

        // Clear child references pointing to legacy items; force-delete unreferenced fast-food items and soft-delete order-referenced ones
        $legacyIds = Item::withTrashed()->whereNotIn('slug', $fitItemSlugs)->pluck('id')->all();
        if (!empty($legacyIds)) {
            DB::table('offer_items')->whereIn('item_id', $legacyIds)->delete();
            DB::table('item_addons')->whereIn('item_id', $legacyIds)->orWhereIn('addon_item_id', $legacyIds)->delete();
            DB::table('item_variations')->whereIn('item_id', $legacyIds)->delete();
            DB::table('item_extras')->whereIn('item_id', $legacyIds)->delete();
            DB::table('rotating_menu_schedules')->whereIn('item_id', $legacyIds)->update(['item_id' => null]);
            foreach ($legacyIds as $oldId) {
                $hasOrderRef = DB::table('order_items')->where('item_id', $oldId)->exists();
                if ($hasOrderRef) {
                    Item::withTrashed()->where('id', $oldId)->update(['status' => Status::INACTIVE, 'is_featured' => Ask::NO]);
                    Item::where('id', $oldId)->delete();
                } else {
                    Item::withTrashed()->where('id', $oldId)->forceDelete();
                }
            }
        }

        // Deactivate or remove legacy FoodKing categories cleanly without violating item FKs
        $legacyCats = ItemCategory::whereNotIn('slug', $fitCatSlugs)->get();
        foreach ($legacyCats as $cat) {
            $hasAnyItem = DB::table('items')->where('item_category_id', $cat->id)->exists();
            if (!$hasAnyItem) {
                $cat->delete();
            } else {
                $cat->update(['status' => Status::INACTIVE, 'sort' => 999]);
            }
        }

        $portionAttr = ItemAttribute::firstOrCreate(
            ['name' => 'Portion & Protein'],
            ['status' => Status::ACTIVE]
        );
        $planPrefAttr = ItemAttribute::firstOrCreate(
            ['name' => 'Meal Plan Preference'],
            ['status' => Status::ACTIVE]
        );

        foreach ($catalog as $idx => $row) {
            $catId = $catMap[$row['category_slug']] ?? reset($catMap);
            $item = Item::withTrashed()->updateOrCreate(
                ['slug' => $row['slug']],
                [
                    'name'             => $row['name'],
                    'item_category_id' => $catId,
                    'price'            => $row['price'],
                    'status'           => Status::ACTIVE,
                    'tax_id'           => 2,
                    'item_type'        => $row['type'],
                    'order'            => $idx + 1,
                    'is_featured'      => $row['featured'],
                    'caution'          => $row['caution'],
                    'description'      => $row['description'],
                    'deleted_at'       => null,
                ]
            );
            $imgPath = public_path('/images/seeder/item/' . $row['image']);
            if ($item->getMedia('item')->isEmpty() && file_exists($imgPath)) {
                $item->addMedia($imgPath)->preservingOriginal()->toMediaCollection('item');
            }

            if ($row['category_slug'] === 'meal-subscriptions') {
                $hpAdd = str_contains($row['slug'], 'monthly') ? 720 : (str_contains($row['slug'], 'weekly') ? 240 : 160);
                $this->syncVariations($item, $planPrefAttr->id, [
                    ['name' => 'Standard (Non-Veg)', 'price' => 0],
                    ['name' => 'Pure Vegetarian', 'price' => 0],
                    ['name' => 'High-Protein Muscle Gain', 'price' => $hpAdd],
                ]);
                $this->syncExtras($item, [
                    ['name' => 'Gluten-Free Prep', 'price' => 0],
                    ['name' => 'Dairy-Free Prep', 'price' => 0],
                ]);
            } else {
                $this->syncVariations($item, $portionAttr->id, [
                    ['name' => 'Standard Portion', 'price' => 0],
                    ['name' => 'High-Protein (+50g)', 'price' => 80],
                ]);
                $this->syncExtras($item, [
                    ['name' => 'Gluten-Free Prep', 'price' => 0],
                    ['name' => 'Dairy-Free Prep', 'price' => 0],
                    ['name' => 'Extra Grilled Protein (+50g)', 'price' => 70],
                    ['name' => 'Extra Steamed Greens & Fiber', 'price' => 40],
                ]);
            }
        }

        // Update Offer titles & link only FitPanther items
        $this->call(OfferItemTableSeeder::class);

        // 4. Promo Coupons matching website (PURPLE15 + FIT10)
        $coupons = [
            ['code' => 'PURPLE15', 'name' => 'Fit Panther First Order 15% Off', 'discount' => '15.00'],
            ['code' => 'FIT10',    'name' => 'Fit Panther Welcome 10%',          'discount' => '10.00'],
        ];
        foreach ($coupons as $cp) {
            $coupon = Coupon::updateOrCreate(
                ['code' => $cp['code']],
                [
                    'name'             => $cp['name'],
                    'discount'         => $cp['discount'],
                    'discount_type'    => TaxType::PERCENTAGE,
                    'start_date'       => Carbon::now()->subDay(),
                    'end_date'         => Carbon::now()->addDays(365),
                    'minimum_order'    => '200.00',
                    'maximum_discount' => '500.00',
                    'limit_per_user'   => '5',
                ]
            );
            $couponImg = public_path('/images/seeder/coupon/fairy.png');
            if ($coupon->getMedia('coupon')->isEmpty() && file_exists($couponImg)) {
                $coupon->addMedia($couponImg)->preservingOriginal()->toMediaCollection('coupon');
            }
        }

        Artisan::call('optimize:clear');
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
