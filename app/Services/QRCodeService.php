<?php

namespace App\Services;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Data\QRMatrix;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class QRCodeService
{
    /**
     * Menghasilkan QR Code standar ISO/IEC 18004 (SVG) yang dapat dipindai langsung oleh kamera HP.
     */
    public function renderSvg(string $token, int $size = 160): string
    {
        $options = new QROptions([
            'outputInterface'     => QRMarkupSVG::class,
            'eccLevel'            => EccLevel::M,
            'outputBase64'        => false,
            'addQuietzone'        => true,
            'quietzoneSize'       => 2,
            'drawLightModules'    => false,
            'svgAddXmlHeader'     => false,
            'connectPaths'        => true,
            'keepAsSquare'        => [
                QRMatrix::M_FINDER_DARK,
                QRMatrix::M_FINDER_DOT,
                QRMatrix::M_ALIGNMENT_DARK,
            ],
        ]);

        $svg = (new QRCode($options))->render($token);

        return '<div class="bg-white p-2 rounded-3 border d-inline-block" style="width:' . $size . 'px;height:' . $size . 'px;">'
            . $svg
            . '</div>';
    }

    /**
     * Menghasilkan dokumen PDF 1.4 valid secara native (tanpa library eksternal) untuk E-Ticket & Laporan.
     *
     * @param list<string> $lines
     */
    public function buildSimplePdf(string $title, array $lines): string
    {
        $escape = static fn (string $s): string => str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], preg_replace('/[^\x20-\x7E]/', ' ', $s) ?? '');

        $stream = "BT\n/F1 16 Tf\n50 770 Td\n(" . $escape($title) . ") Tj\n";
        $stream .= "/F1 10 Tf\n0 -24 Td\n";

        foreach ($lines as $line) {
            $stream .= '(' . $escape($line) . ") Tj\n0 -16 Td\n";
        }
        $stream .= "ET\n";

        $objects   = [];
        $objects[] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
        $objects[] = "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
        $objects[] = "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj\n";
        $objects[] = "4 0 obj\n<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream\nendobj\n";
        $objects[] = "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n";

        $pdf     = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $obj) {
            $offsets[] = strlen($pdf);
            $pdf      .= $obj;
        }

        $xrefPos = strlen($pdf);
        $pdf    .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf    .= "0000000000 65535 f \n";

        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n" . $xrefPos . "\n%%EOF";

        return $pdf;
    }
}
