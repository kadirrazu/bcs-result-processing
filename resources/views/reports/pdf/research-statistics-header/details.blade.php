<table style="width:100%;border-collapse:collapse;font-family:{{ $style['header_font'] }};font-size:{{ $style['header_size_pt'] }}pt;line-height:{{ $style['header_line_height'] }};color:{{ $style['text_color'] }}">
    <tr>
        @foreach($details as $label => $value)
            <td style="vertical-align:top;text-align:{{ $centered ? 'center' : 'left' }};padding:1.5mm 2mm 0 0">
                <strong style="color:{{ $preset['accent'] }}">{{ $label }}</strong><br>{{ $value }}
            </td>
        @endforeach
    </tr>
</table>
