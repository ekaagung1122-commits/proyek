<?php

namespace App\Support;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use RuntimeException;

class QrCodePng
{
    /**
     * Render a QR code as a PNG data URI so it can be embedded in DomPDF.
     */
    public static function dataUri(string $text, int $scale = 6, int $margin = 4): string
    {
        $qrCode = Encoder::encode($text, ErrorCorrectionLevel::M());
        $matrix = $qrCode->getMatrix();
        $modules = $matrix->getWidth();
        $pixelSize = ($modules + ($margin * 2)) * $scale;

        $image = imagecreatetruecolor($pixelSize, $pixelSize);

        if ($image === false) {
            throw new RuntimeException('Gagal membuat gambar QR code.');
        }

        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 0, 0, 0);

        imagefilledrectangle($image, 0, 0, $pixelSize, $pixelSize, $white);

        for ($y = 0; $y < $modules; $y++) {
            for ($x = 0; $x < $modules; $x++) {
                if ($matrix->get($x, $y) !== 1) {
                    continue;
                }

                $left = ($x + $margin) * $scale;
                $top = ($y + $margin) * $scale;

                imagefilledrectangle(
                    $image,
                    $left,
                    $top,
                    $left + $scale - 1,
                    $top + $scale - 1,
                    $black
                );
            }
        }

        ob_start();
        imagepng($image);
        $png = ob_get_clean();

        imagedestroy($image);

        return 'data:image/png;base64,'.base64_encode((string) $png);
    }
}
