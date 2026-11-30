<?php

namespace App\Mail;

use App\Services\MinningReport\CustomerDailyReport;
use App\Services\MinningReport\SummaryByBargeService;
use App\Services\MinningReport\SummaryByGoodOwnerService;
use App\Services\MinningReport\SummaryByGoodOwnerServiceNonShift;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DailyReport extends Mailable
{
    use Queueable, SerializesModels;

    private $tranportScheduleId;
    private $tranportScheduleName;

    private $username;
    private $password;
    /**
     * Create a new message instance.
     */
    public function __construct($tranportScheduleId, $tranportScheduleName, $username, $password)
    {
        $this->tranportScheduleId = $tranportScheduleId;
        $this->tranportScheduleName = $tranportScheduleName;

        $this->username = $username;
        $this->password = $password;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'BÁO CÁO KHAI THÁC KẾ HOẠCH ' . $this->tranportScheduleName,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $customerDailyReportService = new CustomerDailyReport();
        $reportIns = $customerDailyReportService->createReport($this->tranportScheduleId);
        $linkReportbyGoodOwner = '';
        $linkReportbyShift = '';
        $linkReportbyBarge = '';

        $summaryByGoodOwnerNonShiftService = new SummaryByGoodOwnerServiceNonShift();
        $reportbyGoodOwnerNonShift = $summaryByGoodOwnerNonShiftService->createReport($this->tranportScheduleId);
        if ($reportbyGoodOwnerNonShift) {
            $linkReportbyGoodOwner = env('APP_URL') . '/report/' . $reportbyGoodOwnerNonShift->uid;
        }

        $summaryByGoodOwnerService = new SummaryByGoodOwnerService();
        $reportbyGoodOwner = $summaryByGoodOwnerService->createReport($this->tranportScheduleId);
        if ($reportbyGoodOwner) {
            $linkReportbyShift = env('APP_URL') . '/report/' . $reportbyGoodOwner->uid;
        }

        $summaryByBargeService = new SummaryByBargeService();
        $reportbyBarge = $summaryByBargeService->createReport($this->tranportScheduleId);
        if ($reportbyBarge) {
            $linkReportbyBarge = env('APP_URL') . '/report/' . $reportbyBarge->uid;
        }

        return new Content(
            view: 'email.report.index',
            with: ['content' => $reportIns->report_data, 'linkReportbyGoodOwner' => $linkReportbyGoodOwner, 'linkReportbyShift' => $linkReportbyShift, 'linkReportbyBarge' => $linkReportbyBarge, 'username' => $this->username, 'password' => $this->password],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
