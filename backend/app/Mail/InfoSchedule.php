<?php

namespace App\Mail;

use App\Models\TransportSchedule;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InfoSchedule extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(private $scheduleId, private $username, private $password)
    {
        $this->scheduleId = $scheduleId;

        $this->username = $username;
        $this->password = $password;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'THÔNG TIN KẾ HOẠCH',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $schedule = TransportSchedule::find($this->scheduleId);
        return new Content(
            view: 'email.schedule.index',
            with: ['shipName' => $schedule->vesselVoyage->vessel->name, 'username' => $this->username, 'password' => $this->password],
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
