.rs-table {
    width: 100%;
    border-collapse: collapse;
    font-family: {{ $style['body_font'] }};
    font-size: {{ $style['body_size_pt'] }}pt;
    line-height: {{ $style['line_height'] }};
    color: {{ $style['text_color'] }};
}
.rs-table th, .rs-table td {
    border: {{ $style['table']['rule_width_mm'] }}mm solid {{ $style['table']['rule_color'] }};
    padding: {{ $style['table']['cell_padding_vertical_mm'] }}mm {{ $style['table']['cell_padding_horizontal_mm'] }}mm;
    vertical-align: middle;
}
.rs-table th { background-color: {{ $style['table']['header_background'] }}; text-align: center; font-weight: bold; }
.rs-table td.num { text-align: right; }
.rs-table th.section-title { text-align: left; }
.rs-table .serial { text-align: center; }
.rs-table th.serial { white-space: nowrap; }
.rs-table td.num { white-space: nowrap; }
.rs-table td.total-value { font-weight: bold; }
.rs-table .total td { background-color: {{ $style['table']['total_background'] }}; font-weight: bold; }

.rs-metadata {
    width: 100%;
    border-collapse: collapse;
    font-family: {{ $style['header_font'] }};
    font-size: {{ $style['header_size_pt'] }}pt;
    line-height: {{ $style['line_height'] }};
    color: {{ $style['text_color'] }};
}
.rs-metadata td {
    border: {{ $style['metadata_rule_width_mm'] }}mm solid {{ $style['metadata_rule_color'] }};
    padding: {{ $style['metadata_cell_padding_vertical_mm'] }}mm {{ $style['metadata_cell_padding_horizontal_mm'] }}mm;
    vertical-align: top;
}
