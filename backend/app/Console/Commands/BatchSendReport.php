<?php

namespace App\Console\Commands;

use App\Mail\DailyReport;
use App\Models\TransportSchedule;
use App\Models\User;
use App\Repositories\MailTemplate\MailTemplateRepository;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class BatchSendReport extends Command
{
    protected $signature = 'daily_report:send
        {--id=* : The transport schedule IDs}
        {--all : Send reports for all schedules}';

    protected $description = 'Send daily reports for specific or all transport schedules';

    private $logChannel = 'daily-report';

    public function handle()
    {
        try {
            Log::channel($this->logChannel)->info('Starting daily report batch send process');

            $schedules = $this->getSchedules();

            if ($schedules->isEmpty()) {
                $message = 'No schedules found matching the criteria.';
                Log::channel($this->logChannel)->warning($message);
                $this->error($message);
                return 1;
            }

            Log::channel($this->logChannel)->info('Found ' . $schedules->count() . ' schedules to process');

            $summary = [
                'success' => 0,
                'failed' => 0,
                'details' => [],
            ];

            $progressBar = $this->output->createProgressBar($schedules->count());
            $progressBar->start();

            foreach ($schedules as $schedule) {
                try {
                    Log::channel($this->logChannel)->info("Processing schedule ID: {$schedule->id}");

                    $user = User::where('transport_schedule_id', $schedule->id)->first();

                    // Prepare the list of email recipients, including default email addresses
                    $emailRecipients = array_filter(array_merge(
                        $user && !empty($user->email_to_send) ? array_map('trim', explode(',', $user->email_to_send)) : [],
                        array_map('trim', explode(',', env('EMAIL_REPORT')))
                    ), fn($email) => filter_var($email, FILTER_VALIDATE_EMAIL));

                    if (empty($emailRecipients)) {
                        throw new Exception("No valid email addresses found for schedule ID: {$schedule->id}");
                    }

                    // Send the email
                    // Mail::to($emailRecipients)->send(new DailyReport($schedule->id, $schedule->name, $user->username, config('app.client_default_password')));
                    $mailTemplateRepo = new MailTemplateRepository();
                    $mailTemplateRepo->sendMailReport($schedule->id, $user->username, config('app.client_default_password'), $emailRecipients);

                    Log::channel($this->logChannel)->info("Successfully sent email for schedule ID: {$schedule->id}");
                    $this->recordSuccess($summary, $schedule, $emailRecipients);

                } catch (Exception $e) {
                    $errorMessage = "BatchSendReportException: In TransportSchedule ID = {$schedule->id} failed: " . $e->getMessage();
                    Log::channel($this->logChannel)->error($errorMessage);
                    $this->recordFailure($summary, $schedule, $errorMessage);
                }

                $progressBar->advance();
            }

            $progressBar->finish();
            $this->displaySummary($summary);

            Log::channel($this->logChannel)->info("Batch process completed. Success: {$summary['success']}, Failed: {$summary['failed']}");

            return ($summary['failed'] === 0) ? 0 : 1;

        } catch (Exception $e) {
            $errorMessage = "BatchSendReportException: Fatal error: " . $e->getMessage();
            Log::channel($this->logChannel)->critical($errorMessage);
            $this->error($errorMessage);
            return 1;
        }
    }

    private function getSchedules()
    {
        if ($this->option('all')) {
            Log::channel($this->logChannel)->info('Fetching all schedules with status_process = Type2');
            return TransportSchedule::where('status_process', 'Type2')
                ->select('id', 'name')
                ->get();
        }

        $scheduleIds = $this->option('id');
        if (empty($scheduleIds)) {
            Log::channel($this->logChannel)->warning('No schedule IDs provided and --all flag not set');
            $this->error('Please provide either --id option or --all flag');
            return collect();
        }

        Log::channel($this->logChannel)->info('Fetching specific schedules with IDs: ' . implode(', ', $scheduleIds));
        return TransportSchedule::whereIn('id', $scheduleIds)
            ->select('id', 'name')
            ->get();
    }

    private function recordSuccess(array &$summary, $schedule, array $recipients)
    {
        $summary['success']++;
        $summary['details'][] = [
            'status' => 'success',
            'schedule_id' => $schedule->id,
            'name' => $schedule->name,
            'recipients' => $recipients,
        ];
    }

    private function recordFailure(array &$summary, $schedule, string $error)
    {
        $summary['failed']++;
        $summary['details'][] = [
            'status' => 'failed',
            'schedule_id' => $schedule->id,
            'name' => $schedule->name,
            'error' => $error,
        ];
    }

    private function displaySummary(array $summary)
    {
        $this->newLine(2);
        $this->info('Summary Report:');
        $this->info("Successfully sent: {$summary['success']}");
        $this->error("Failed: {$summary['failed']}");

        if ($summary['failed'] > 0) {
            $this->newLine();
            $this->info('Failed Schedules:');
            foreach ($summary['details'] as $detail) {
                if ($detail['status'] === 'failed') {
                    $this->error($detail['error']);
                    $this->newLine();
                }
            }
        }

        if ($summary['success'] > 0) {
            $this->info('Successful Schedules:');
            foreach ($summary['details'] as $detail) {
                if ($detail['status'] === 'success') {
                    $this->info(
                        "Schedule ID: {$detail['schedule_id']} ({$detail['name']})" .
                        "\nRecipients: " . implode(', ', $detail['recipients'])
                    );
                    $this->newLine();
                }
            }
        }
    }
}
