<?php

declare(strict_types=1);

namespace EntityAi\Support\Text;

use InvalidArgumentException;
use RuntimeException;

/**
 * Plain-text / HTML / optional DOCX extraction. phpword is suggested but not
 * required; PDF extraction remains a host responsibility (OCR, Python, etc.).
 */
class DocumentImportExtractor
{
    public function __construct(
        protected ?ArabicTextNormalizer $normalizer = null,
    ) {
        $this->normalizer ??= new ArabicTextNormalizer;
    }

    public function extractFromPath(string $absolutePath): string
    {
        if (! is_file($absolutePath) || ! is_readable($absolutePath)) {
            throw new InvalidArgumentException("File does not exist or is not readable: {$absolutePath}");
        }

        $extension = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));
        $contents = (string) file_get_contents($absolutePath);

        return match ($extension) {
            'txt', 'md', 'markdown' => $this->normalizer->cleanForDisplayOrEmbedding($contents),
            'html', 'htm' => $this->extractHtml($contents),
            'docx' => $this->extractDocx($absolutePath),
            'pdf' => throw new RuntimeException('PDF extraction requires a host-provided OCR service.'),
            default => throw new InvalidArgumentException("Unsupported text extraction format: {$extension}"),
        };
    }

    protected function extractHtml(string $html): string
    {
        $html = preg_replace('/<\/(p|div|h[1-6]|li|blockquote|tr)>/i', "\n", $html) ?? $html;
        $html = preg_replace('/<br\s*\/?>/i', "\n", $html) ?? $html;

        return $this->normalizer->cleanForDisplayOrEmbedding(strip_tags($html));
    }

    protected function extractDocx(string $path): string
    {
        if (! class_exists(\PhpOffice\PhpWord\IOFactory::class)) {
            throw new RuntimeException('DOCX extraction requires phpoffice/phpword. Add it to the host application.');
        }

        $phpWord = \PhpOffice\PhpWord\IOFactory::load($path, 'Word2007');
        $lines = [];

        foreach ($phpWord->getSections() as $section) {
            foreach ($section->getElements() as $element) {
                $text = $this->extractPhpWordElement($element);
                if ($text !== '') {
                    $lines[] = $text;
                }
            }
        }

        return $this->normalizer->cleanForDisplayOrEmbedding(implode("\n\n", $lines));
    }

    protected function extractPhpWordElement(object $element): string
    {
        if ($element instanceof \PhpOffice\PhpWord\Element\Text) {
            return (string) $element->getText();
        }

        if ($element instanceof \PhpOffice\PhpWord\Element\Title) {
            $titleText = $element->getText();
            if (is_string($titleText)) {
                return "## {$titleText}";
            }

            if (is_object($titleText)) {
                return '## '.$this->extractPhpWordElement($titleText);
            }
        }

        if ($element instanceof \PhpOffice\PhpWord\Element\ListItem) {
            return '- '.$this->extractPhpWordElement($element->getTextObject());
        }

        if ($element instanceof \PhpOffice\PhpWord\Element\TextRun) {
            $parts = [];
            foreach ($element->getElements() as $child) {
                $parts[] = $this->extractPhpWordElement($child);
            }

            return trim(implode('', $parts));
        }

        if ($element instanceof \PhpOffice\PhpWord\Element\Table) {
            $rows = [];
            foreach ($element->getRows() as $row) {
                $cells = [];
                foreach ($row->getCells() as $cell) {
                    $cells[] = $this->extractPhpWordElement($cell);
                }

                $line = trim(implode(' | ', array_filter($cells)));
                if ($line !== '') {
                    $rows[] = $line;
                }
            }

            return implode("\n", $rows);
        }

        if ($element instanceof \PhpOffice\PhpWord\Element\AbstractContainer) {
            $parts = [];
            foreach ($element->getElements() as $child) {
                $extracted = $this->extractPhpWordElement($child);
                if ($extracted !== '') {
                    $parts[] = $extracted;
                }
            }

            return implode("\n", $parts);
        }

        return '';
    }
}
