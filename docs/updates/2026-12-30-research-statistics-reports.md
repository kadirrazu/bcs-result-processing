# Research & Statistics report updates

The reporting catalogue retains the existing applicant, preliminary, written and
recommended reports. The new recommended views break down the published A5
population by actual allocated cadre or post code, with separate reports for the
overall counts, division, district and bachelor subject. The General and
Technical reports retain their cohort totals. The Education reports use the same
Education cohort and show each allocated cadre or post separately. The division
and district reports give each cadre a named section with a subtotal, followed
by a grand total for the report. The education cohort can overlap the
technical cohort.

The full institution report sorts by recommendation count descending and uses
institution name for equal counts. The Top 10 report retains its own subtotal.
Age uses the examination's Age Calculation Date and shows 21–23, 24–26, 27–29
and 30 and above, including zero-count ranges. Below 21 and Unknown Age remain
visible when present in the data. All report groups retain unknown gender counts.

## PDF settings

Edit `config/statistics-report-settings.php` to tune page orientation, margins,
signature space and the footer's offset from the paper edge. The default footer
offset is 6.35 mm (0.25 inch). The header, body and footer have separate font and
size settings. All three default to Arial at 10 pt with a shared line height of
1.15. The footer credit defaults to 8 pt independently of the page number. The table and metadata grid have separate vertical and horizontal cell
padding settings. The first metadata column is automatically fitted to its
labels unless `metadata_label_width_mm` is set. Metadata values are uppercase by
default and can be changed with `metadata_values_uppercase`. The header
separator thickness and color can also be tuned.

The PDF renderer uses `arial.ttf` and `arialbd.ttf` from the Windows Fonts
directory. On other servers set `STATISTICS_REPORT_FONT_DIR` to a directory
containing those files. When Arial is unavailable, the configured fallback
defaults to the bundled FreeSans font.

The default report groups are Eligible Applicant, Preliminary Passed, Written
Passed and Recommended. Badges use a single line by default. Set `badge_wrap`
to true to use the configured lines in each group.
HTML inherits application typography. Both formats use a full grid and
right-aligned numeric counts, centered serial numbers and headings, and bold totals.

Run `php artisan optimize:clear` after applying the package or changing the
configuration. No database migration or frontend asset rebuild is required.
