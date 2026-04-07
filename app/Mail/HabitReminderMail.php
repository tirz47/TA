<?php

namespace App\Mail;

use App\Models\Habit;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class HabitReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Habit $habit
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[KonsistenKu] Jangan lupa: {$this->habit->name} hari ini!",
            tags: ['habit-reminder'],
            metadata: [
                'habit_id' => $this->habit->id,
            ],
        );
    }

    public function headers(): \Illuminate\Mail\Mailables\Headers
    {
        $unsubUrl = route('habits.show', $this->habit);
        return new \Illuminate\Mail\Mailables\Headers(
            text: [
                'List-Unsubscribe' => "<{$unsubUrl}>",
                'Precedence'       => 'bulk',
                'X-Mailer'         => 'KonsistenKu',
            ],
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.habit-reminder',
        );
    }
}