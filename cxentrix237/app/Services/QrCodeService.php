<?php

namespace App\Services;

use App\Models\PointContact;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\Result\ResultInterface;
use Endroid\QrCode\Writer\SvgWriter;

/**
 * Image du QR Code d'un point de contact (CDC §9.2) : SVG pour l'écran et l'impression,
 * PNG pour les supports (chevalets, cartes, écrans). Couleur marine de la charte.
 */
class QrCodeService
{
    public const FORMATS = ['svg', 'png'];

    public function generer(PointContact $point, string $format = 'svg', ?int $taille = null): ResultInterface
    {
        $qrCode = new QrCode(
            data: $point->urlQuestionnaire(),
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: $taille ?? (int) config('cxentrix.questionnaire.taille_qr_impression'),
            margin: 16,
            foregroundColor: new Color(27, 42, 107),
        );

        $writer = $format === 'png' ? new PngWriter : new SvgWriter;

        return $writer->write($qrCode);
    }
}
