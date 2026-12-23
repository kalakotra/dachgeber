<?php

declare(strict_types=1);

namespace App\Documents;

use App\Support\SiteTemplate;
use Mpdf\HTMLParserMode;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use SilverStripe\Core\Injector\Injectable;

/** Theme template → HTML → PDF (mPDF). */
class PdfRenderer
{
    use Injectable;

    /**
     * @param array<string,mixed> $data
     * @param array<string,mixed> $config extra mPDF settings
     */
    public function render(string $template, array $data, array $config = []): string
    {
        $mpdf = $this->mpdf($config);
        $mpdf->WriteHTML(SiteTemplate::render($template, $data));

        return $mpdf->Output('', Destination::STRING_RETURN);
    }

    /**
     * The whole directory: cover in one column, entries in three, written in portions to keep memory low.
     *
     * @param array{0:string,1:array<string,mixed>} $cover
     * @param list<array{0:string,1:array<string,mixed>}> $chunks
     */
    public function renderDirectory(string $title, array $cover, array $chunks): string
    {
        $mpdf = $this->mpdf(['margin_left' => 12, 'margin_right' => 12, 'margin_top' => 14, 'margin_bottom' => 14, 'default_font_size' => 7.5]);
        $mpdf->SetTitle($title);
        $mpdf->WriteHTML(SiteTemplate::render('App/Documents/DirectoryStyle', []), HTMLParserMode::HEADER_CSS);
        $mpdf->WriteHTML(SiteTemplate::render($cover[0], $cover[1]), HTMLParserMode::HTML_BODY);
        $mpdf->SetHTMLFooter('<div style="font-size:7pt;color:#44564E">' . htmlspecialchars($title) . ', nur für Mitglieder<span style="float:right"> Seite {PAGENO}</span></div>');
        $mpdf->AddPage();
        $mpdf->SetColumns(3, '', 5);
        foreach ($chunks as [$template, $data]) {
            $mpdf->WriteHTML(SiteTemplate::render($template, $data), HTMLParserMode::HTML_BODY);
        }
        $mpdf->SetColumns(0);

        return $mpdf->Output('', Destination::STRING_RETURN);
    }

    /** @param array<string,mixed> $config */
    private function mpdf(array $config): Mpdf
    {
        $tempDir = rtrim(TEMP_PATH, '/') . '/mpdf';
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        return new Mpdf($config + [
            'mode' => 'utf-8', 'format' => 'A4', 'tempDir' => $tempDir, 'default_font' => 'dejavusanscondensed',
            'margin_left' => 20, 'margin_right' => 20, 'margin_top' => 20, 'margin_bottom' => 20,
        ]);
    }
}
