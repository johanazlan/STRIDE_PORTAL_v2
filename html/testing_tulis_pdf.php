<?php
/**
 * testing_tulis_pdf.php
 * Overlay text on Indemnity.pdf (1 page template) using FPDI
 * - Document No (right side)
 * - Full Name (centered on dotted line)
 * - Full Address (centered, supports multi-line)
 *
 * Debug grid: ?debug=1
 */

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use setasign\Fpdi\Fpdi;

// ----------------------------
// Helper: Center text in a horizontal "box" (leftX..rightX) at a given Y
// ----------------------------
function writeCenteredLine(FPDI $pdf, string $text, float $y, float $leftX, float $rightX): void
{
    $text = trim($text);
    if ($text === '') return;

    $textWidth = $pdf->GetStringWidth($text);
    $boxWidth  = $rightX - $leftX;

    // If text too long, align left within the box to avoid negative X
    $x = ($textWidth >= $boxWidth)
        ? $leftX
        : ($leftX + (($boxWidth - $textWidth) / 2));

    $pdf->SetXY($x, $y);
    $pdf->Write(6, $text);
}

// ----------------------------
// Template
// ----------------------------
$templatePath = __DIR__ . '/Indemnity.pdf';
if (!file_exists($templatePath)) {
    http_response_code(500);
    exit("Template not found: {$templatePath}");
}

// ----------------------------
// Dummy data (TEST)
// ----------------------------
$docNo    = 'STRIDE-2025-000123';
$fullName = 'ADDIN BIN RUSLAN';
$fullAddr = "NO 12, JALAN EXAMPLE 3, 43000 KAJANG, SELANGOR";

// Uppercase (UTF-8 safe)
$docNo    = mb_strtoupper($docNo, 'UTF-8');
$fullName = mb_strtoupper($fullName, 'UTF-8');
$fullAddr = mb_strtoupper($fullAddr, 'UTF-8');

// ----------------------------
// Create PDF from template (page 1)
// ----------------------------
$pdf = new FPDI();
$pdf->SetAutoPageBreak(false);

$pdf->setSourceFile($templatePath);
$tplId = $pdf->importPage(1);

$size = $pdf->getTemplateSize($tplId);
$pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
$pdf->useTemplate($tplId);

// ----------------------------
// Debug grid
// ----------------------------
$debug = isset($_GET['debug']) && $_GET['debug'] == '1';
if ($debug) {
    // light grid every 10mm
    $pdf->SetDrawColor(200, 200, 200);
    for ($x = 0; $x <= $size['width']; $x += 10) {
        $pdf->Line($x, 0, $x, $size['height']);
    }
    for ($y = 0; $y <= $size['height']; $y += 10) {
        $pdf->Line(0, $y, $size['width'], $y);
    }

    // coordinate labels every 20mm
    $pdf->SetTextColor(120, 120, 120);
    $pdf->SetFont('Helvetica', '', 7);
    for ($x = 0; $x <= $size['width']; $x += 20) {
        $pdf->SetXY($x + 1, 2);
        $pdf->Write(4, "x={$x}");
    }
    for ($y = 0; $y <= $size['height']; $y += 20) {
        $pdf->SetXY(2, $y + 1);
        $pdf->Write(4, "y={$y}");
    }
}

// ----------------------------
// Write actual content
// ----------------------------
$pdf->SetTextColor(0, 0, 0);

// Font for Document No
$pdf->SetFont('Helvetica', '', 11);

// === 1) Document No (adjust if needed)
$posDocNoX = 150;
$posDocNoY = 40;

$pdf->SetXY($posDocNoX, $posDocNoY);
$pdf->Write(6, $docNo);

// === 2) Full Name (CENTERED on dotted line area)
// Define the "blank dotted line area" boundaries (after the "I")
$nameLeftX  = 30;
$nameRightX = 75;
$nameY      = 65;   // adjust +/- 1..3 if needed

$pdf->SetFont('Helvetica', '', 11);
writeCenteredLine($pdf, $fullName, $nameY, $nameLeftX, $nameRightX);

// === 3) Full Address (CENTERED, supports multi-line)
// Define the "blank dotted line area" boundaries (after the "of")
$addrLeftX  = 30;
$addrRightX = 130;
$addrStartY = 79;   // adjust +/- 1..3 if needed
$addrLineGap = 5;

// Use slightly smaller font for address to look neat
$pdf->SetFont('Helvetica', '', 10);

$addrLines = preg_split("/\r\n|\n|\r/", $fullAddr);
foreach ($addrLines as $i => $line) {
    writeCenteredLine($pdf, $line, $addrStartY + ($i * $addrLineGap), $addrLeftX, $addrRightX);
}

// ----------------------------
// Output PDF
// ----------------------------
$filename = 'Indemnity_Filled_Test.pdf';
$pdf->Output('I', $filename);
