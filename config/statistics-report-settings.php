<?php

return [
    // Default center in HTML, browser print and PDF. Use left or right to align numbers horizontally.
    // Numeric cells are always vertically centered.
    'table_number_alignment' => 'center',
    'pdf' => [
        // Default A4. Other mPDF sizes include Letter and Legal.
        'paper' => 'A4',
        // Default 9. Use 7 for earlier landscape switching or a higher threshold for more Portrait reports.
        'landscape_from_columns' => 9,
        // Default no overrides. Set a report key to P (Portrait) or L (Landscape).
        'orientation_by_report' => [
            // 'recommended-institution' => 'L',
        ],
        // Default 12.7 mm (0.5 in) on each side. Use 19.05 for 0.75 in or set each edge separately.
        'margins_mm' => ['top' => 12.7, 'right' => 12.7, 'bottom' => 12.7, 'left' => 12.7],
        // Default 2.5 mm below the header separator. Use 0 for no gap or 4 for more space.
        'header_gap_mm' => 2.5,
        // Default B. A compact masthead, B centered, C bordered metadata, D centered band, E split masthead.
        'header_layout' => 'B',
        // A and E use their own masthead options. Try title_size_pt 12,
        // accent #1f2933, or #ffffff for an unshaded band.
        // B uses exam_title_size_pt and centered_group_size_pt.
        // C uses the metadata grid settings. D uses this preset's band_background.
        'header_layouts' => [
            'A' => ['title_size_pt' => 11, 'accent' => '#24415c', 'band_background' => '#ffffff'],
            'B' => [],
            'C' => [],
            'D' => ['band_background' => '#edf3f7'],
            'E' => ['title_size_pt' => 11, 'accent' => '#24415c', 'band_background' => '#eaf1f5'],
        ],
        // Default 6.35 mm (0.25 in) from the bottom. Use 12.7 for 0.5 in.
        'footer_offset_mm' => 6.35,
        // Default 5.5 mm minimum for the one-line footer. Increase for larger text.
        'footer_height_mm' => 5.5,
        // Default 6.35 mm (0.25 in) reserved above the footer rule.
        // Use 0 for no signature reservation, 12.7 for 0.5 in, or 20.32 for 0.8 in.
        'signature_space_mm' => 6.35,
        // Default Windows Fonts lookup. Set STATISTICS_REPORT_FONT_DIR to the directory containing arial.ttf and arialbd.ttf.
        'arial_font_dir' => env('STATISTICS_REPORT_FONT_DIR'),
        // Default FreeSans when Arial is unavailable. Other bundled alternatives include dejavusans.
        'arial_fallback_font' => 'freesans',
        // Default Arial. Use dejavusans or dejavusansmono for bundled alternatives.
        'header_font' => 'arial',
        // Default 11 pt for header text. Try 10 or 12 for alternative layouts.
        'header_size_pt' => 11,
        // Default 12 pt for Exam Title in the centered header. Try 11 or 13.
        'exam_title_size_pt' => 12,
        // Default 1.5 line height in the header. Use 1.2 for a tighter layout.
        'header_line_height' => 1.5,
        // Default Arial. Use freesans or dejavuserif for bundled alternatives.
        'body_font' => 'arial',
        // Default 10 pt for the PDF table and first-page Report Title. Use 9 or 11; the end note has its own setting.
        'body_size_pt' => 10,
        // Default DejaVu Sans Mono for the complete footer. Use arial for proportional type.
        'footer_font' => 'dejavusansmono',
        // Default light gray. Use another hex color such as #cbd5e1 for a darker rule.
        'footer_separator_color' => '#d7dde2',
        // Default 0.25 mm. Use 0.15 for a thinner rule or 0.4 for a heavier rule.
        'footer_separator_width_mm' => 0.25,
        // Default 1 mm above the footer text. Use 0.5 for a tighter footer or 2 for more space.
        'footer_row_gap_mm' => 1.0,
        // Default 8 pt for the complete footer. Use 9 for greater legibility.
        'footer_size_pt' => 8,
        // Default 1.15 line height for body and footer. Try 1.25 for more breathing room.
        'line_height' => 1.15,
        // Default 4 mm between the first-page title block and the table. Use 0 or 6 as alternatives.
        'title_table_gap_mm' => 4,
        // Default 8 pt for the end note. Use 9 for larger text.
        'end_note_size_pt' => 8,
        // Default 3 mm between the final table and the end note. Use 0 or 5 as alternatives.
        'end_note_gap_mm' => 3,
        // Default 3.5 mm minimum for the end-note text. The renderer expands this for a wrapped title.
        'end_note_reserve_mm' => 3.5,
        // Default 11 pt for the centered report group in layout B. Use 10 or 12.
        'centered_group_size_pt' => 11,
        // Default 9 pt for badges in the other layouts. Try 8 or 10.
        'badge_size_pt' => 9,
        // Default false for a single line. Use true to render each group's pdf_badge_lines.
        'badge_wrap' => false,
        // Default 25% of the header width for a badge. Try 20 for short names or 30 for long names.
        'badge_width_percent' => 25,
        // Default true for uppercase values in the alternate metadata layouts. Use false for source casing.
        'metadata_values_uppercase' => true,
        // Default null to size the first metadata column automatically. Use e.g. 35 for a fixed 35 mm.
        'metadata_label_width_mm' => null,
        // Default gray for the bordered metadata grid. Use any hex color, e.g. #dbe2ea.
        'metadata_rule_color' => '#c6ced7',
        // Default 0.2 mm for the metadata grid. Try 0.15 or 0.3.
        'metadata_rule_width_mm' => 0.2,
        // Default 1.25 mm above and below each metadata cell. Try 1 or 2.
        'metadata_cell_padding_vertical_mm' => 1.25,
        // Default 2.3 mm on each side of metadata cells. Try 1.5 or 3.
        'metadata_cell_padding_horizontal_mm' => 2.3,
        // Default light gray. Use #c9cfd5 for a slightly darker header rule.
        'header_separator_color' => '#e3e6e9',
        // Default 0.45 mm for the header rule. Try 0.25 mm for a finer line.
        'header_separator_width_mm' => 0.45,
        // Default dark charcoal for body text. Use #111827 or #000000 as alternatives.
        'text_color' => '#1f2933',
        // Default muted slate for footer text. Use #374151 for stronger contrast.
        'footer_color' => '#52606d',
        // Default credit lead-in below. Set alternate wording to suit your institution.
        'credit_prefix' => 'Software Developed by:',
        // Default bold attribution below. Replace with the alternate team name if needed.
        'credit_team' => 'IT Section, BPSC',
        // Default Page X of Y. Use e.g. 'Page {PAGENO}/{nbpg}' for a compact form.
        'page_label' => 'Page {PAGENO} of {nbpg}',
        // Default 31 Dec 2026 12:14:30 AM. Use 'd-m-Y H:i' for 24-hour time without seconds.
        'generated_at_format' => 'd M Y h:i:s A',
        'table' => [
            // Default 4 mm between consecutive cadre tables. Try 2 or 6.
            'section_gap_mm' => 4,
            // Default false for horizontal rules only. Use true for borders on all cell sides.
            'full_grid' => false,
            // Default pale gray. Try #cbd5e1 for higher contrast.
            'rule_color' => '#d7dde2',
            // Default 0.15 mm. Try 0.1 for a finer rule or 0.25 for a heavier rule.
            'rule_width_mm' => 0.15,
            // Default pale gray header fill. Use #ffffff for white or #e8e8e8 for stronger contrast.
            'header_background' => '#f8f8f8',
            // Default pale gray total-row fill. Use #ffffff for white.
            'total_background' => '#fafafa',
            // Default 2.2 mm above and below each table cell. Try 1.5 for density or 3 for space.
            'cell_padding_vertical_mm' => 2.2,
            // Default 2.6 mm on each side. Try 1.8 for wider tables or 3 for space.
            'cell_padding_horizontal_mm' => 2.6,
            // Default 16 mm base width for Sl. No. Try 14 or 18.
            'serial_width_mm' => 16,
            // Default 15 mm minimum numeric width. Try 12 for tight tables.
            'numeric_min_width_mm' => 15,
            // Default 2.3 mm per character in the numeric width estimate. Try 2 or 2.6.
            'numeric_character_width_mm' => 2.3,
            // Default 33 mm maximum estimated number width. Raise for unusually large totals.
            'numeric_max_width_mm' => 33,
            // Default 0.62 of available width for numeric columns. Try 0.55 to favor label columns.
            'numeric_max_share' => 0.62,
            // Default 120 rows per mPDF HTML batch. Try 60 for very large rows or 150 for smaller rows.
            'rows_per_html_batch' => 120,
        ],
    ],
    // The entries below give each group's default labels and colors.
    // label is the HTML label (e.g. Applicants). pdf_label is the PDF group heading.
    // pdf_badge_lines is an ordered list for manual line breaks when pdf.badge_wrap is true.
    // text controls the group heading color. Use #222222 for neutral text.
    // background and border affect the boxed badge styles. Try #ffffff and #d7dde2 for a neutral badge.
    'groups' => [
        'applicant' => ['label' => 'Eligible Applicant', 'pdf_label' => 'Eligible Applicant Data', 'pdf_badge_lines' => ['Eligible Applicant', 'Data'], 'text' => '#20477d', 'background' => '#eaf2fc', 'border' => '#8aa7ca'],
        'preliminary' => ['label' => 'Preliminary Passed', 'pdf_label' => 'Preliminary Passed Candidate Data', 'pdf_badge_lines' => ['Preliminary Passed', 'Candidate Data'], 'text' => '#70400c', 'background' => '#fff3de', 'border' => '#d6ab6b'],
        'written' => ['label' => 'Written Passed', 'pdf_label' => 'Written Passed Candidate Data', 'pdf_badge_lines' => ['Written Passed', 'Candidate Data'], 'text' => '#553785', 'background' => '#f1ebfc', 'border' => '#b29cce'],
        'recommended' => ['label' => 'Recommended', 'pdf_label' => 'Recommended Candidate Data', 'pdf_badge_lines' => ['Recommended', 'Candidate Data'], 'text' => '#215945', 'background' => '#e7f4ed', 'border' => '#8eb6a5'],
    ],
];
