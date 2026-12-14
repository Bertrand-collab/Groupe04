<?php

namespace App\Mail;

use App\Models\Document;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** EF-19 : e-mail d'envoi d'un devis, d'une facture ou d'un avoir avec son PDF en pièce jointe. */
class DocumentParEmail extends Mailable
{
    public function __construct(
        public Document $document,
        public string $contenuPdf,     // le PDF déjà généré (texte binaire)
        public string $libelle,        // « Devis », « Facture » ou « Facture d'avoir »
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "{$this->libelle} {$this->document->numero}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.document');
    }

    public function attachments(): array
    {
        return [
            Attachment::fromData(fn () => $this->contenuPdf, $this->document->numero . '.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
