<div style="font-family:{{ $style['body_font'] }};font-size:{{ $ending ? $style['end_note_size_pt'] : $style['body_size_pt'] }}pt;line-height:{{ $style['line_height'] }};color:{{ $style['text_color'] }};text-align:left;margin:0;padding:0">
    <strong>{{ $ending ? 'End of the Report:' : 'Report Title:' }}</strong> {{ $title }}
    @if(!$ending && ($ageDate ?? null))
        <br><strong>Age as of:</strong> {{ $ageDate }}
    @endif
</div>
