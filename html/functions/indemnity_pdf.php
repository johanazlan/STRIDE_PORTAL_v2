<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/base.php';
require_once BASE_PATH . '/vendor/autoload.php';      // FPDI/FPDF (composer)
require_once BASE_PATH . '/config/email.php';         // SECURE_ATTACH_BASE

use setasign\Fpdi\Fpdi;

function _writeCenteredLine(FPDI $pdf, string $text, float $y, float $leftX, float $rightX, float $h = 6): void
{
    $text = trim($text);
    if ($text === '') return;

    $wText = $pdf->GetStringWidth($text);
    $wBox  = $rightX - $leftX;
    $x = ($wText >= $wBox) ? $leftX : ($leftX + (($wBox - $wText) / 2));

    $pdf->SetXY($x, $y);
    $pdf->Write($h, $text);
}

/**
 * Generate indemnity PDF (filled) and save it under SECURE_ATTACH_BASE.
 * Returns RELATIVE path to be stored in attachments_json (so resolve_attachment_path works).
 */
function generate_indemnity_attachment(string $docNo, string $fullName, string $fullAddress): string
{
    $docNo       = mb_strtoupper($docNo, 'UTF-8');
    $fullName    = ''; //mb_strtoupper($fullName, 'UTF-8');
    $fullAddress = ''; //mb_strtoupper($fullAddress, 'UTF-8');

    // Template location (letak Indemnity.pdf di /html/Indemnity.pdf)
    $templatePath = BASE_PATH . '/Indemnity.pdf';
    if (!file_exists($templatePath)) {
        throw new RuntimeException("Indemnity template not found: {$templatePath}");
    }

    // Must be inside SECURE_ATTACH_BASE to pass resolve_attachment_path()
    $relDir = 'generated_indemnity';
    $absBase = rtrim(SECURE_ATTACH_BASE, '/');
    $absDir  = $absBase . '/' . $relDir;

    if (!is_dir($absDir)) {
        mkdir($absDir, 0775, true);
    }

    $safeDoc = preg_replace('/[^A-Za-z0-9_\-]/', '_', $docNo);
    $filename = $safeDoc . '_indemnity_' . time() . '.pdf';

    $relativePath = $relDir . '/' . $filename;
    $outputPath   = $absBase . '/' . $relativePath;

    // ===== Build PDF from template page 1 =====
    $pdf = new FPDI();
    $pdf->SetAutoPageBreak(false);

    $pdf->setSourceFile($templatePath);
    $tplId = $pdf->importPage(1);

    $size = $pdf->getTemplateSize($tplId);
    $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
    $pdf->useTemplate($tplId);

    $pdf->SetTextColor(0, 0, 0);

    // ==== Positions (yang abang dah tune) ====

	$posDocNoX = 150;
	$posDocNoY = 40;

    $nameLeftX  = 30;  $nameRightX  = 75;  $nameY = 65;
	
    $addrLeftX  = 30;  $addrRightX  = 130;  $addrStartY = 79;  $addrLineGap = 5;
	
    // Document No
    $pdf->SetFont('Helvetica', '', 11);
    $pdf->SetXY($posDocNoX, $posDocNoY);
    $pdf->Write(6, $docNo);

    // Full Name (centered)
    $pdf->SetFont('Helvetica', '', 11);
    _writeCenteredLine($pdf, $fullName, $nameY, $nameLeftX, $nameRightX, 6);

    // Full Address (center each line)
    $pdf->SetFont('Helvetica', '', 10);
    $lines = preg_split("/\r\n|\n|\r/", $fullAddress);
    foreach ($lines as $i => $line) {
        _writeCenteredLine($pdf, $line, $addrStartY + ($i * $addrLineGap), $addrLeftX, $addrRightX, 5);
    }

    $pdf->Output('F', $outputPath);

    return $relativePath; // IMPORTANT: relative under SECURE_ATTACH_BASE
}
