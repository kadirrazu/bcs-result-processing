<table style="width:100%;border-collapse:collapse;font-family:{{ $style['header_font'] }};font-size:{{ $style['header_size_pt'] }}pt;line-height:{{ $style['line_height'] }};color:{{ $style['text_color'] }}">
    <tr>
        <td style="vertical-align:top;padding-bottom:2mm">
            <table class="rs-metadata">
                @foreach($metadata as $label => $value)
                    <tr>
                        <td style="width:{{ $fieldWidth }}mm"><strong>{{ $label }}</strong></td>
                        <td>{{ $style['metadata_values_uppercase'] ? mb_strtoupper((string) $value) : $value }}</td>
                    </tr>
                @endforeach
            </table>
        </td>
        <td style="width:{{ $style['badge_width_percent'] }}%;vertical-align:top;padding:0 0 2mm 2mm">
            <table style="width:100%;border-collapse:collapse;font-family:{{ $style['header_font'] }};font-size:{{ $style['badge_size_pt'] }}pt;line-height:{{ $style['line_height'] }}">
                @php
                    $badgeLines = $style['badge_wrap'] ? $group['pdf_badge_lines'] : [$group['label']];
                @endphp
                <tr><td style="text-align:center;border:.25mm solid {{ $group['border'] }};background-color:{{ $group['background'] }};color:{{ $group['text'] }};padding:2mm;{{ $style['badge_wrap'] ? '' : 'white-space:nowrap' }}"><strong>@foreach($badgeLines as $line){{ mb_strtoupper($line) }}@unless($loop->last)<br>@endunless @endforeach</strong></td></tr>
            </table>
        </td>
    </tr>
    <tr>
        <td colspan="2" style="height:{{ $style['header_separator_width_mm'] }}mm;padding:0;font-size:0pt;line-height:0;background-color:{{ $style['header_separator_color'] }}"></td>
    </tr>
</table>
