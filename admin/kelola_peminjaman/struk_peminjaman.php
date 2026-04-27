<?php
// Endpoint untuk mengunduh struk peminjaman atau pengembalian dalam PDF.
require_once __DIR__ . "/_peminjaman_utils.php";
require_once __DIR__ . "/_simple_pdf.php";

admin_bootstrap();

$idPeminjaman = isset($_GET["id"]) ? (int) $_GET["id"] : 0;
if ($idPeminjaman <= 0) {
    redirect_peminjaman_list("invalid");
}

$data = peminjaman_fetch_receipt_data($idPeminjaman);
if (!$data) {
    redirect_peminjaman_list("tidak_ditemukan");
}

/**
 * Helper warna agar analyzer mengenali tuple RGB 3 elemen.
 *
 * @return array{0: float, 1: float, 2: float}
 */
function struk_rgb($red, $green, $blue)
{
    return [(float) $red, (float) $green, (float) $blue];
}

$isReturned = ($data["status_peminjaman"] ?? "") === "dikembalikan";
$jenisStruk = $isReturned ? "Struk Pengembalian Buku" : "Struk Peminjaman Buku";
$statusLabel = $isReturned ? "Dikembalikan" : "Dipinjam";
$filenamePrefix = $isReturned ? "struk-pengembalian" : "struk-peminjaman";
$tanggalKembaliAsli = trim((string) ($data["tanggal_dikembalikan"] ?? ""));
$warnaUtama = $isReturned
    ? struk_rgb(0.10, 0.55, 0.28)
    : struk_rgb(0.10, 0.44, 0.84);
$warnaLembut = $isReturned
    ? struk_rgb(0.91, 0.97, 0.93)
    : struk_rgb(0.92, 0.96, 1.00);

if ($isReturned && $tanggalKembaliAsli === "") {
    $tanggalKembaliAsli = trim((string) ($data["tanggal_pengembalian"] ?? ""));
}

$rows = [];
$y = 662;

$addLine = function (
    $text,
    $size = 12,
    $x = 50,
    $gap = 20,
    $font = "regular",
    $color = [0.12, 0.20, 0.30],
) use (&$rows, &$y) {
    foreach (simple_pdf_wrap_text($text, 90) as $line) {
        $rows[] = [
            "text" => $line,
            "size" => $size,
            "x" => $x,
            "y" => $y,
            "font" => $font,
            "color" => $color,
        ];
        $y -= $gap;
    }
};

$addSection = function ($judul) use (&$rows, &$y, $addLine) {
    $addLine($judul, 13, 48, 20, "bold", struk_rgb(0.14, 0.22, 0.35));
    $y -= 2;
};

$addField = function ($label, $value) use ($addLine, &$y) {
    $addLine($label, 10, 56, 14, "bold", struk_rgb(0.39, 0.49, 0.61));
    $addLine((string) $value, 12, 56, 24, "regular", struk_rgb(0.20, 0.28, 0.38));
    $y -= 4;
};

$rows[] = [
    "type" => "rect",
    "x" => 32,
    "y" => 728,
    "width" => 531,
    "height" => 92,
    "fill" => $warnaUtama,
];
$rows[] = [
    "type" => "rect",
    "x" => 446,
    "y" => 769,
    "width" => 86,
    "height" => 28,
    "fill" => struk_rgb(1, 1, 1),
];
$rows[] = [
    "text" => $isReturned ? "KEMBALI" : "PINJAM",
    "size" => 12,
    "x" => $isReturned ? 462 : 466,
    "y" => 780,
    "font" => "bold",
    "color" => $warnaUtama,
];
$rows[] = [
    "text" => "Perpustakaan Digital",
    "size" => 19,
    "x" => 48,
    "y" => 792,
    "font" => "bold",
    "color" => struk_rgb(1, 1, 1),
];
$rows[] = [
    "text" => $jenisStruk,
    "size" => 13,
    "x" => 48,
    "y" => 768,
    "font" => "regular",
    "color" => struk_rgb(1, 1, 1),
];
$rows[] = [
    "text" => "Tanggal Cetak: " . date("d-m-Y"),
    "size" => 11,
    "x" => 48,
    "y" => 746,
    "font" => "regular",
    "color" => struk_rgb(1, 1, 1),
];

$rows[] = [
    "type" => "rect",
    "x" => 32,
    "y" => 686,
    "width" => 531,
    "height" => 42,
    "fill" => $warnaLembut,
];
$rows[] = [
    "text" => "STATUS PEMINJAMAN SAAT DICETAK: " . strtoupper($statusLabel),
    "size" => 11,
    "x" => 48,
    "y" => 702,
    "font" => "bold",
    "color" => $warnaUtama,
];

$addSection("Data Peminjaman");
$addField("Nomor Peminjaman", "#" . (int) $data["id_peminjaman"]);
$addField("Tanggal Peminjaman", format_date_id($data["tanggal_peminjaman"] ?? ""));
$addField(
    "Tenggat Pengembalian",
    format_date_id($data["tanggal_pengembalian"] ?? ""),
);
if ($isReturned) {
    $addField("Tanggal Dikembalikan", format_date_id($tanggalKembaliAsli ?: ""));
}

$y -= 22;
$addSection("Data Anggota");
$addField("Nama Lengkap", (string) ($data["nama_anggota"] ?? "-"));
$addField("Username", "@" . (string) ($data["username"] ?? "-"));
$addField("Email", (string) ($data["email"] ?? "-"));

$y -= 22;
$addSection("Profil Buku");
$addField("Judul Buku", (string) ($data["judul"] ?? "-"));
$addField("Penulis", (string) ($data["penulis"] ?? "-"));
$addField("Penerbit", (string) ($data["penerbit"] ?? "-"));
$addField("Tahun Terbit", (string) ($data["tahun_terbit"] ?? "-"));
$addField("Kategori", (string) ($data["nama_kategori"] ?? "-"));

$y -= 20;
$rows[] = [
    "type" => "line",
    "x1" => 44,
    "y1" => $y,
    "x2" => 548,
    "y2" => $y,
    "width" => 1,
    "color" => struk_rgb(0.82, 0.87, 0.93),
];
$y -= 32;
$catatan = $isReturned
    ? "STRUK INI MENANDAKAN BAHWA BUKU TELAH DIKEMBALIKAN OLEH " .
        strtoupper((string) ($data["nama_anggota"] ?? "ANGGOTA"))
    : "STRUK INI MENANDAKAN BAHWA BUKU SEDANG DIPINJAM OLEH " .
        strtoupper((string) ($data["nama_anggota"] ?? "ANGGOTA"));
foreach (simple_pdf_wrap_text($catatan, 74) as $line) {
    $addLine($line, 11, 48, 20, "bold", struk_rgb(0.18, 0.25, 0.35));
}

$footerText = "DOKUMEN INI DIUNDUH DARI PANEL ADMIN PERPUSTAKAAN DIGITAL";
foreach (simple_pdf_wrap_text($footerText, 78) as $line) {
    $addLine($line, 10, 48, 18, "regular", struk_rgb(0.42, 0.49, 0.58));
}

$filename = $filenamePrefix . "-" . (int) $data["id_peminjaman"] . ".pdf";
simple_pdf_download($filename, $rows);
