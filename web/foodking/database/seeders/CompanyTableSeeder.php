<?php

namespace Database\Seeders;


use Dipokhalder\EnvEditor\EnvEditor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Dipokhalder\Settings\Facades\Settings;

class CompanyTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Settings::group('company')->set([
            'company_name'         => 'Zolo Food - Healthy Meal Ordering & Delivery',
            'company_email'        => 'info@food.animazon.in',
            'company_phone'        => '+919842212345',
            'company_website'      => 'https://food.animazon.in',
            'company_city'         => 'Erode',
            'company_state'        => 'Tamil Nadu',
            'company_country_code' => 'IND',
            'company_zip_code'     => '638001',
            'company_address'      => 'Perundurai Road, Erode, Tamil Nadu 638001, India'
        ]);

        $envService = new EnvEditor();
        $envService->addData([
            'APP_NAME' => "Zolo Food - Healthy Meal Ordering & Delivery"
        ]);
        Artisan::call('optimize:clear');
    }
}
