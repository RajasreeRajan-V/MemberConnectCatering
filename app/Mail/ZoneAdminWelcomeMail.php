<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ZoneAdminWelcomeMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $adminName;
    public string $email;
    public string $password;
    public string $zoneName;
    public string $meghalaName;
    public string $districtName;

    public function __construct(
        string $adminName,
        string $email,
        string $password,
        string $zoneName,
        string $meghalaName,
        string $districtName = '',
    ) {
        $this->adminName    = $adminName;
        $this->email        = $email;
        $this->password     = $password;
        $this->zoneName     = $zoneName;
        $this->meghalaName  = $meghalaName;
        $this->districtName = $districtName;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '🔑 ServeNet Zone Admin Account Created',
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.zone-admin-welcome');
    }

    public function attachments(): array
    {
        return [];
    }
}
