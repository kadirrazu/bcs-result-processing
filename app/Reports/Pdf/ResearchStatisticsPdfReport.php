<?php

namespace App\Reports\Pdf;

use Illuminate\Support\Str;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\HTMLParserMode;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use RuntimeException;

final class ResearchStatisticsPdfReport
{
    /** @param list<string> $genderNames @return array{content:string,filename:string,identity:string} */
    public function generate(array $report, string $examinationName, array $genderNames): array
    {
        $generatedAt = now();
        $identity = Str::upper(Str::random(10));
        $style = config('statistics-report-settings.pdf');
        $group = config('statistics-report-settings.groups.'.$report['category']);
        $fonts = $this->resolveFonts($style);
        $margins = $style['margins_mm'];
        $rows = $report['data']['rows'];
        $showSerial = count($rows) > 1;
        $hasCadre = (bool) ($report['has_cadre'] ?? false);
        $columnCount = count($genderNames) + 2 + (int) $showSerial + (int) $hasCadre;
        $orientation = $style['orientation_by_report'][$report['key']]
            ?? ($columnCount >= $style['landscape_from_columns'] ? 'L' : 'P');

        $footerHeight = max($style['footer_height_mm'], max($style['footer_size_pt'], $style['footer_credit_size_pt']) * $style['line_height'] * 25.4 / 72);

        $mpdf = new Mpdf($fonts + [
            'mode' => 'utf-8',
            'format' => $style['paper'],
            'orientation' => $orientation,
            'margin_top' => $margins['top'],
            'margin_bottom' => max($margins['bottom'], $style['footer_offset_mm'] + $footerHeight + $style['signature_space_mm']),
            'margin_left' => $margins['left'],
            'margin_right' => $margins['right'],
            'margin_header' => $margins['top'],
            'margin_footer' => $style['footer_offset_mm'],
            'setAutoTopMargin' => 'stretch',
            'autoMarginPadding' => $style['header_gap_mm'],
            'tempDir' => $this->tempDir(),
            'default_font' => $style['body_font'],
            'default_font_size' => $style['body_size_pt'],
            'shrink_tables_to_fit' => 1,
        ]);

        $mpdf->SetTitle($examinationName.' - '.$report['title']);
        $mpdf->SetAuthor((string) config('app.name'));
        $width = $mpdf->w - $margins['left'] - $margins['right'];
        $metadata = [
            'Exam Title' => $examinationName,
            'Report Title' => $report['title'],
            'Report Generated On' => $generatedAt->format($style['generated_at_format']),
            'Report ID' => $identity,
        ];
        if ($report['age_date'] ?? null) {
            $metadata['Age as of'] = $report['age_date'];
        }
        $mpdf->SetFont($style['header_font'], 'B', $style['header_size_pt']);
        $fieldWidth = $style['metadata_label_width_mm'] ?? max(array_map(
            fn (string $label): float => $mpdf->GetStringWidth($label), array_keys($metadata),
        )) + 2 * $style['metadata_cell_padding_horizontal_mm'] + 1;

        $mpdf->WriteHTML(view('reports.pdf.research-statistics-style', compact('style'))->render(), HTMLParserMode::HEADER_CSS);
        $mpdf->SetHTMLHeader(view('reports.pdf.research-statistics-header', compact('metadata', 'fieldWidth', 'style', 'group'))->render());
        $mpdf->SetHTMLFooter(view('reports.pdf.research-statistics-footer', compact('style'))->render());

        $mpdf->SetFont($style['body_font'], 'B', $style['body_size_pt']);
        $widths = $this->widths($mpdf, $report, $genderNames, $style['table'], $width, $showSerial, $hasCadre);
        $sections = $report['data']['sections'] ?? [];
        $grouped = $sections !== [];
        $tables = $sections ?: [['title' => null, 'rows' => $rows, 'total' => $report['data']['total']]];
        $limit = max(1, (int) $style['table']['rows_per_html_batch']);
        foreach ($tables as $tableIndex => $table) {
            $batches = array_chunk($table['rows'], $limit) ?: [[]];
            $sectionTitle = $table['title'];
            $offset = 0;
            foreach ($batches as $index => $batch) {
                if ($index > 0 || $tableIndex > 0) {
                    $mpdf->AddPage($orientation);
                }
                $lastBatch = $index === array_key_last($batches);
                $showTotal = $lastBatch && $rows !== []
                    && (($report['label_heading'] ?? 'Category') !== 'Category' || $showSerial);
                $tableTotal = $table['total'];
                $grandTotal = $grouped && $lastBatch && $tableIndex === array_key_last($tables)
                    ? $report['data']['total'] : null;
                $html = view('reports.pdf.research-statistics', compact(
                    'report', 'genderNames', 'batch', 'widths', 'showSerial', 'showTotal', 'hasCadre',
                    'offset', 'columnCount', 'sectionTitle', 'tableTotal', 'grandTotal',
                ))->render();
                $mpdf->WriteHTML($html, HTMLParserMode::HTML_BODY);
                $offset += count($batch);
            }
        }

        return [
            'content' => $mpdf->Output('', Destination::STRING_RETURN),
            'filename' => 'research-statistics-'.Str::slug($report['key']).'-'.$generatedAt->format('Ymd-His').'.pdf',
            'identity' => $identity,
        ];
    }

    /** Size numeric columns from the widest displayed number, leaving the label columns to wrap. */
    private function widths(Mpdf $mpdf, array $report, array $genderNames, array $table, float $width, bool $serial, bool $cadre): array
    {
        $data = $report['data'];
        $totalWidth = strlen(number_format($data['total']['total'] ?? 0));
        $genderWidths = [];
        foreach ($genderNames as $gender) {
            $characters = strlen(number_format($data['total']['genders'][$gender] ?? 0));
            $words = preg_split('/\s+/u', $gender, -1, PREG_SPLIT_NO_EMPTY) ?: [''];
            $headingWidth = max(array_map(fn (string $word): float => $mpdf->GetStringWidth($word), $words));
            $genderWidths[$gender] = max($this->numericWidth($characters, $table), $headingWidth + 2 * $table['cell_padding_horizontal_mm'] + 0.75);
        }
        $serialWidth = $serial ? max((float) $table['serial_width_mm'], $this->numericWidth(strlen((string) count($data['rows'])), $table) - 3) : 0.0;
        $numeric = ['total' => $this->numericWidth($totalWidth, $table), ...$genderWidths];
        $factor = min(1, (($width - $serialWidth) * $table['numeric_max_share']) / array_sum($numeric));
        $numeric = array_map(fn ($value) => $value * $factor, $numeric);
        $labelWidth = $width - $serialWidth - array_sum($numeric);
        $cadreWidth = 0;
        if ($cadre) {
            $cadreChars = max([1, ...array_map(fn (array $row) => mb_strlen($row['cadre']), $data['rows'])]);
            $labelChars = max([1, ...array_map(fn (array $row) => mb_strlen($row['label']), $data['rows'])]);
            $cadreWidth = $labelWidth * max(0.35, min(0.65, $cadreChars / ($labelChars + $cadreChars)));
        }

        // mPDF applies cell padding outside declared content widths.
        $padding = 2 * $table['cell_padding_horizontal_mm'];
        $contentWidth = fn (float $cell): float => max(0, $cell - $padding);

        return [
            'serial' => $contentWidth($serialWidth),
            'cadre' => $contentWidth($cadreWidth),
            'label' => $contentWidth($labelWidth - $cadreWidth),
            'numeric' => array_map($contentWidth, $numeric),
        ];
    }

    private function numericWidth(int $characters, array $table): float
    {
        $estimate = $characters * $table['numeric_character_width_mm'] + 2 * $table['cell_padding_horizontal_mm'];

        return max($table['numeric_min_width_mm'], min($table['numeric_max_width_mm'], $estimate));
    }

    /** Use Arial supplied by Windows or an administrator, with a bundled fallback for other hosts. */
    private function resolveFonts(array &$style): array
    {
        $sections = ['header_font', 'body_font', 'footer_font'];
        if (! in_array('arial', array_intersect_key($style, array_flip($sections)), true)) {
            return [];
        }

        $windows = getenv('WINDIR') ?: getenv('SystemRoot');
        $directories = [$style['arial_font_dir'], $windows ? $windows.DIRECTORY_SEPARATOR.'Fonts' : null];
        foreach (array_filter($directories) as $directory) {
            if (is_readable($directory.DIRECTORY_SEPARATOR.'arial.ttf')
                && is_readable($directory.DIRECTORY_SEPARATOR.'arialbd.ttf')) {
                return [
                    'fontDir' => [...(new ConfigVariables())->getDefaults()['fontDir'], $directory],
                    'fontdata' => (new FontVariables())->getDefaults()['fontdata'] + [
                        'arial' => ['R' => 'arial.ttf', 'B' => 'arialbd.ttf'],
                    ],
                ];
            }
        }

        foreach ($sections as $section) {
            if ($style[$section] === 'arial') {
                $style[$section] = $style['arial_fallback_font'];
            }
        }

        return [];
    }

    private function tempDir(): string
    {
        $directory = storage_path('app/private/mpdf/research-statistics');
        if ((! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) || ! is_writable($directory)) {
            throw new RuntimeException("Unable to use mPDF temporary directory [{$directory}].");
        }

        return $directory;
    }
}
