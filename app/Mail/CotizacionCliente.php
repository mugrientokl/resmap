<?php

namespace App\Mail;

use App\Models\Cliente;
use App\Models\CotizacionVersion;
use App\Services\CotizacionPdf;
use App\Support\ConfiguracionSistema;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use RuntimeException;
use Symfony\Component\Mime\Email;

class CotizacionCliente extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public CotizacionVersion $version,
        public string $urlPdf,
        public string $pdf,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Cotización RESMAP #'.$this->version->cotizacion->solicitud_id.' - versión '.$this->version->numero_version,
            using: [
                function (Email $message): void {
                    $message->embed($this->logoCorreoPngSobreRojo(), 'resmap-logo', 'image/png');
                },
            ],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.cotizacion-cliente',
            with: [
                'version' => $this->version,
                'cliente' => Cliente::desdeSnapshot($this->version->snapshotDatosCliente()),
                'urlPdf' => $this->urlPdf,
                'logoUrl' => 'cid:resmap-logo',
            ],
        );
    }

    public function attachments(): array
    {
        return [
            Attachment::fromData(
                fn (): string => $this->pdf,
                app(CotizacionPdf::class)->nombreArchivo($this->version),
            )->withMime('application/pdf'),
        ];
    }

    private function logoCorreoPngSobreRojo(): string
    {
        $rutaLogo = ConfiguracionSistema::logoRutaFisica();
        if ($rutaLogo === null || ! is_file($rutaLogo)) {
            throw new RuntimeException('No fue posible leer el logo de RESMAP para el correo de cotización.');
        }

        $mime = mime_content_type($rutaLogo);
        $imagen = match ($mime) {
            'image/webp' => imagecreatefromwebp($rutaLogo),
            'image/png' => imagecreatefrompng($rutaLogo),
            'image/jpeg' => imagecreatefromjpeg($rutaLogo),
            default => false,
        };
        if ($imagen === false) {
            throw new RuntimeException('El formato del logo de RESMAP no puede convertirse para el correo.');
        }

        $ancho = imagesx($imagen);
        $alto = imagesy($imagen);
        $imagenCorreo = imagecreatetruecolor($ancho, $alto);
        if ($imagenCorreo === false) {
            imagedestroy($imagen);
            throw new RuntimeException('No fue posible preparar el logo de RESMAP para el correo.');
        }
        $rojoCorporativo = imagecolorallocate($imagenCorreo, 181, 47, 37);
        imagefill($imagenCorreo, 0, 0, $rojoCorporativo);
        imagealphablending($imagenCorreo, true);
        imagecopy($imagenCorreo, $imagen, 0, 0, 0, 0, $ancho, $alto);
        imagedestroy($imagen);

        ob_start();
        $creado = imagepng($imagenCorreo);
        $contenido = ob_get_clean();
        imagedestroy($imagenCorreo);

        if (! $creado || ! is_string($contenido) || $contenido === '') {
            throw new RuntimeException('No fue posible convertir el logo de RESMAP a PNG para el correo.');
        }

        return $contenido;
    }
}
