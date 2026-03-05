<?php
require_once '../../vendor/autoload.php'; 
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;

// Create PHPWord object
$phpWord = new PhpWord();

// Add a section
$section = $phpWord->addSection();

// Add title
$section->addText('Sample Bulleted List', ['bold' => true, 'size' => 14]);

// Add bulleted items
$section->addListItem('First bullet item');
$section->addListItem('Second bullet item');
$section->addListItem('Third bullet item');

// Set file name
$filename = 'bulleted_list.docx';

// Browser download headers
header("Content-Description: File Transfer");
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
header('Cache-Control: must-revalidate');
header('Expires: 0');

// Create writer and output to browser
$writer = IOFactory::createWriter($phpWord, 'Word2007');
$writer->save("php://output");
exit;