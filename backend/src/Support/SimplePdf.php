<?php
declare(strict_types=1);
namespace VigiRaiva\Support;

/** Minimal PDF writer with selectable text, vector marks and JPEG image objects. */
final class SimplePdf
{
    private array $pages = [];
    private array $images = [];

    public function page(): void
    {
        $this->pages[] = ['commands' => [], 'images' => []];
    }
    public function text(float $x, float $y, string $value, int $size = 10): void
    {
        $encoded = iconv('UTF-8', 'Windows-1252//TRANSLIT', $value);
        if ($encoded === false) $encoded = '';
        $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $encoded);
        $this->command(sprintf('BT /F1 %d Tf %.2F %.2F Td (%s) Tj ET', $size, $x, $y, $escaped));
    }
    public function line(float $x1, float $y1, float $x2, float $y2): void
    {
        $this->command(sprintf('%.2F %.2F m %.2F %.2F l S', $x1, $y1, $x2, $y2));
    }
    public function rectangle(float $x, float $y, float $width, float $height, float $red, float $green, float $blue): void
    {
        $this->command(sprintf('q %.3F %.3F %.3F rg %.2F %.2F %.2F %.2F re f Q', $red, $green, $blue, $x, $y, $width, $height));
    }
    /** Fill one GeoJSON outer ring after callers project its points into PDF space. */
    public function polygon(array $points, float $red, float $green, float $blue): void
    {
        if (count($points) < 3) return;
        $path = sprintf('q %.3F %.3F %.3F rg %.2F %.2F m', $red, $green, $blue, $points[0][0], $points[0][1]);
        foreach (array_slice($points, 1) as [$x, $y]) {
            $path .= sprintf(' %.2F %.2F l', $x, $y);
        }
        $this->command($path . ' h f Q');
    }
    public function image(float $x, float $y, float $width, float $height, string $path): void
    {
        $source = @imagecreatefromwebp($path);
        if (!$source) {
            throw new \RuntimeException('Could not decode stored WebP');
        }
        ob_start();
        imagejpeg($source, null, 82);
        $jpeg = ob_get_clean();
        $name = 'Im' . (count($this->images) + 1);
        $this->images[$name] = ['data' => $jpeg, 'width' => imagesx($source), 'height' => imagesy($source)];
        $page = count($this->pages) - 1;
        $this->pages[$page]['images'][] = $name;
        $this->command(sprintf('q %.2F 0 0 %.2F %.2F %.2F cm /%s Do Q', $width, $height, $x, $y, $name));
    }
    private function command(string $command): void
    {
        $this->pages[count($this->pages) - 1]['commands'][] = $command;
    }

    public function output(): string
    {
        $objects = [];
        $put = static function (string $value) use (&$objects): int {
            $objects[] = $value;
            return count($objects); };
        $catalog = $put('');
        $pagesRoot = $put('');
        $font = $put('<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>');
        $imageRefs = [];
        foreach ($this->images as $name => $image) {
            $bytes = $image['data'];
            $imageRefs[$name] = $put('<< /Type /XObject /Subtype /Image /Width ' . $image['width'] . ' /Height ' . $image['height'] . ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ' . strlen($bytes) . ' >>' . "\nstream\n" . $bytes . "\nendstream");
        }
        $pageRefs = [];
        foreach ($this->pages as $page) {
            $stream = implode("\n", $page['commands']) . "\n";
            $content = $put('<< /Length ' . strlen($stream) . ' >>' . "\nstream\n" . $stream . 'endstream');
            $xobjects = '';
            foreach ($page['images'] as $name) {
                $xobjects .= '/' . $name . ' ' . $imageRefs[$name] . ' 0 R ';
            }
            $resources = '<< /Font << /F1 ' . $font . ' 0 R >> /XObject << ' . $xobjects . '>> >>';
            $pageRefs[] = $put('<< /Type /Page /Parent ' . $pagesRoot . ' 0 R /MediaBox [0 0 595 842] /Resources ' . $resources . ' /Contents ' . $content . ' 0 R >>');
        }
        $objects[$catalog - 1] = '<< /Type /Catalog /Pages ' . $pagesRoot . ' 0 R >>';
        $objects[$pagesRoot - 1] = '<< /Type /Pages /Kids [' . implode(' ', array_map(static fn($id) => $id . ' 0 R', $pageRefs)) . '] /Count ' . count($pageRefs) . ' >>';
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0];
        foreach ($objects as $index => $value) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1) . " 0 obj\n" . $value . "\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= 'xref' . "\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
        foreach (array_slice($offsets, 1) as $offset) {
            $pdf .= sprintf('%010d 00000 n ', $offset) . "\n";
        }
        $pdf .= 'trailer' . "\n<< /Size " . (count($objects) + 1) . ' /Root ' . $catalog . " 0 R >>\nstartxref\n" . $xref . "\n%%EOF";
        return $pdf;
    }
}
