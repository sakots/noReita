@php
  $bbsline_image_alt = ($bbsline['image_alt'] ?? '') !== '' ? $bbsline['image_alt'] : strtr($ui['posted_image_alt'], ['{name}' => $bbsline['a_name'] ?? '', '{subject}' => $bbsline['sub'] ?? '']);
@endphp
<h5>
  {{$bbsline['tool']}} ({{$bbsline['img_w']}}x{{$bbsline['img_h']}})
  @if ($bbsline['psec'] != null)
    @if ($display_painttime) {{ $ui['draw_time'] }}{{$bbsline['utime']}} @endif
  @endif
  @if ($bbsline['nsfw'] == 1)
    ★NSFW
  @endif
</h5>
<h5>
  <a target="_blank" href="{{$path}}{{$bbsline['picfile']}}">{{$bbsline['picfile']}}</a>
  <a class="copy-image" href="{{$path}}{{$bbsline['picfile']}}" data-image-clipboard-copying="{{ $ui['image_clipboard_copying'] }}" data-image-clipboard-copied="{{ $ui['image_clipboard_copied'] }}" data-image-clipboard-failed="{{ $ui['image_clipboard_failed'] }}" data-image-url="{{$path}}{{$bbsline['picfile']}}"><span class="carbon--copy-to-clipboard" aria-hidden="true"></span> <span class="copy-image-label">{{ $ui['copy_image'] }}</span></a>
  @if ($bbsline['pchfile'] && (!isset($bbsline['ctype']) || $bbsline['ctype'] !== 'img') && in_array($bbsline['tool'], ['neo', 'PaintBBS NEO', 'ShiPainter NEO', 'Tegaki', 'Tegaki.js'], true))
    <a href="{{$self}}?mode=anime&amp;pch={{$bbsline['pchfile']}}" target="_blank"><span class="mdi--animation-play"></span>{{ $ui['animation'] }}</a>
  @endif
  @if ($use_continue)
    <a href="{{$self}}?mode=continue&amp;no={{$bbsline['picfile']}}"><span class="fa7-solid--paint-brush"></span>{{ $ui['continue_drawing'] }}</a>
  @endif
</h5>
<div class="item_image">
  <a class="luminous" href="{{$path}}{{$bbsline['picfile']}}">
    <span @if ($bbsline['nsfw'] == 1) class="nsfw@if (str_ends_with($bbsline['picfile'], '.avif')) nsfw-browser-blur@endif" @endif>
      @if ($bbsline['nsfw'] == 1 && str_ends_with($bbsline['picfile'], '.avif'))
        <img src="{{$path}}{{$bbsline['picfile']}}" alt="{{$bbsline_image_alt}}" loading="lazy" class="image">
      @elseif ($bbsline['thumb'])
        <img src="{{$path}}{{$bbsline['thumb']}}" alt="{{$bbsline_image_alt}}" loading="lazy" class="image">
      @else
        <img src="{{$path}}{{$bbsline['picfile']}}" alt="{{$bbsline_image_alt}}" loading="lazy" class="image">
      @endif
    </span>
  </a>
</div>
