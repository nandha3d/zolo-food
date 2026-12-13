<?php

namespace Database\Seeders;

use App\Enums\Ask;
use App\Models\Address;
use App\Enums\Role as EnumRole;
use Dipokhalder\EnvEditor\EnvEditor;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Enums\Status;

class UserTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $envService = new EnvEditor();
        $admin      = User::create([
            'name'              => 'Senthil Nathan',
            'email'             => 'admin@example.com',
            'phone'             => '9842210001',
            'username'          => 'admin',
            'email_verified_at' => now(),
            'password'          => bcrypt('123456'),
            'branch_id'         => 0,
            'status'            => Status::ACTIVE,
            'country_code'      => '+91',
            'is_guest'          => Ask::NO
        ]);
        $admin->assignRole(EnumRole::ADMIN);

        if ($envService->getValue('DEMO')) {
            Address::create([
                'label'     => 'Home',
                'address'   => '789 Perundurai Road, Erode, Tamil Nadu 638011',
                'apartment' => 'VOC Park Nagar',
                'latitude'  => '11.3410',
                'longitude' => '77.7172',
                'user_id'   => $admin->id,
            ]);
            Address::create([
                'label'     => 'Work',
                'address'   => 'Thindal Medu, Perundurai Road, Erode, Tamil Nadu 638012',
                'apartment' => 'Fit Panther Cloud Kitchen',
                'latitude'  => '11.3315',
                'longitude' => '77.6850',
                'user_id'   => $admin->id,
            ]);
        }

        $customer = User::create([
            'name'              => 'Erode Walk-in Customer',
            'email'             => 'walkingcustomer@example.com',
            'phone'             => '9842210002',
            'username'          => 'default-customer',
            'email_verified_at' => now(),
            'password'          => bcrypt('123456'),
            'branch_id'         => 0,
            'status'            => Status::ACTIVE,
            'country_code'      => '+91',
            'is_guest'          => Ask::NO
        ]);
        $customer->assignRole(EnumRole::CUSTOMER);

        if ($envService->getValue('DEMO')) {
            Address::create([
                'label'     => 'Home',
                'address'   => '14 Brough Road, Erode, Tamil Nadu 638001',
                'apartment' => 'Sampath Nagar',
                'latitude'  => '11.3448',
                'longitude' => '77.7240',
                'user_id'   => $customer->id,
            ]);
            Address::create([
                'label'     => 'Work',
                'address'   => '42 EVN Road, Erode, Tamil Nadu 638009',
                'apartment' => 'Surampatti Four Roads',
                'latitude'  => '11.3342',
                'longitude' => '77.7185',
                'user_id'   => $customer->id,
            ]);
        }

        if ($envService->getValue('DEMO')) {
            $customerOne = User::create([
                'name'              => 'Karthik Selvam',
                'email'             => 'customer@example.com',
                'phone'             => '9842210003',
                'username'          => 'karthik-selvam',
                'email_verified_at' => now(),
                'password'          => bcrypt('123456'),
                'branch_id'         => 0,
                'status'            => Status::ACTIVE,
                'country_code'      => '+91',
                'is_guest'          => Ask::NO
            ]);
            $customerOne->assignRole(EnumRole::CUSTOMER);
            Address::create([
                'label'     => 'Home',
                'address'   => '15 VOC Park Street, Erode, Tamil Nadu 638001',
                'apartment' => 'No. 15, Flat 3A',
                'latitude'  => '11.3422',
                'longitude' => '77.7210',
                'user_id'   => $customerOne->id,
            ]);
            Address::create([
                'label'     => 'Work',
                'address'   => '88 Thindal Ring Road, Erode, Tamil Nadu 638012',
                'apartment' => 'IT Park Block B',
                'latitude'  => '11.3298',
                'longitude' => '77.6881',
                'user_id'   => $customerOne->id,
            ]);
            Address::create([
                'label'     => 'Parents Home',
                'address'   => '21 Veerappanchatram Main Rd, Erode, Tamil Nadu 638004',
                'apartment' => 'Lotus Avenue',
                'latitude'  => '11.3560',
                'longitude' => '77.7090',
                'user_id'   => $customerOne->id,
            ]);

            $DeliveryBoyOne = User::create([
                'name'              => 'Vignesh Murugan',
                'email'             => 'deliveryboy@example.com',
                'phone'             => '9842210004',
                'username'          => 'vignesh-murugan',
                'email_verified_at' => now(),
                'password'          => bcrypt('123456'),
                'branch_id'         => 1,
                'status'            => Status::ACTIVE,
                'country_code'      => '+91',
                'is_guest'          => Ask::NO
            ]);
            $DeliveryBoyOne->assignRole(EnumRole::DELIVERY_BOY);
            Address::create([
                'label'     => 'Work',
                'address'   => '789 Perundurai Road, Erode, Tamil Nadu 638011',
                'apartment' => 'Dispatch Bay 1',
                'latitude'  => '11.3410',
                'longitude' => '77.7172',
                'user_id'   => $DeliveryBoyOne->id,
            ]);
            Address::create([
                'label'     => 'Home',
                'address'   => '19 Mettur Road, Erode, Tamil Nadu 638001',
                'apartment' => 'Sakthi Nagar',
                'latitude'  => '11.3485',
                'longitude' => '77.7160',
                'user_id'   => $DeliveryBoyOne->id,
            ]);

            $DeliveryBoyTwo = User::create([
                'name'              => 'Aravind Kumar',
                'email'             => 'aravind@example.com',
                'phone'             => '9842210005',
                'username'          => 'aravind-kumar',
                'email_verified_at' => now(),
                'password'          => bcrypt('123456'),
                'branch_id'         => 1,
                'status'            => Status::ACTIVE,
                'country_code'      => '+91',
                'is_guest'          => Ask::NO
            ]);
            $DeliveryBoyTwo->assignRole(EnumRole::DELIVERY_BOY);
            Address::create([
                'label'     => 'Work',
                'address'   => 'Perundurai Road, Erode, Tamil Nadu 638011',
                'apartment' => 'Dispatch Bay 2',
                'latitude'  => '11.3410',
                'longitude' => '77.7172',
                'user_id'   => $DeliveryBoyTwo->id,
            ]);

            $DeliveryBoyThree = User::create([
                'name'              => 'Saravanan Raj',
                'email'             => 'saravanan@example.com',
                'phone'             => '9842210006',
                'username'          => 'saravanan-raj',
                'email_verified_at' => now(),
                'password'          => bcrypt('123456'),
                'branch_id'         => 2,
                'status'            => Status::ACTIVE,
                'country_code'      => '+91',
                'is_guest'          => Ask::NO
            ]);
            $DeliveryBoyThree->assignRole(EnumRole::DELIVERY_BOY);
            Address::create([
                'label'     => 'Home',
                'address'   => 'Thindal Medu, Erode, Tamil Nadu 638012',
                'apartment' => 'Kaveri Street',
                'latitude'  => '11.3315',
                'longitude' => '77.6850',
                'user_id'   => $DeliveryBoyThree->id,
            ]);

            $employeeOne = User::create([
                'name'              => 'Priya Dharshini',
                'email'             => 'branchmanager@example.com',
                'phone'             => '9842210007',
                'username'          => 'priya-dharshini',
                'email_verified_at' => now(),
                'password'          => bcrypt('123456'),
                'branch_id'         => 1,
                'status'            => Status::ACTIVE,
                'country_code'      => '+91',
                'is_guest'          => Ask::NO
            ]);
            $employeeOne->assignRole(EnumRole::BRANCH_MANAGER);
            Address::create([
                'label'     => 'Home',
                'address'   => 'Sampath Nagar, Erode, Tamil Nadu 638011',
                'apartment' => 'Cross Cut Rd 4',
                'latitude'  => '11.3430',
                'longitude' => '77.7145',
                'user_id'   => $employeeOne->id,
            ]);

            $employeeTwo = User::create([
                'name'              => 'Anitha Baskaran',
                'email'             => 'anitha@example.com',
                'phone'             => '9842210008',
                'username'          => 'anitha-baskaran',
                'email_verified_at' => now(),
                'password'          => bcrypt('123456'),
                'branch_id'         => 2,
                'status'            => Status::ACTIVE,
                'country_code'      => '+91',
                'is_guest'          => Ask::NO
            ]);
            $employeeTwo->assignRole(EnumRole::BRANCH_MANAGER);
            Address::create([
                'label'     => 'Home',
                'address'   => 'Perundurai Rd, Thindal, Erode, Tamil Nadu 638012',
                'apartment' => 'Annai Nagar',
                'latitude'  => '11.3320',
                'longitude' => '77.6890',
                'user_id'   => $employeeTwo->id,
            ]);

            $posOperatorOne = User::create([
                'name'              => 'Kavitha Subramanian',
                'email'             => 'posoperator@example.com',
                'phone'             => '9842210009',
                'username'          => 'kavitha-subramanian',
                'email_verified_at' => now(),
                'password'          => bcrypt('123456'),
                'branch_id'         => 1,
                'status'            => Status::ACTIVE,
                'country_code'      => '+91',
                'is_guest'          => Ask::NO
            ]);
            $posOperatorOne->assignRole(EnumRole::POS_OPERATOR);
            Address::create([
                'label'     => 'Home',
                'address'   => 'Gandhiji Rd, Erode, Tamil Nadu 638001',
                'apartment' => 'Lakshmi Illam',
                'latitude'  => '11.3462',
                'longitude' => '77.7215',
                'user_id'   => $posOperatorOne->id,
            ]);

            $posOperatorTwo = User::create([
                'name'              => 'Deepak Chinnasamy',
                'email'             => 'deepak@example.com',
                'phone'             => '9842210010',
                'username'          => 'deepak-chinnasamy',
                'email_verified_at' => now(),
                'password'          => bcrypt('123456'),
                'branch_id'         => 2,
                'status'            => Status::ACTIVE,
                'country_code'      => '+91',
                'is_guest'          => Ask::NO
            ]);
            $posOperatorTwo->assignRole(EnumRole::POS_OPERATOR);
            Address::create([
                'label'     => 'Home',
                'address'   => 'Naseeyanur Rd, Thindal, Erode, Tamil Nadu 638012',
                'apartment' => 'Block 4',
                'latitude'  => '11.3301',
                'longitude' => '77.6840',
                'user_id'   => $posOperatorTwo->id,
            ]);

            $stuffOne = User::create([
                'name'              => 'Muthuvel Rajan',
                'email'             => 'stuff@example.com',
                'phone'             => '9842210011',
                'username'          => 'muthuvel-rajan',
                'email_verified_at' => now(),
                'password'          => bcrypt('123456'),
                'branch_id'         => 1,
                'status'            => Status::ACTIVE,
                'country_code'      => '+91',
                'is_guest'          => Ask::NO
            ]);
            $stuffOne->assignRole(EnumRole::STUFF);
            Address::create([
                'label'     => 'Home',
                'address'   => 'Kollampalayam, Erode, Tamil Nadu 638002',
                'apartment' => 'Housing Unit',
                'latitude'  => '11.3260',
                'longitude' => '77.7340',
                'user_id'   => $stuffOne->id,
            ]);

            $stuffTwo = User::create([
                'name'              => 'Tamilarasan Mani',
                'email'             => 'tamilarasan@example.com',
                'phone'             => '9842210012',
                'username'          => 'tamilarasan-mani',
                'email_verified_at' => now(),
                'password'          => bcrypt('123456'),
                'branch_id'         => 2,
                'status'            => Status::ACTIVE,
                'country_code'      => '+91',
                'is_guest'          => Ask::NO
            ]);
            $stuffTwo->assignRole(EnumRole::STUFF);
            Address::create([
                'label'     => 'Home',
                'address'   => 'Sathy Rd, Erode, Tamil Nadu 638003',
                'apartment' => 'Kumalan Kuttai',
                'latitude'  => '11.3510',
                'longitude' => '77.7210',
                'user_id'   => $stuffTwo->id,
            ]);

            $waiter = User::create([
                'name'              => 'Surya Prakash',
                'email'             => 'waiter@example.com',
                'phone'             => '9842210013',
                'username'          => 'surya-prakash',
                'email_verified_at' => now(),
                'password'          => bcrypt('123456'),
                'branch_id'         => 1,
                'status'            => Status::ACTIVE,
                'country_code'      => '+91',
                'is_guest'          => Ask::NO
            ]);
            $waiter->assignRole(EnumRole::WAITER);
            Address::create([
                'label'     => 'Home',
                'address'   => 'Chidambaram Colony, Erode, Tamil Nadu 638001',
                'apartment' => '3rd Street',
                'latitude'  => '11.3395',
                'longitude' => '77.7165',
                'user_id'   => $waiter->id,
            ]);

            $chef = User::create([
                'name'              => 'Chef Velmurugan',
                'email'             => 'chef@example.com',
                'phone'             => '9842210014',
                'username'          => 'velmurugan-chef',
                'email_verified_at' => now(),
                'password'          => bcrypt('123456'),
                'branch_id'         => 1,
                'status'            => Status::ACTIVE,
                'country_code'      => '+91',
                'is_guest'          => Ask::NO
            ]);
            $chef->assignRole(EnumRole::CHEF);
            Address::create([
                'label'     => 'Home',
                'address'   => '789 Perundurai Road, Erode, Tamil Nadu 638011',
                'apartment' => 'Fit Panther Kitchen Quarters',
                'latitude'  => '11.3410',
                'longitude' => '77.7172',
                'user_id'   => $chef->id,
            ]);
        }
    }
}
