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
            'company_name'         => 'Fit Panther - We are your Health Partner',
            'company_email'        => 'nutrition@fitpanther.com',
            'company_phone'        => '+91 91765 43210',
            'company_website'      => 'https://food.animazon.in',
            'company_city'         => 'Erode',
            'company_state'        => 'Tamil Nadu',
            'company_country_code' => 'IND',
            'company_zip_code'     => '638011',
            'company_address'      => '789 Perundurai Road, Erode, Tamil Nadu 638011'
        ]);

        $envService = new EnvEditor();
        $envService->addData([
            'APP_NAME' => "Fit Panther - We are your Health Partner"
        ]);
        Artisan::call('optimize:clear');
    }
}
