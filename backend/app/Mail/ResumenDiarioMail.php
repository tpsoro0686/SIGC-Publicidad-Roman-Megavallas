<?php

namespace App\Mail;

use App\Models\Configuracion;
use App\Models\Usuario;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ResumenDiarioMail extends Mailable
{
    use SerializesModels;

    /** @param array<int,array<string,mixed>> $avisos */
    public function __construct(public Usuario $usuario, public array $avisos)
    {
    }

    public function envelope(): Envelope
    {
        $configuracion = Configuracion::actual();
        $total = count($this->avisos);

        return new Envelope(
            from: new Address(
                $configuracion->notificaciones_correo_remitente ?? config('mail.from.address'),
                $configuracion->notificaciones_nombre_remitente ?? config('mail.from.name'),
            ),
            subject: "Tu resumen del día: {$total} ".($total === 1 ? 'pendiente' : 'pendientes'),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'correos.resumen-diario', with: [
            'urlSistema' => rtrim(config('app.frontend_url'), '/').'/modules/dashboard/dashboard.html',
        ]);
    }
}
