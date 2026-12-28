@if (isset($resno) ? $can_post_reply : $can_create_thread)
<form action="{{$self}}" method="post" enctype="multipart/form-data">
  <p>
    <label>{{ $ui['draw_width'] }}<input class="form" type="number" min="300" max="{{$pmax_w}}" name="picw" value="{{$pdef_w}}" required></label>
    <label>{{ $ui['draw_height'] }}<input class="form" type="number" min="300" max="{{$pmax_h}}" name="pich" value="{{$pdef_h}}" required></label>
    <input type="hidden" name="mode" value="paint">
    <label for="tools">{{ $ui['tool'] }}</label>
    <select name="tools" id="tools" onchange="togglePaletteVisibility()">
      <option value="neo">PaintBBS NEO</option>
      @if (!empty($use_shipainter_neo))<option value="sneo">ShiPainter NEO</option>@endif
      @if ($use_chicken)<option value="chicken">litaChix</option> @endif
      @if ($use_klecks)<option value="klecks">Klecks</option> @endif
      @if ($use_tegaki)<option value="tegaki">Tegaki.js</option> @endif
      @if ($use_axnos)<option value="axnos">AxnosPaint</option> @endif
    </select>
    <span id="palette-container" style="display: none;">
      <label for="palettes">{{ $ui['palette'] }}</label>
      @if ($select_palettes)
      <select name="palettes" id="palettes">
        @foreach ($pallets_dat as $palette)
        <option value="{{$pallets_dat[$loop->index][1]}}" id="{{$loop->index}}">{{$pallets_dat[$loop->index][0]}}</option>
        @endforeach
      </select>
      @else
      <select name="palettes" id="palettes">
        <option value="neo" id="0">{{ $ui['palette_default'] }}</option>
      </select>
      @endif
    </span>
    @if ($useanime)
    <label><input type="checkbox" value="true" name="anime" title="{{ $ui['recording_title'] }}" @if ($defanime) checked @endif>{{ $ui['record_animation'] }}</label>
    @endif
    <button class="button" type="submit"><span class="fa7-solid--paint-brush" aria-hidden="true"></span> {{ $ui['draw'] }}</button>
    @if ($use_image_upload && !isset($resno))<a href="{{$self}}?mode=pictmp">{{ $ui['upload_image'] }}</a>@endif
    @if (isset($resno)) <input type="hidden" name="modid" value="{{$resno}}"> @endif
    @if (isset($resno)) <input type="hidden" name="resto" value="{{$resno}}"> @endif
  </p>
  <ul>
    <li>{{ strtr($ui['drawing_limits'], ['{width}' => $pmax_w, '{height}' => $pmax_h]) }}</li>
    @if ($use_image_upload)<li>{{ strtr($ui['image_limits'], ['{width}' => $upload_max_width, '{height}' => $upload_max_height, '{size}' => $upload_max_kb]) }}</li>@endif
  </ul>
</form>
@elseif (isset($resno))
<p>{{ $ui['admin_only_reply'] }}</p>
@else
<p>{{ $ui['diary_admin_only'] }}</p>
@endif
