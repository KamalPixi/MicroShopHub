<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendRawEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct(
        protected string $email,
        protected string $subject,
        protected string $body,
        protected bool $isHtml = false
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $html = $this->isHtml
            ? $this->body
            : view('emails.branded-message', [
                'heading' => $this->subject,
                'body' => $this->body,
            ])->render();

        Mail::html($html, function ($message) {
            $message->to($this->email);
            $message->subject($this->subject);
        });
    }
}
