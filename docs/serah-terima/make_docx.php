<?php
// php make_docx.php <html-in> <docx-out>
require __DIR__ . '/../../vendor/autoload.php';
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Shared\Html;
use PhpOffice\PhpWord\IOFactory;

$html = file_get_contents($argv[1]);
$w = new PhpWord();
$w->setDefaultFontName('Calibri');
$w->setDefaultFontSize(10);
$w->addTitleStyle(1, ['size' => 18, 'bold' => true, 'color' => '0F5132'], ['spaceBefore' => 240, 'spaceAfter' => 120]);
$w->addTitleStyle(2, ['size' => 14, 'bold' => true, 'color' => '0F5132'], ['spaceBefore' => 240, 'spaceAfter' => 100]);
$w->addTitleStyle(3, ['size' => 11, 'bold' => true], ['spaceBefore' => 160, 'spaceAfter' => 80]);
$w->getDocInfo()->setTitle('Manual Book SITLAKEB TKA')->setCreator('SITLAKEB TKA');

$sec = $w->addSection(['marginTop' => 1134, 'marginBottom' => 1134, 'marginLeft' => 1020, 'marginRight' => 1020]);
$footer = $sec->addFooter();
$footer->addPreserveText('Manual Book SITLAKEB TKA — v3.0     Halaman {PAGE} dari {NUMPAGES}', ['size' => 8, 'color' => '6B7280'], ['alignment' => 'right']);

// sampul
$c = ['alignment' => 'center'];
$sec->addTextBreak(6);
$sec->addText('PEMERINTAH KOTA BEKASI', ['size' => 12], $c);
$sec->addText('DINAS TENAGA KERJA', ['size' => 12], $c);
$sec->addTextBreak(3);
$sec->addText('SITLAKEB TKA', ['size' => 32, 'bold' => true, 'color' => '0F5132'], $c);
$sec->addText('Sistem Informasi Pelaporan dan Monitoring Tenaga Kerja Asing', ['size' => 13], $c);
$sec->addTextBreak(2);
$sec->addText('MANUAL BOOK', ['size' => 20, 'bold' => true], $c);
$sec->addTextBreak(3);
$sec->addText('Versi 3.0 (serah terima) — 11 Desember 2026', ['size' => 11], $c);
$sec->addText('Disusun oleh Agun Syaifullah', ['size' => 11], $c);
$sec->addPageBreak();

Html::addHtml($sec, $html, false, false);
IOFactory::createWriter($w, 'Word2007')->save($argv[2]);
echo "ok\n";
