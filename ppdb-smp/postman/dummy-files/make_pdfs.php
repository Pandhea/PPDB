<?php
function mk($t) {
    $c = "BT /F1 24 Tf 72 700 Td ($t) Tj ET";
    $objs = [
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
        "<< /Length " . strlen($c) . " >>\nstream\n$c\nendstream",
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
    ];
    $s = "%PDF-1.4\n";
    $o = [];
    foreach ($objs as $i => $b) {
        $o[] = strlen($s);
        $s .= ($i + 1) . " 0 obj\n$b\nendobj\n";
    }
    $x = strlen($s);
    $s .= "xref\n0 6\n0000000000 65535 f \n";
    foreach ($o as $p) {
        $s .= sprintf("%010d 00000 n \n", $p);
    }
    $s .= "trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n$x\n%%EOF\n";
    return $s;
}
$files = [
    'akta' => 'Dummy Akta Kelahiran',
    'kk' => 'Dummy Kartu Keluarga',
    'skl' => 'Dummy Ijazah SKL',
    'rapor_sem_1_5' => 'Dummy Rapor Semester 1-5',
];
foreach ($files as $f => $t) {
    file_put_contents(__DIR__ . "/$f.pdf", mk($t));
}
echo "done\n";
