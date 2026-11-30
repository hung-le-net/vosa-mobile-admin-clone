<?php

namespace App\Repositories\MailTemplate;

use App\Helpers\Enums\MailTypeEnum;
use App\Models\MailTemplate;
use App\Models\TransportSchedule;
use App\Repositories\BaseRepository;
use App\Services\MinningReport\CustomerDailyReport;
use App\Services\MinningReport\SummaryByBargeService;
use App\Services\MinningReport\SummaryByGoodOwnerServiceNonShift;
use Mail;

class MailTemplateRepository extends BaseRepository implements IMailTemplateRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    function getRepositoryModelClass(): string
    {
        return MailTemplate::class;
    }

    public function sendMailAccountSchedule($scheduleId, $username, $password, $tos)
    {
        $schedule = TransportSchedule::find($scheduleId);
        $template = MailTemplate::where('email_type', MailTypeEnum::ACCOUNT)->first();
        $content = $template->content;
        foreach ($tos as $to) {
            $replacements = [
                '[LOGO_URL]' => config('app.portal_url') . '/assets/logo.05540d96.png',
                '[SHIP_NAME]' => $schedule->vesselVoyage->vessel->name,
                '[APP_URL]' => config('app.portal_url'),
                '[USERNAME]' => $username,
                '[PASSWORD]' => $password,
            ];

            $htmlContent = str_replace(array_keys($replacements), array_values($replacements), $content);

            Mail::raw($htmlContent, function ($message) use ($to, $template, $htmlContent) {
                $message->to($to)
                    ->subject($template->subject)
                    ->html($htmlContent);
            });
        }
    }

    public function sendMailReport($scheduleId, $username, $password, $to)
    {
        $template = MailTemplate::where('email_type', MailTypeEnum::REPORT)->first();
        $content = $template->content;
        $replacements = $this->getReplateContent($scheduleId, $username, $password);

        $htmlContent = str_replace(array_keys($replacements), array_values($replacements), $content);
        $subject = str_replace(array_keys($replacements), array_values($replacements), $template->subject);

        Mail::raw($htmlContent, function ($message) use ($to, $subject, $htmlContent) {
            $message->to($to)
                ->subject($subject)
                ->html($htmlContent);
        });
    }

    private function getReplateContent($scheduleId, $username, $password)
    {
        $customerDailyReportService = new CustomerDailyReport();
        $reportIns = $customerDailyReportService->createReport($scheduleId);
        $linkReportbyGoodOwner = '';
        $linkReportbyShift = '';
        $linkReportbyBarge = '';

        $summaryByGoodOwnerNonShiftService = new SummaryByGoodOwnerServiceNonShift();
        $reportbyGoodOwnerNonShift = $summaryByGoodOwnerNonShiftService->createReport($scheduleId);
        if ($reportbyGoodOwnerNonShift) {
            $linkReportbyGoodOwner = env('APP_URL') . '/report/' . $reportbyGoodOwnerNonShift->uid;
        }

        $summaryByGoodOwnerService = new SummaryByGoodOwnerServiceNonShift();
        $reportbyGoodOwner = $summaryByGoodOwnerService->createReport($scheduleId);
        if ($reportbyGoodOwner) {
            $linkReportbyShift = env('APP_URL') . '/report/' . $reportbyGoodOwner->uid;
        }

        $summaryByBargeService = new SummaryByBargeService();
        $reportbyBarge = $summaryByBargeService->createReport($scheduleId);
        if ($reportbyBarge) {
            $linkReportbyBarge = env('APP_URL') . '/report/' . $reportbyBarge->uid;
        }

        return [
            '[LOGO_URL]' => config('app.portal_url') . '/assets/logo.05540d96.png',
            '[CONTENT]' => $reportIns->report_data,
            '[GOOD_OWNER_REPORT_URL]' => $linkReportbyGoodOwner,
            '[SHIRT_REPORT_URL]' => $linkReportbyShift,
            '[BARGE_REPORT_URL]' => $linkReportbyBarge,
            '[USERNAME]' => $username,
            '[PASSWORD]' => $password,
            '[SCHEDULE_NAME]' => TransportSchedule::find($scheduleId)->name,
        ];
    }
}
