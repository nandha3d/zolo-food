<?php

namespace Database\Seeders;

use Dipokhalder\EnvEditor\EnvEditor;
use App\Enums\Status;
use App\Models\Branch;
use Illuminate\Database\Seeder;

class BranchTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Branch::create([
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

        $envService = new EnvEditor();
        if ($envService->getValue('DEMO')) {
            Branch::create([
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
        }
    }
}