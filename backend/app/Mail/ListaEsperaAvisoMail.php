<?php

namespace App\Mail;

use App\Models\Configuracion;
use App\Models\ListaEspera;
use App\Models\Reserva;
use App\Models\Valla;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ListaEsperaAvisoMail extends Mailable
{
    use SerializesModels;

    public function __construct(public ListaEspera $entrada, public Valla $valla, public \Carbon\CarbonInterface $fechaFin, public int $diasRestantes)
    {
    }

    public function envelope(): Envelope
    {
        $configuracion = Configuracion::actual();

        return new Envelope(
            from: new Address(
                $configuracion->notificaciones_correo_remitente ?? config('mail.from.address'),
                $configuracion->notificaciones_nombre_remitente ?? config('mail.from.name'),
            ),
            subject: "Valla {$this->valla->codigo} queda libre en {$this->diasRestantes} día(s): cliente en espera",
        );
    }

    public function content(): Content
    {
        return new Content(view: 'correos.lista-espera-aviso');
    }
}
