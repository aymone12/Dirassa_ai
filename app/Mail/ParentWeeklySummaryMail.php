<?php

namespace App\Mail;

use App\Models\Student;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ParentWeeklySummaryMail extends Mailable
{
    use SerializesModels;

    public function __construct(
        public User $parent,
        public Student $student,
        public array $summary,
        public string $type = 'weekly',
    ) {
    }

    public function envelope(): Envelope
    {
        $subject = $this->type === 'inactive'
            ? "Alerte Dirassa AI : {$this->student->full_name} n'a pas étudié depuis 48h"
            : "Résumé hebdomadaire de {$this->student->full_name} - Dirassa AI";

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.parent_weekly_summary');
    }
}
