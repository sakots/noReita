<section>
  <div class="thread">
    <h1 class="oekaki">{{ $ui['continue_drawing'] }}</h1>
    @foreach ($oya as $bbsline)
      @php
        $bbsline_image_alt = ($bbsline['image_alt'] ?? '') !== '' ? $bbsline['image_alt'] : strtr($ui['posted_image_alt'], ['{name}' => $bbsline['a_name'] ?? '', '{subject}' => $bbsline['sub'] ?? '']);
      @endphp
      <figure>
        <img src="{{$path}}{{$bbsline['picfile']}}" alt="{{$bbsline_image_alt}}">
        <figcaption>
          {{$bbsline['picfile']}}
          @if ($display_painttime && ($bbsline['psec'] != null))
            {{ $ui['draw_time'] }}{{$bbsline['utime']}}
          @endif
        </figcaption>
      </figure>
      <hr class="hr">
      <form action="{{$self}}" method="post" enctype="multipart/form-data">
        <input type="hidden" name="mode" value="contpaint">
        <input type="hidden" name="anime" value="true">
        <input type="hidden" name="picw" value="{{$bbsline['img_w']}}">
        <input type="hidden" name="pich" value="{{$bbsline['img_h']}}">
        <input type="hidden" name="no" value="{{$bbsline['tid']}}">
        @if ($ctype_pch && $tool !== 'shi')
          <input type="hidden" name="pch" value="{{$bbsline['pchfile']}}">
        @endif
        <input type="hidden" name="img" value="{{$bbsline['picfile']}}">
        <select class="form" name="ctype">
          @if ($ctype_pch && $tool !== 'shi')
            <option value="pch" selected>{{ $ui['continue_from_animation'] }}</option>
          @endif
          <option value="img" @if (!$ctype_pch) selected @endif>{{ $ui['continue_from_image'] }}</option>
          @if ($has_psd && !$ctype_pch)
            <option value="psd" class="klecks-psd-option" hidden>{{ $ui['continue_from_psd'] }}</option>
          @endif
        </select>
        <select class="form" name="type">
          <option value="rep">{{ $ui['continue_replace'] }}</option>
          <option value="new">{{ $ui['continue_new'] }}</option>
        </select>
        @if ($passflag) Pass<input class="form" type="password" name="pwd" size="8" value="" autocomplete="off"> @endif
        @if (!$ctype_pch)
          <label for="tools">{{ $ui['tool'] }}</label>
          <select name="tools" class="continue-tools">
            <option value="neo">PaintBBS NEO</option>
            @if (!empty($use_shipainter_neo))<option value="sneo"{{ $tool === 'sneo' ? ' selected' : '' }}>ShiPainter NEO</option>@endif
            @if ($use_chicken)<option value="chicken">ChickenPaint</option> @endif
            @if ($use_klecks)<option value="klecks">Klecks</option> @endif
            @if ($use_tegaki)<option value="tegaki">Tegaki</option> @endif
            @if ($use_axnos)<option value="axnos">Axnos</option> @endif
          </select>
          @if ($has_psd)
            <script>
              (() => {
                const form = document.currentScript.closest('form');
                const tools = form.querySelector('.continue-tools');
                const psd = form.querySelector('.klecks-psd-option');
                if (!tools || !psd) return;
                const updatePsdOption = () => {
                  psd.hidden = tools.value !== 'klecks';
                  if (psd.hidden && psd.selected) form.querySelector('[name="ctype"]').value = 'img';
                };
                tools.addEventListener('change', updatePsdOption);
                updatePsdOption();
              })();
            </script>
          @endif
        @else
          <input type="hidden" name="tools" value="{{$tool}}">
        @endif
        @if (in_array($tool, ['neo', 'shi', 'sneo'], true))
          <label for="palettes">{{ $ui['palette'] }}</label>
          @if ($select_palettes)
            <select name="palettes" id="palettes">
            @foreach ($pallets_dat as $palette)
              <option value="{{$pallets_dat[$loop->index][1]}}" id="{{$loop->index}}">{{$pallets_dat[$loop->index][0]}}</option>
            @endforeach
          </select>
          @else
            <select name="palettes" id="palettes">
            <option value="neo">{{ $ui['palette_default'] }}</option>
          </select>
          @endif
        @endif
        <input class="button" type="submit" value="{{ $ui['continue_drawing'] }}">
      </form>
      <ul>
        @if ($passflag)
          @if ($newpost_nopassword)
            <li>{{ $ui['continue_help_new'] }}</li>
          @else
            <li>{{ $ui['continue_help_password'] }}</li>
          @endif
        @endif
      </ul>
    @endforeach
  </div>
</section>
