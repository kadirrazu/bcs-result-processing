@php
    $nonCadre = $nonCadre ?? false;
    $layout = strtoupper($style['header_layout']);
    $preset = $style['header_layouts'][$layout] ?? $style['header_layouts']['B'];
    if (!array_key_exists($layout, $style['header_layouts'])) {
        $layout = 'B';
    }
    $values = array_map(fn ($value) => $style['metadata_values_uppercase'] ? mb_strtoupper((string) $value) : $value, $metadata);
    $details = array_diff_key($values, ['Exam Title' => true]);
    $badgeLines = $style['badge_wrap'] ? $group['pdf_badge_lines'] : [$group['pdf_label']];
    $badgeColumnWidth = $style['badge_width_percent'].'%';
    $centered = $layout === 'D';
    $badgeView = 'reports.pdf.research-statistics-header.badge';
    $detailsView = 'reports.pdf.research-statistics-header.details';
@endphp
<table style="width:100%;border-collapse:collapse;font-family:{{ $style['header_font'] }};font-size:{{ $style['header_size_pt'] }}pt;line-height:{{ $style['header_line_height'] }};color:{{ $style['text_color'] }}">
    @if($nonCadre)
        <tr>
            <td width="16%"></td>
            <td width="68%" style="text-align:center;padding:0 0 2mm">
                <div style="font-size:{{ $style['exam_title_size_pt'] }}pt"><strong>{{ mb_strtoupper($metadata['Exam Title']) }}</strong></div>
                <div style="padding-top:.8mm;color:{{ $group['text'] }};font-size:{{ $style['centered_group_size_pt'] }}pt">
                    <strong>{{ \App\Services\NonCadre\Reporting\NonCadreStatisticsService::DATA_HEADING }}</strong>
                </div>
            </td>
            <td width="16%" style="text-align:right;vertical-align:top;padding:0">
                @include($badgeView, ['badgeLines' => ['NON CADRE'], 'badgeWidth' => '100%'])
            </td>
        </tr>
    @elseif($layout === 'C')
        <tr>
            <td style="vertical-align:top;padding-bottom:2mm">
                <table class="rs-metadata">
                    @foreach($values as $label => $value)
                        <tr><td style="width:{{ $fieldWidth }}mm"><strong>{{ $label }}</strong></td><td>{{ $value }}</td></tr>
                    @endforeach
                </table>
            </td>
            <td style="width:{{ $badgeColumnWidth }};vertical-align:top;padding-left:2mm">
                @include($badgeView, ['badgeWidth' => '100%'])
            </td>
        </tr>
    @elseif($layout === 'B')
        <tr>
            <td colspan="2" style="text-align:center;padding:0 0 2mm">
                <div style="font-size:{{ $style['exam_title_size_pt'] }}pt"><strong>{{ mb_strtoupper($metadata['Exam Title']) }}</strong></div>
                <div style="padding-top:.8mm;color:{{ $group['text'] }};font-size:{{ $style['centered_group_size_pt'] }}pt"><strong>
                    @foreach($badgeLines as $line){{ mb_strtoupper($line) }}@unless($loop->last)<br>@endunless @endforeach
                </strong></div>
            </td>
        </tr>
    @elseif($layout === 'D')
        <tr>
            <td colspan="2" style="text-align:center;background-color:{{ $preset['band_background'] }};padding:3mm 4mm">
                <div>{{ $values['Exam Title'] }}</div>
                <table style="width:100%;border-collapse:collapse;margin-top:1mm"><tr><td style="text-align:center;color:{{ $group['text'] }};font-size:{{ $style['badge_size_pt'] }}pt;font-weight:bold">
                    @foreach($badgeLines as $line){{ mb_strtoupper($line) }}@unless($loop->last)<br>@endunless @endforeach
                </td></tr></table>
            </td>
        </tr>
        @if($details)
            <tr><td colspan="2" style="padding-bottom:2mm">@include($detailsView)</td></tr>
        @endif
    @else
        <tr>
            <td @if($layout === 'A') colspan="2" @endif style="vertical-align:middle;padding:1mm 3mm 2mm 0;background-color:{{ $preset['band_background'] }}">
                <div style="font-size:{{ $preset['title_size_pt'] }}pt;color:{{ $preset['accent'] }}"><strong>{{ $values['Exam Title'] }}</strong></div>
                @if($layout === 'A')
                    <div style="padding-top:2mm;color:{{ $group['text'] }};font-size:{{ $style['badge_size_pt'] }}pt"><strong>
                        @foreach($badgeLines as $line){{ mb_strtoupper($line) }}@unless($loop->last)<br>@endunless @endforeach
                    </strong></div>
                @endif
                @if($layout === 'A' && $details)
                    @include($detailsView)
                @endif
            </td>
            @if($layout !== 'A')
                <td style="width:{{ $badgeColumnWidth }};vertical-align:middle;padding:0 0 2mm 1mm;background-color:{{ $preset['band_background'] }}">
                    @include($badgeView, ['badgeWidth' => '100%'])
                </td>
            @endif
        </tr>
        @if($layout === 'E' && $details)
            <tr><td colspan="2" style="border-top:.2mm solid {{ $style['metadata_rule_color'] }};padding-bottom:2mm">@include($detailsView)</td></tr>
        @endif
    @endif
    {{-- Use a stroked border, as in the footer, so PDF viewers rasterize both rules the same way. --}}
    <tr>
        <td colspan="{{ $nonCadre ? 3 : 2 }}" style="border-top:{{ $style['separator_width_mm'] }}mm solid {{ $style['separator_color'] }};padding:0;font-size:0pt;line-height:0"></td>
    </tr>
</table>
