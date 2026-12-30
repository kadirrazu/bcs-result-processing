<table style="width:100%;border-collapse:collapse;font-family:{{ $style['footer_font'] }};font-size:{{ $style['footer_size_pt'] }}pt;line-height:{{ $style['line_height'] }};color:{{ $style['footer_color'] }}">
    <tr>
        <td align="center" style="border-top:{{ $style['footer_separator_width_mm'] }}mm solid {{ $style['footer_separator_color'] }};padding:{{ $style['footer_row_gap_mm'] }}mm 0 0;text-align:center;white-space:nowrap;letter-spacing:{{ $letterSpacing }}pt">
            {{ $style['credit_prefix'] }} <strong>{{ $style['credit_team'] }}</strong>, <strong>Report ID:</strong> {{ $reportId }}, <strong>Generated On:</strong> {{ $generatedOn }}, <strong>{{ $style['page_label'] }}</strong>
        </td>
    </tr>
</table>
