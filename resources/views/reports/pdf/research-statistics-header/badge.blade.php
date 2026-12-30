<table style="width:{{ $badgeWidth }};border-collapse:collapse;font-family:{{ $style['header_font'] }};font-size:{{ $style['badge_size_pt'] }}pt;line-height:{{ $style['header_line_height'] }};">
    <tr>
            <td style="text-align:center;border:.25mm solid {{ $group['border'] }};background-color:{{ $group['background'] }};color:{{ $group['text'] }};padding:1.5mm;white-space:nowrap"><strong>
                @foreach($badgeLines as $line)
                    {{ mb_strtoupper($line) }}@unless($loop->last)<br>@endunless
                @endforeach
            </strong></td>
    </tr>
</table>
