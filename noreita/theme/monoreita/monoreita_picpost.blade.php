<!DOCTYPE html>
<html lang="{{ $ui_locale ?? 'ja' }}">

<head>
  <meta charset="utf-8">
  <title>{{$board_title}}</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  @include('components.monoreita_headCss')
  @include('components.monoreita_customCss')
</head>

<body>
  <header>
    <h1><a href="{{$self}}">{{$board_title}}</a></h1>
    <div>
      <a href="{{$home}}" target="_top">[{{ $ui['home'] }}]</a>
      @include('components.monoreita_adminSession')
    </div>
    @include('components.monoreita_localePicker', ['return_form' => ($picmode ?? '') === 'is_temp' ? 'pictmp' : 1, 'return_thread' => ($resto ?? 0) > 0 ? $resto : null])
    <hr>
    <section>
      <p class="menu">
        <a href="{{$self}}">[{{ $ui['top'] }}]</a>
      </p>
    </section>
    <section>
      <p class="sysmsg">{{$message}}</p>
    </section>
    <hr>
  </header>
  <main>
    <section>
      <div class="thread">
        <h2 class="oekaki">{{ $ui['post_form'] }}</h2>
        <div class="tmpimg">
          @if (isset($temp))
          <div>
            @foreach ($temp as $tmp)
            <div class="imgs">
              @if (isset($tmp['src']) && isset($tmp['src_name']))
              <figure>
                <img src="{{$tmp['src']}}" alt="{{ $ui['pending_alt'] }}{{$tmp['src_name']}}">
                <figcaption>{{$tmp['src_name']}}[{{$tmp['date']}}] {{ $ui['pending_draw_time'] }}{{$tmp['utime']}}</figcaption>
              </figure>
              @endif
            </div>
            @endforeach
          </div>
          @else
          <p>{{ $ui['no_drawing'] }}</p>
          @endif
        </div>
        @if (isset($temp) || $use_image_upload)
        <form class="ppost postform" action="{{$self}}?mode=regist" method="post" enctype="multipart/form-data" autocomplete="off">
          @if (isset($selected_picfile) && (!isset($temp) || count($temp) <= 1))<input type="hidden" name="picfile" value="{{$selected_picfile}}">@endif
          <table>
            <tr>
              <td>{{ $ui['name'] }} @if ($use_name) * @endif</td>
              <td><input type="text" name="name" size="28" value="{{$name_cookie}}" autocomplete="off" @if ($use_name) required @endif maxlength="{{$max_name}}" data-trip-preview-input><output data-trip-preview hidden aria-live="polite"></output></td>
            </tr>
            <tr>
              <td>{{ $ui['mail'] }}</td>
              <td><input type="text" name="mail" size="28" value="{{$email_cookie}}" autocomplete="off" maxlength="{{$max_email}}" data-trip-preview-input><output data-trip-preview hidden aria-live="polite"></output></td>
            </tr>
            <tr>
              <td>{{ $ui['url'] }}</td>
              <td><input type="text" name="url" size="28" value="{{$url_cookie}}" autocomplete="off" maxlength="{{$max_url}}"></td>
            </tr>
            <tr>
              <td>{{ $ui['subject'] }} @if ($use_sub) * @endif</td>
              <td>
                <input type="text" name="sub" size="35" autocomplete="off" @if ($use_sub) required @endif maxlength="{{$max_sub}}">
              </td>
            </tr>
            <tr>
              <td>{{ $ui['comment'] }}&nbsp;@if ($use_com)*@else<span style="visibility: hidden">*</span>@endif<div class="label-width" aria-hidden="true">{{ $ui['post_preview'] }}<br>{{ $ui['image_alt'] }}</div></td>
              <td><textarea name="com" cols="48" rows="5" wrap="soft" autocomplete="off" onkeydown="if(event.ctrlKey&&event.keyCode==13){document.getElementById('submit').click();return false};" @if ($use_com) required @endif maxlength="{{$max_com}}"></textarea></td>
            </tr>
            @if (isset($selected_picfile))
              <tr data-image-alt-row>
                <td><label for="image_alt">{{ $ui['image_alt'] }}</label></td>
                <td><input type="text" name="image_alt" id="image_alt" size="48" maxlength="500" aria-describedby="image_alt_help" data-image-alt-input> <small id="image_alt_help">{{ $ui['image_alt_help'] }}</small></td>
              </tr>
            @else
              <tr data-image-alt-row hidden>
                <td><label for="image_alt">{{ $ui['image_alt'] }}</label></td>
                <td><input type="text" name="image_alt" id="image_alt" size="48" maxlength="500" aria-describedby="image_alt_help" data-image-alt-input disabled> <small id="image_alt_help">{{ $ui['image_alt_help'] }}</small></td>
              </tr>
            @endif
            @if (isset($temp) && (!isset($selected_picfile) || count($temp) > 1))
            <tr>
              <td>{{ $ui['drawings'] }}</td>
              <td>
                <select name="picfile">
                  @if (!isset($selected_picfile))
                  <option value="">{{ $ui['skip_drawing'] }}</option>
                  @endif
                  @foreach ($temp as $tmp)
                  @if (isset($tmp['src_name'])) <option value="{{$tmp['src_name']}}" @if (isset($selected_picfile) && $tmp['src_name'] === $selected_picfile) selected @endif>{{$tmp['src_name']}}</option>
                  @endif
                  @endforeach
                </select>
              </td>
            </tr>
            @endif
            @if ($use_image_upload && !isset($selected_picfile))
            <tr>
              <td>{{ $ui['image'] }}</td>
              <td>
                <input type="file" name="image_upload" accept="{{$upload_accept}}" data-image-upload-file>
                <button class="button" type="button" data-image-upload-cancel disabled>{{ $ui['clear_selection'] }}</button>{{ strtr($ui['image_size'], ['{format}' => $upload_format_label, '{size}' => $upload_max_kb]) }}
                <small>{{ strtr($ui['image_save'], ['{size}' => $upload_resize_label, '{format}' => $upload_output_format]) }}</small>
                <small>{{ $ui['still_frame'] }}</small>
              </td>
            </tr>
            @endif
            @if ($use_animation_upload && !isset($selected_picfile))
            <tr>
              <td>{{ $ui['animation'] }}</td>
              <td>
                <input type="file" name="animation_upload" accept="{{$animation_upload_accept}}" data-animation-upload-file>
                <button class="button" type="button" data-animation-upload-cancel disabled>{{ $ui['clear_selection'] }}</button>
                {{ strtr($ui['animation_size'], ['{format}' => $animation_upload_format_label, '{size}' => $animation_upload_max_kb]) }}
                <span data-animation-upload-status aria-live="polite"></span>
              </td>
            </tr>
            @endif
            <tr data-post-preview-row hidden>
              <td>{{ $ui['post_preview'] }}</td>
              <td><section data-post-preview><div data-post-preview-content aria-live="polite"></div><div data-image-upload-preview aria-live="polite"></div><div data-animation-upload-preview aria-live="polite"></div></section></td>
            </tr>
            <tr>
              <td>{{ $ui['password'] }}</td>
              <td>
                <input type="password" name="pwd" size="8" value="{{$pwd_cookie}}" autocomplete="new-password" onkeydown="if(event.ctrlKey&&event.keyCode==13){document.getElementById('submit').click();return false};">
                {{ $ui['password_help'] }}
              </td>
            </tr>
            @if ($use_nsfw)
            <tr>
              <td>NSFW</td>
              <td>
                <input type="checkbox" name="nsfw" value="1" id="nsfw_button">
                <label for="nsfw_button">{{ $ui['post_nsfw'] }}</label>
              </td>
            </tr>
            @else
            <input type="hidden" name="nsfw" value="0">
            @endif
            <tr>
              <td>
                <input type="submit" id="submit" name="send" value="{{ $ui['post'] }}">
                <input type="hidden" name="parent" value="{{$parent}}">
                <input type="hidden" name="invz" value="0">
                <input type="hidden" name="img_w" value="0">
                <input type="hidden" name="img_h" value="0">
                <input type="hidden" name="sodane" value="0">
                @if (isset($resto) && $resto != null)
                <input type="hidden" name="resto" value="{{$resto}}">
                @endif
                @if ($token != null)
                <input type="hidden" name="token" value="{{$token}}">
                @else
                <input type="hidden" name="token" value="">
                @endif
              </td>
              <td>
                {{ $ui['keyboard_submit'] }}
              </td>
            </tr>
          </table>
        </form>
        @endif
      </div>
    </section>
  </main>
  <footer id="footer">
    @include('components.monoreita_footerCopy')
  </footer>
  <script data-labels="{{ json_encode(array_filter($ui ?? [], static fn ($key) => str_starts_with($key, 'trip_preview_'), ARRAY_FILTER_USE_KEY)) }}" src="trip-preview.js?v={{$trip_preview_version}}" data-endpoint="{{$self}}?mode=trip_preview"></script>
  <script data-labels="{{ json_encode(array_filter($ui ?? [], static fn ($key) => str_starts_with($key, 'post_preview_'), ARRAY_FILTER_USE_KEY)) }}" src="post-preview.js?v={{$post_preview_version}}"></script>
  @if ($use_image_upload)
  <script data-labels="{{ json_encode(array_filter($ui ?? [], static fn ($key) => str_starts_with($key, 'animation_upload_'), ARRAY_FILTER_USE_KEY)) }}" src="animation-upload.js?v={{$animation_upload_version}}" data-endpoint="{{$self}}?mode=animation_upload"
    data-neo-dir="{{$neo_dir}}" data-tegaki-dir="{{$tegaki_dir}}"
    data-tegaki-enabled="{{$use_tegaki ? '1' : '0'}}"
    data-max-work-bytes="{{$animation_upload_max_bytes}}"
    data-max-width="{{$pmax_w}}" data-max-height="{{$pmax_h}}"
    data-upload-resize-width="{{$upload_resize_width}}" data-upload-resize-height="{{$upload_resize_height}}"
    data-upload-output-format="{{$upload_output_format}}"></script>
  @endif
</body>

</html>
