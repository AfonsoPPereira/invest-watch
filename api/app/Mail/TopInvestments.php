<?php

namespace App\Mail;

use App\Models\Alert;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class TopInvestments extends Mailable
{
    public const RISKS = [1 => 'Muito baixo', 'Baixo', 'Médio', 'Alto', 'Muito alto'];

    public function __construct(public Alert $alert) {}

    public function envelope(): Envelope
    {
        $first = $this->alert->picks[0];

        return new Envelope(subject: "Top de ganhos previstos: {$first['name']} (".self::percent($first['expected_return']).')');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.top-investments', with: [
            'percent' => self::percent(...),
            'risks' => self::RISKS,
        ]);
    }

    public static function percent(float $fraction): string
    {
        $percent = round(100 * $fraction, 1);

        return ($percent > 0 ? '+' : '').number_format($percent, 1, ',', ' ').'%';
    }
}
