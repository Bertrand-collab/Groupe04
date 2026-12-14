<?php

namespace App\Http\Controllers;

use App\Mail\DocumentParEmail;
use App\Models\Avoir;
use App\Models\Devis;
use App\Models\Document;
use App\Models\Facture;
use Illuminate\Support\Facades\Mail;

/**
 * EF-19 : envoi du PDF par e-mail depuis l'application.
 * On réutilise PdfController tel quel : sa réponse contient le PDF, qu'on lit avec getContent().
 */
class EnvoiEmailController extends Controller
{
    public function devis(Devis $devis)
    {
        return $this->envoyer($devis->document, 'Devis', fn () => app(PdfController::class)->devis($devis));
    }

    public function facture(Facture $facture)
    {
        return $this->envoyer($facture->document, 'Facture', fn () => app(PdfController::class)->facture($facture));
    }

    public function avoir(Avoir $avoir)
    {
        return $this->envoyer($avoir->document, 'Facture d\'avoir', fn () => app(PdfController::class)->avoir($avoir));
    }

    private function envoyer(Document $document, string $libelle, \Closure $genererPdf)
    {
        if (!$document->estEmis()) {
            return back()->with('erreur', 'Seul un document émis peut être envoyé par e-mail.');
        }

        $email = $document->client->email;
        if (empty($email)) {
            return back()->with('erreur', 'Ce client n\'a pas d\'adresse e-mail.');
        }

        try {
            $pdf = $genererPdf()->getContent();
            Mail::to($email)->send(new DocumentParEmail($document, $pdf, $libelle));
        } catch (\Throwable $e) {
            report($e);   // l'erreur détaillée va dans storage/logs/laravel.log
            return back()->with('erreur', 'Envoi impossible : vérifiez la configuration du serveur de messagerie.');
        }

        return back()->with('succes', "{$libelle} {$document->numero} envoyé à {$email}.");
    }
}
