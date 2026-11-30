<?php

namespace App\Services;

use App\Exceptions\DocumentoMigracionException;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Pipeline del documento probatorio (§6): convierte la foto/escaneo del
 * documento de identidad en un PDF de una página, comprimido a ≤1MB (límite
 * del portal SIGRHE), y lo guarda cifrado en el disco privado.
 */
class MigracionDocumentoService
{
    private const CALIDADES   = [85, 75, 65, 55];
    private const LADOS       = [2000, 1400];
    private const MIMES_IMG   = ['image/jpeg', 'image/png', 'image/webp'];

    public function procesar(UploadedFile $archivo, int $estanciaId): array
    {
        $maxBytes = (int) config('migraciones.documento_max_bytes', 1024 * 1024);
        $mime = $archivo->getMimeType();

        if ($mime === 'application/pdf') {
            $bytes = file_get_contents($archivo->getRealPath());
            if (strlen($bytes) > $maxBytes) {
                throw new DocumentoMigracionException(
                    'El PDF pesa ' . $this->formatoMb(strlen($bytes)) . ' y el portal de Migraciones acepta máximo 1 MB. '
                    . 'Vuelve a escanear con menor resolución, o sube una foto (JPG/PNG) en su lugar.'
                );
            }
            $pdfBytes = $bytes;
        } elseif (in_array($mime, self::MIMES_IMG, true)) {
            $pdfBytes = $this->imagenAPdfComprimido($archivo, $mime, $maxBytes);
        } else {
            throw new DocumentoMigracionException(
                "Formato no soportado ({$mime}). Sube una foto en JPG o PNG, o un PDF del documento. "
                . 'Si tu cámara guarda en HEIC, cambia el formato de foto del dispositivo a JPEG.'
            );
        }

        $sha256 = hash('sha256', $pdfBytes);
        $bytes  = strlen($pdfBytes);
        $path   = "migraciones/{$estanciaId}/" . (string) Str::uuid() . '.pdf.enc';

        Storage::disk('local')->put($path, Crypt::encryptString($pdfBytes));

        return ['path' => $path, 'sha256' => $sha256, 'bytes' => $bytes];
    }

    /**
     * Guarda cualquier archivo (imagen o PDF) cifrado tal cual, sin pasar por
     * el pipeline de compresión. Se usa para la constancia/acuse del portal,
     * que no tiene el límite de 1MB del formulario de Migraciones.
     */
    public function guardarConstancia(UploadedFile $archivo, int $estanciaId): string
    {
        $ext  = $archivo->getClientOriginalExtension() ?: 'bin';
        $path = "migraciones/{$estanciaId}/constancias/" . (string) Str::uuid() . '.' . $ext . '.enc';
        Storage::disk('local')->put($path, Crypt::encryptString(file_get_contents($archivo->getRealPath())));
        return $path;
    }

    /** Descifra y devuelve el contenido binario de un archivo guardado por este servicio. */
    public function leer(string $path): string
    {
        return Crypt::decryptString(Storage::disk('local')->get($path));
    }

    public function eliminar(?string $path): void
    {
        if ($path && Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }
    }

    private function imagenAPdfComprimido(UploadedFile $archivo, string $mime, int $maxBytes): string
    {
        $img = $this->cargarImagen($archivo->getRealPath(), $mime);
        $img = $this->autoOrientar($img, $archivo->getRealPath(), $mime);

        foreach ([false, true] as $gris) {
            foreach (self::LADOS as $lado) {
                $work = $this->redimensionar($img, $lado);
                if ($gris) {
                    imagefilter($work, IMG_FILTER_GRAYSCALE);
                }

                foreach (self::CALIDADES as $calidad) {
                    $jpeg = $this->aJpegBinario($work, $calidad);
                    $pdfBytes = $this->empaquetarPdf($jpeg, imagesx($work), imagesy($work));

                    if (strlen($pdfBytes) <= $maxBytes) {
                        return $pdfBytes;
                    }
                }
            }
        }

        throw new DocumentoMigracionException(
            'No se pudo comprimir el documento por debajo de 1 MB manteniendo un tamaño razonable. '
            . 'Intenta con una foto más cercana y nítida del documento, con buena luz, o recorta el fondo antes de subirla.'
        );
    }

    /** @return \GdImage */
    private function cargarImagen(string $path, string $mime)
    {
        $img = match ($mime) {
            'image/jpeg' => imagecreatefromjpeg($path),
            'image/png'  => imagecreatefrompng($path),
            'image/webp' => imagecreatefromwebp($path),
            default      => null,
        };

        if (!$img) {
            throw new DocumentoMigracionException('No se pudo leer la imagen. Prueba con otra foto del documento.');
        }

        return $img;
    }

    /** @param \GdImage $img @return \GdImage */
    private function autoOrientar($img, string $path, string $mime)
    {
        if ($mime !== 'image/jpeg' || !function_exists('exif_read_data')) {
            return $img;
        }

        try {
            $exif = @exif_read_data($path);
        } catch (\Throwable $e) {
            return $img;
        }

        $orientation = $exif['Orientation'] ?? 1;
        return match ($orientation) {
            3 => imagerotate($img, 180, 0),
            6 => imagerotate($img, -90, 0),
            8 => imagerotate($img, 90, 0),
            default => $img,
        };
    }

    /** @param \GdImage $img @return \GdImage */
    private function redimensionar($img, int $ladoMax)
    {
        $w = imagesx($img);
        $h = imagesy($img);
        $max = max($w, $h);

        if ($max <= $ladoMax) {
            // Igual devolvemos una copia: la vamos a destruir tras cada intento
            // sin afectar la imagen fuente original.
            $copia = imagecreatetruecolor($w, $h);
            imagecopy($copia, $img, 0, 0, 0, 0, $w, $h);
            return $copia;
        }

        $factor = $ladoMax / $max;
        $nw = (int) round($w * $factor);
        $nh = (int) round($h * $factor);

        $dst = imagecreatetruecolor($nw, $nh);
        imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        return $dst;
    }

    /** @param \GdImage $img */
    private function aJpegBinario($img, int $calidad): string
    {
        ob_start();
        imagejpeg($img, null, $calidad);
        return ob_get_clean();
    }

    /**
     * Empaqueta el JPEG en un PDF de una sola página, del mismo tamaño que
     * la imagen (a 96dpi), sin texto ni fuentes: minimiza el overhead del PDF
     * para que el peso final sea casi todo el de la imagen comprimida.
     */
    private function empaquetarPdf(string $jpegBinario, int $anchoPx, int $altoPx): string
    {
        $options = new Options();
        $options->setIsRemoteEnabled(false);
        $options->setChroot(sys_get_temp_dir());

        // 1px @ 96dpi = 0.75pt
        $anchoPt = max(1, round($anchoPx * 0.75));
        $altoPt  = max(1, round($altoPx * 0.75));

        $b64 = base64_encode($jpegBinario);
        $html = '<html><head><style>*{margin:0;padding:0}</style></head>'
              . '<body><img src="data:image/jpeg;base64,' . $b64 . '" width="' . $anchoPt . '" height="' . $altoPt . '"></body></html>';

        $dompdf = new Dompdf($options);
        $dompdf->setPaper([0, 0, $anchoPt, $altoPt]);
        $dompdf->loadHtml($html);
        $dompdf->render();

        return $dompdf->output();
    }

    private function formatoMb(int $bytes): string
    {
        return number_format($bytes / 1024 / 1024, 2) . ' MB';
    }
}
