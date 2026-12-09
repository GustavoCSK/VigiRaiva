"""Portuguese accents remain searchable in generated PDFs."""
import os
import pathlib
import subprocess

ROOT = pathlib.Path(__file__).resolve().parents[2]
PHP = os.environ.get('PHP_BIN', 'php')
source = '''require "backend/bootstrap.php";
$pdf = new VigiRaiva\\Support\\SimplePdf();
$pdf->page();
$pdf->text(40, 800, "Pessoa Sintética, João, ação e saúde");
echo $pdf->output();'''
generated = subprocess.run([PHP, '-r', source], cwd=ROOT, check=True, capture_output=True).stdout
extracted = subprocess.run(['pdftotext', '-enc', 'UTF-8', '-', '-'], input=generated, check=True, capture_output=True).stdout.decode('utf-8')
assert 'Pessoa Sintética, João, ação e saúde' in extracted, repr(extracted)
print('OK PDF text extraction preserves Portuguese accents')
