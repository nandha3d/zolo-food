<?php

namespace Database\Seeders;


use Dipokhalder\EnvEditor\EnvEditor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Dipokhalder\Settings\Facades\Settings;


class MailTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $envService = new EnvEditor();

        Settings::group('mail')->set([
            'mail_mailer'     => 'smtp',
            'mail_host'       => $envService->getValue('DEMO') ? 'mail.animazon.in' : '',
            'mail_port'       => $envService->getValue('DEMO') ? '465' : '0',
            'mail_username'   => $envService->getValue('DEMO') ? 'noreply@food.animazon.in' : '',
            'mail_password'   => $envService->getValue('DEMO') ? '' : '',
            'mail_encryption' => $envService->getValue('DEMO') ? 'ssl' : '',
            'mail_from_name'  => $envService->getValue('DEMO') ? 'Fit Panther' : '',
            'mail_from_email' => $envService->getValue('DEMO') ? 'noreply@food.animazon.in' : ''
        ]);

        $envService->addData([
            'MAIL_MAILER'       => 'smtp',
            'MAIL_HOST'         => $envService->getValue('DEMO') ? 'mail.animazon.in' : '',
            'MAIL_PORT'         => $envService->getValue('DEMO') ? '465' : '0',
            'MAIL_USERNAME'     => $envService->getValue('DEMO') ? 'noreply@food.animazon.in' : '',
            'MAIL_PASSWORD'     => $envService->getValue('DEMO') ? '' : '',
            'MAIL_ENCRYPTION'   => $envService->getValue('DEMO') ? 'ssl' : '',
            'MAIL_FROM_NAME'    => $envService->getValue('DEMO') ? 'Fit Panther' : '',
            'MAIL_FROM_ADDRESS' => $envService->getValue('DEMO') ? 'noreply@food.animazon.in' : ''
        ]);
        Artisan::call('optimize:clear');
    }
}