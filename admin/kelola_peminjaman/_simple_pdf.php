<?php
// Helper PDF sederhana tanpa library tambahan.

function simple_pdf_escape_text($text)
{
    $text = (string) $text;
    $converted = @iconv("UTF-8", "Windows-1252//TRANSLIT//IGNORE", $text);
    if ($converted !== false) {
        $text = $converted;
    }

    $text = str_replace("\\", "\\\\", $text);
    $text = str_replace("(", "\\(", $text);
    $text = str_replace(")", "\\)", $text);
    $text = str_replace("\r", "", $text);
    return str_replace("\n", "\\n", $text);
}

function simple_pdf_wrap_text($text, $maxChars = 88)
{
    $text = trim((string) $text);
    if ($text === "") {
        return [""];
    }

    $wrapped = wordwrap($text, $maxChars, "\n", true);
    return explode("\n", $wrapped);
}

function simple_pdf_build(array $rows)
{
    $stream = "";
    $pageWidth = 595;
    $pageHeight = 980;
    $basePageHeight = 842;
    $yOffset = $pageHeight - $basePageHeight;

    foreach ($rows as $row) {
        $type = (string) ($row["type"] ?? "text");

        if ($type === "rect") {
            $x = (int) ($row["x"] ?? 50);
            $y = (int) ($row["y"] ?? 780) + $yOffset;
            $width = (int) ($row["width"] ?? 100);
            $height = (int) ($row["height"] ?? 40);
            $fill = $row["fill"] ?? [1, 1, 1];
            $stream .= implode(" ", array_map("strval", $fill)) . " rg\n";
            $stream .= $x . " " . $y . " " . $width . " " . $height . " re f\n";
            continue;
        }

        if ($type === "line") {
            $x1 = (int) ($row["x1"] ?? 50);
            $y1 = (int) ($row["y1"] ?? 780) + $yOffset;
            $x2 = (int) ($row["x2"] ?? 545);
            $y2 = (int) ($row["y2"] ?? 780) + $yOffset;
            $width = (float) ($row["width"] ?? 1);
            $color = $row["color"] ?? [0, 0, 0];
            $stream .= implode(" ", array_map("strval", $color)) . " RG\n";
            $stream .= $width . " w\n";
            $stream .= $x1 . " " . $y1 . " m " . $x2 . " " . $y2 . " l S\n";
            continue;
        }

        $text = simple_pdf_escape_text($row["text"] ?? "");
        $x = (int) ($row["x"] ?? 50);
        $y = (int) ($row["y"] ?? 780) + $yOffset;
        $size = (int) ($row["size"] ?? 12);
        $font = (string) ($row["font"] ?? "regular");
        $fontRef = $font === "bold" ? "/F2" : "/F1";
        $color = $row["color"] ?? [0, 0, 0];

        $stream .= "BT\n";
        $stream .= implode(" ", array_map("strval", $color)) . " rg\n";
        $stream .= $fontRef . " " . $size . " Tf\n";
        $stream .= "1 0 0 1 " . $x . " " . $y . " Tm\n";
        $stream .= "(" . $text . ") Tj\n";
        $stream .= "ET\n";
    }

    $objects = [];
    $objects[] = "1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj";
    $objects[] = "2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj";
    $objects[] =
        "3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 $pageWidth $pageHeight] /Contents 4 0 R /Resources << /Font << /F1 5 0 R /F2 6 0 R >> >> >> endobj";
    $objects[] =
        "4 0 obj << /Length " .
        strlen($stream) .
        " >> stream\n" .
        $stream .
        "endstream endobj";
    $objects[] =
        "5 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj";
    $objects[] =
        "6 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >> endobj";

    $pdf = "%PDF-1.4\n";
    $offsets = [0];

    foreach ($objects as $object) {
        $offsets[] = strlen($pdf);
        $pdf .= $object . "\n";
    }

    $xrefOffset = strlen($pdf);
    $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
    $pdf .= "0000000000 65535 f \n";

    for ($i = 1; $i <= count($objects); $i++) {
        $pdf .= str_pad((string) $offsets[$i], 10, "0", STR_PAD_LEFT);
        $pdf .= " 00000 n \n";
    }

    $pdf .=
        "trailer << /Size " .
        (count($objects) + 1) .
        " /Root 1 0 R >>\n";
    $pdf .= "startxref\n" . $xrefOffset . "\n%%EOF";

    return $pdf;
}

function simple_pdf_download($filename, array $rows)
{
    $pdf = simple_pdf_build($rows);

    header("Content-Type: application/pdf");
    header(
        'Content-Disposition: attachment; filename="' .
            rawurlencode($filename) .
            '"',
    );
    header("Content-Length: " . strlen($pdf));
    echo $pdf;
    exit();
}
