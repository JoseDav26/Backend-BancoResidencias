<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;

class GeneradorPdf
{
    public static function desdeVista(string $vista, array $datos, string $orientacion = 'portrait'): string
    {
        $opciones = new Options();
        $opciones->set('defaultFont', 'DejaVu Sans');
        $opciones->set('isRemoteEnabled', false);

        $dompdf = new Dompdf($opciones);
        $dompdf->loadHtml(view($vista, $datos)->render(), 'UTF-8');
        $dompdf->setPaper('letter', $orientacion);
        $dompdf->render();

        return $dompdf->output();
    }

    /** Código QR de la dirección indicada, como imagen PNG lista para una etiqueta img. */
    public static function qr(string $url): string
    {
        return (new PngWriter())->write(new QrCode(data: $url, size: 160, margin: 6))->getDataUri();
    }
}