# Research & Statistics report updates

The reporting catalogue retains the existing applicant, preliminary, written and
recommended reports. The new recommended views break down the published A5
population by actual allocated cadre or post code, with separate reports for the
overall counts, division, district and bachelor subject. The General, Technical and Education reports list the allocated cadres
individually. Their division and district reports give each cadre a named
section and subtotal, followed by a grand total. Subsequent tables flow onto
the same PDF page whenever there is room. The Education cohort can overlap
the Technical cohort.

The full institution report sorts by recommendation count descending and uses
institution name for equal counts. The Top 10 report retains its own subtotal.
Age uses the examination's Age Calculation Date and shows 21–23, 24–26, 27–29
and 30 and above, including zero-count ranges. Below 21 and Unknown Age remain
visible when present in the data. Unknown gender counts remain visible whenever they are nonzero. The
zero-only unknown gender column is hidden in the browser, browser print and
PDF. Tables with up to eight visible columns default to Portrait, with
Landscape used from nine columns. The browser report offers a Print Report
action.

## PDF settings

Edit `config/statistics-report-settings.php` to tune page orientation, margins,
signature space and the footer's offset from the paper edge. The default footer
offset is 4.5 mm. Header and footer rules share `pdf.separator_color` and `pdf.separator_width_mm`. The head and body default to Arial at 11 pt and
9 pt respectively. The 8 pt DejaVu Sans Mono footer puts the credit, Report ID,
generation time and bold page number on one line. The renderer adjusts character
spacing to fit the available width. The header line height is 1.5 and body and
footer use 1.15. The signature area defaults to 6.35 mm (0.25 inch) above the footer rule. Set `pdf.signature_space_mm` to tune the reservation.
The table header and total rows use neutral gray fills. Every table cell has
light gray borders and separately configurable vertical and horizontal padding.
Set `pdf.table.full_grid` to false for horizontal rules only.
Use `metadata_label_width_mm` to override automatic label sizing.
Metadata values are uppercase by default and the separator thickness and
color are configurable.

The PDF renderer uses `arial.ttf` and `arialbd.ttf` from the Windows Fonts
directory. On other servers set `STATISTICS_REPORT_FONT_DIR` to a directory
containing those files. When Arial is unavailable, the configured fallback
defaults to the bundled FreeSans font.

The default report groups are Eligible Applicant, Preliminary Passed, Written
Passed and Recommended. Set `pdf.header_layout` to choose a PDF presentation.

| Value | Presentation |
| --- | --- |
| A | Compact masthead with a horizontal group label |
| B | Centered exam title and colored report group above a rule (default) |
| C | Bordered metadata grid |
| D | Centered title band |
| E | Split masthead with a separate metadata strip |

In the default layout, the exam name and colored group repeat on each page.
Both header lines use uppercase. The Report Title caption is printed once
above the first table. Adjust `title_table_gap_mm` and `end_note_gap_mm` to
set the gaps around the tables. Multi-page
reports include an 8 pt End of the Report caption after the last table.
The footer is centered, with a light rule above it.
Set `pdf.badge_wrap` to true to use the lines in each group's `pdf_badge_lines`.

HTML inherits application typography. The tables use
centered numeric counts, serial numbers and headings, and bold totals. Use `table_number_alignment` to select center, left or right for numeric cells in HTML and PDF, including totals. Use `pdf.body_size_pt` to tune the PDF table font and first-page Report Title.

Run `php artisan optimize:clear` after applying the package or changing the
configuration. No database migration or frontend asset rebuild is required.

The default header inset is 5.7 mm. Set `pdf.header_offset_mm` to null to follow the footer inset. Cadre labels follow the effective code,
cadre name and post name, using the circular snapshot and falling back to the
cadre master when needed. Grouped report sections begin with a bullet.
