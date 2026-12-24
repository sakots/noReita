<section>
  <div class="thread">
    <h1 class="oekaki">{{ $ui['post_form'] ?? '投稿フォーム' }}</h1>
    @foreach ($oya as $bbsline)
      @php
        $bbsline_image_alt = ($bbsline['image_alt'] ?? '') !== '' ? $bbsline['image_alt'] : strtr($ui['posted_image_alt'] ?? '投稿画像（{name}）: {subject}', ['{name}' => $bbsline['a_name'] ?? '', '{subject}' => $bbsline['sub'] ?? '']);
      @endphp
      <form class="ppost postform" action="{{$self}}?mode=editexec" method="post" autocomplete="off">
        <table>
          <tr>
            <td>{{ $ui['name'] ?? 'name' }}</td>
            <td><input type="text" name="name" size="28" autocomplete="off" value="{{$bbsline['input_name'] ?? $bbsline['a_name']}}" maxlength="{{$max_name}}" data-trip-preview-input><output data-trip-preview hidden aria-live="polite"></output></td>
          </tr>
          <tr>
            <td>{{ $ui['mail'] ?? 'mail' }}</td>
            <td><input type="text" name="mail" size="28" autocomplete="off" value="{{$bbsline['input_mail'] ?? $bbsline['mail']}}" maxlength="{{$max_email}}" data-trip-preview-input><output data-trip-preview hidden aria-live="polite"></output></td>
          </tr>
          <tr>
            <td>URL</td>
            <td><input type="text" name="url" size="28" autocomplete="off" value="{{$bbsline['a_url']}}" maxlength="{{$max_url}}"></td>
          </tr>
          <tr>
            <td>{{ $ui['subject'] ?? 'subject' }}</td>
            <td>
            <input type="text" name="sub" size="35" autocomplete="off" value="{{$bbsline['sub']}}" maxlength="{{$max_sub}}">
            <input type="hidden" name="invz" value="0">
            <input type="hidden" name="sodane" value="{{$bbsline['sodane']}}">
            <input type="hidden" name="nsfw" value="0">
            <input type="hidden" name="e_no" value="{{$bbsline['tid']}}">
            <input type="hidden" name="edit_image_state" value="{{$bbsline['edit_image_state']}}">
            @if ($bbsline['admin_edit'] ?? false)
            <input type="hidden" name="admin_edit" value="1">
            @endif
            @if ($token != null)
            <input type="hidden" name="token" value="{{$token}}">
            @else
            <input type="hidden" name="token" value="">
            @endif
            </td>
          </tr>
          <tr>
            <td>{{ $ui['comment'] ?? 'comment' }}</td>
            <td><textarea name="com" cols="48" rows="4" wrap="soft" autocomplete="off" onkeydown="if(event.ctrlKey&&event.keyCode==13){document.getElementById('send').click();return false};" maxlength="{{$max_com}}" required>{{$bbsline['com']}}</textarea></td>
          </tr>
          @if ($bbsline['picfile'] !== '')
          <tr>
            <td><label for="image_alt">{{ $ui['image_alt'] ?? '画像の説明' }}</label></td>
            <td><input type="text" name="image_alt" id="image_alt" size="48" maxlength="500" value="{{$bbsline['image_alt'] ?? ''}}" aria-describedby="image_alt_help"> <small id="image_alt_help">{{ $ui['reply_alt_help'] ?? '画像の内容を説明できます。' }}</small></td>
          </tr>
          <tr>
            <td>{{ $ui['admin_edit_image'] ?? 'image' }}</td>
            <td>
              <a class="luminous" href="{{$path}}{{$bbsline['picfile']}}" target="_blank">
                <span @if ((int)$bbsline['nsfw'] === 1) class="nsfw" @endif>
                  <img
                    src="{{$path}}{{$bbsline['thumbnail'] !== '' ? $bbsline['thumbnail'] : $bbsline['picfile']}}"
                    alt="{{$bbsline_image_alt}}"
                    loading="lazy"
                    class="image">
                </span>
              </a>
            </td>
          </tr>
          @endif
          @if ($use_nsfw && $bbsline['picfile'] !== '')
          <tr>
            <td>NSFW</td>
            <td>
              <input type="checkbox" name="nsfw" value="1" id="edit_nsfw" @if ((int)$bbsline['nsfw'] === 1) checked="checked" @endif>
              <label for="edit_nsfw">{{ $ui['admin_edit_nsfw'] ?? '画像をNSFWとして表示する' }}</label>
            </td>
          </tr>
          @endif
          <tr>
            <td>{{ $ui['password'] ?? 'pass' }}</td>
            <td>
              @if ($bbsline['admin_edit'] ?? false)
              <input type="hidden" name="pwd" value="">{{ $ui['admin_edit_authenticated'] ?? '管理者セッションで認証済み' }}
              @else
              <input type="password" name="pwd" size="8" value="{{$bbsline['input_password'] ?? $pwd_cookie}}" autocomplete="new-password" onkeydown="if(event.ctrlKey&&event.keyCode==13){document.getElementById('send').click();return false};">
              @endif
            </td>
          </tr>
          <tr>
            <td><input type="submit" name="send" id="send" value="{{ $ui['post'] ?? '書き込む' }}"></td>
            <td>{{ $ui['keyboard_submit'] ?? '(PCならCtrl + Enterでも書き込めます)' }}</td>
          </tr>
        </table>
      </form>
    @endforeach
  </div>
</section>
