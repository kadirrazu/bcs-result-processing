<?php

return [
    'pdf' => [
        'paper' => 'A4',
        // Count the columns actually rendered, including the serial and total.
        'landscape_from_columns' => 6,
        'orientation_by_report' => [
            // 'recommended-institution' => 'L',
        ],
        // Paper margins for the header and table width; footer offset is independent.
        'margins_mm' => ['top' => 12.7, 'right' => 12.7, 'bottom' => 12.7, 'left' => 12.7],
        'header_gap_mm' => 2.5,
        'footer_offset_mm' => 6.35, // Bottom edge of the footer above the paper edge.
        'footer_height_mm' => 6,
        'signature_space_mm' => 25.4,
        'arial_font_dir' => env('STATISTICS_REPORT_FONT_DIR'),
        'arial_fallback_font' => 'freesans',
        'header_font' => 'arial',
        'header_size_pt' => 10,
        'body_font' => 'arial',
        'body_size_pt' => 10,
        'footer_font' => 'arial',
        'footer_size_pt' => 10,
        'footer_credit_size_pt' => 8,
        'line_height' => 1.15,
        'badge_size_pt' => 8,
        'badge_wrap' => false, // true uses each group's pdf_badge_lines.
        'badge_width_percent' => 23,
        'metadata_values_uppercase' => true,
        'metadata_label_width_mm' => null, // null sizes the first column from its field labels.
        'metadata_rule_color' => '#c6ced7',
        'metadata_rule_width_mm' => 0.2,
        'metadata_cell_padding_vertical_mm' => 1.25,
        'metadata_cell_padding_horizontal_mm' => 2.3,
        'header_separator_color' => '#a9b0b7',
        'header_separator_width_mm' => 0.45,
        'text_color' => '#1f2933',
        'footer_color' => '#52606d',
        'credit_prefix' => 'Software Developed by:',
        'credit_team' => 'IT Section, BPSC',
        'page_label' => 'Page {PAGENO} of {nbpg}',
        'generated_at_format' => 'd M Y, h:i:s A',
        'table' => [
            'rule_color' => '#c6ced7',
            'rule_width_mm' => 0.2,
            'header_background' => '#f2f5f7',
            'total_background' => '#f2f5f7',
            'cell_padding_vertical_mm' => 2.8,
            'cell_padding_horizontal_mm' => 2.6,
            'serial_width_mm' => 16,
            'numeric_min_width_mm' => 15,
            'numeric_character_width_mm' => 2.3,
            'numeric_max_width_mm' => 33,
            'numeric_max_share' => 0.62,
            'rows_per_html_batch' => 120,
        ],
    ],
    'groups' => [
        'applicant' => ['label' => 'Eligible Applicant', 'pdf_badge_lines' => ['Eligible', 'Applicant'], 'text' => '#20477d', 'background' => '#eaf2fc', 'border' => '#8aa7ca'],
        'preliminary' => ['label' => 'Preliminary Passed', 'pdf_badge_lines' => ['Preliminary', 'Passed'], 'text' => '#70400c', 'background' => '#fff3de', 'border' => '#d6ab6b'],
        'written' => ['label' => 'Written Passed', 'pdf_badge_lines' => ['Written', 'Passed'], 'text' => '#553785', 'background' => '#f1ebfc', 'border' => '#b29cce'],
        'recommended' => ['label' => 'Recommended', 'pdf_badge_lines' => ['Recommended'], 'text' => '#215945', 'background' => '#e7f4ed', 'border' => '#8eb6a5'],
    ],
];
