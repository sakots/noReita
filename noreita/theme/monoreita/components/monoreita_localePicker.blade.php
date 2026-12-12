@if (isset($ui_locale))
<form class="board-locale-picker" action="{{ $self }}" method="post">
  <input type="hidden" name="mode" value="select_locale">
  <input type="hidden" name="token" value="{{ $ui_locale_token }}">
  @foreach (['return_page' => $return_page ?? null, 'return_thread' => $ui_admin_post ?? $return_thread ?? null, 'return_form' => $return_form ?? null, 'return_admin' => $ui_admin_return ?? null] as $field => $value)
    @if ($value !== null)<input type="hidden" name="{{ $field }}" value="{{ $value }}">@endif
  @endforeach
  <label>{{ $ui['locale'] }}
    <select name="locale">
      @foreach ($ui_locales as $code => $label)
        <option value="{{ $code }}" lang="{{ $code }}" @if ($code === $ui_locale) selected @endif>{{ $label }}</option>
      @endforeach
    </select>
  </label>
  <button type="submit">{{ $ui['apply_locale'] }}</button>
</form>
@endif
