<?php

namespace Database\Seeders;

use App\Helpers\Enums\MailTypeEnum;
use App\Models\MailTemplate;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Mail;

class MailTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $data = [
            [
                'id' => 1,
                'email_type' => MailTypeEnum::ACCOUNT,
                'subject' => 'THÔNG TIN TÀI KHOẢN',
                'content' => view('email.schedule.origin')->render(),
            ],
            [
                'id' => 2,
                'email_type' => MailTypeEnum::REPORT,
                'subject' => 'THÔNG TIN BÁO CÁO [SCHEDULE_NAME]',
                'content' => view('email.report.origin')->render(),
            ]
        ];

        MailTemplate::upsert($data, ['id'], ['email_type', 'subject', 'content']);
    }
}
