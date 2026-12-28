@if ($can_post_reply)
<form action="{{$self}}?mode=reply" method="post" class="postform" enctype="multipart/form-data" autocomplete="off">
  <table>
    <tr>
      <td>{{ $ui['name'] }} @if ($use_name) * @endif</td>
      <td><input type="text" name="name" size="18" value="{{$name_cookie}}" autocomplete="off" @if ($use_name) required @endif maxlength="{{$max_name}}" data-trip-preview-input><output data-trip-preview hidden aria-live="polite"></output></td>
    </tr>
    <tr>
      <td>{{ $ui['mail'] }}</td>
      <td><input type="text" name="mail" size="18" value="{{$email_cookie}}" autocomplete="off" maxlength="{{$max_email}}" data-trip-preview-input><output data-trip-preview hidden aria-live="polite"></output></td>
    </tr>
    <tr>
      <td>{{ $ui['url'] }}</td>
      <td><input type="text" name="url" size="18" value="{{$url_cookie}}" autocomplete="off" maxlength="{{$max_url}}"></td>
    </tr>
    <tr>
      <td>{{ $ui['subject'] }} @if ($use_sub) * @endif</td>
      <td>
        @if ($use_resub)
          <input type="text" name="sub" size="18" value="Re:{{$bbsline['sub']}}" autocomplete="off" @if ($use_sub) required @endif maxlength="{{$max_sub}}">
        @else
          <input type="text" name="sub" size="18" value="" autocomplete="off" @if ($use_sub) required @endif maxlength="{{$max_sub}}">
        @endif
        <input type="hidden" name="picfile" value="">
        <input type="hidden" name="parent" value="{{$resno}}">
        <input type="hidden" name="invz" value="0">
        <input type="hidden" name="img_w" value="0">
        <input type="hidden" name="img_h" value="0">
        <input type="hidden" name="time" value="0">
        <input type="hidden" name="sodane" value="0">
        <input type="hidden" name="modid" value="{{$resno}}">
        <input type="hidden" name="resto" value="{{$resno}}">
        @if ($token != null)
          <input type="hidden" name="token" value="{{$token}}">
        @else
          <input type="hidden" name="token" value="">
        @endif
      </td>
    </tr>
    <tr>
      <td>{{ $ui['comment'] }}&nbsp;*<div class="label-width" aria-hidden="true">{{ $ui['post_preview'] }}<br>{{ $ui['image_alt'] }}</div></td>
      <td>
        <textarea name="com" rows="5" cols="48" id="p_input_com" autocomplete="off" onkeydown="if(event.ctrlKey&&event.keyCode==13){document.getElementById('submit').click();return false};"></textarea required maxlength="{{$max_com}}">
      </td>
    </tr>
    <tr data-image-alt-row hidden>
      <td><label for="image_alt_reply_{{$resno}}">{{ $ui['image_alt'] }}</label></td>
      <td><input type="text" name="image_alt" id="image_alt_reply_{{$resno}}" size="48" maxlength="500" aria-describedby="image_alt_reply_help_{{$resno}}" data-image-alt-input disabled> <small id="image_alt_reply_help_{{$resno}}">{{ $ui['reply_alt_help'] }}</small></td>
    </tr>
    @if ($use_image_upload)
    <tr>
      <td>{{ $ui['image'] }}</td>
      <td><input type="file" name="image_upload" accept="{{$upload_accept}}" data-image-upload-file> <button class="button" type="button" data-image-upload-cancel disabled>{{ $ui['clear_selection'] }}</button>{{ strtr($ui['image_size'], ['{format}' => $upload_format_label, '{size}' => $upload_max_kb]) }}<small>{{ strtr($ui['image_save'], ['{size}' => $upload_resize_label, '{format}' => $upload_output_format]) }}</small><small>{{ $ui['still_frame'] }}</small></td>
    </tr>
    @endif
    @if ($use_animation_upload)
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
    @if ($use_nsfw)
    <tr>
      <td>NSFW</td>
      <td><input type="checkbox" name="nsfw" value="1" id="nsfw_reply_button_{{$resno}}"><label for="nsfw_reply_button_{{$resno}}">{{ $ui['reply_nsfw'] }}</label></td>
    </tr>
    @else
    <input type="hidden" name="nsfw" value="0">
    @endif
    <tr>
      <td>{{ $ui['password'] }}</td>
      <td>
        <input type="password" name="pwd" size="8" value="{{$pwd_cookie}}" autocomplete="new-password" onkeydown="if(event.ctrlKey&&event.keyCode==13){document.getElementById('submit').click();return false};">
        {{ $ui['password_help'] }}
      </td>
    </tr>
    <tr>
      <td><input type="submit" id="submit" name="send" value="{{ $ui['post'] }}"></td>
      <td>
        {{ $ui['keyboard_submit'] }}
      </td>
    </tr>
  </table>
</form>
@else
<p>{{ $ui['admin_only_reply'] }}</p>
@endif
