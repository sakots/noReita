<!DOCTYPE html>
<html lang="{{ $ui_locale ?? 'ja' }}">
<head>
  <meta charset="utf-8">
  <title>{{ $ui['admin_temporary_images'] }} - {{$board_title}}</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  @include('components.monoreita_headCss')
  @include('components.monoreita_customCss')
</head>
<body>
  <header id="header">
    <h1><a href="{{$self}}">{{$board_title}}</a></h1>
    <p class="top menu"><a href="{{$self}}?mode=admin">[{{ $ui['admin_back'] }}]</a> <a href="{{$self}}">[{{ $ui['admin_board'] }}]</a></p>
    @include('components.monoreita_localePicker')
    <hr>
    <section class="epost">
      <p>{{ $ui['admin_heading'] }} / {{ $ui['admin_temporary_images'] }}</p>
      <form action="{{$self}}?mode=admin_logout" method="post">
        <input type="hidden" name="token" value="{{$token}}">
        <input class="button" type="submit" value="{{ $ui['admin_logout'] }}">
      </form>
    </section>
  </header>
  <main>
    <section class="thread">
      <h2>{{ $ui['admin_temporary_images'] }}</h2>
      <p class="sysmsg">{{$admin_temporary_images_message}}</p>
      <p>{{ strtr($ui['admin_temporary_hint'], ['{days}' => $temporary_days, '{count}' => $admin_temporary_images_per_page]) }}</p>
      <nav aria-label="{{ $ui['admin_temporary_pagination'] }}">
        <p>
          {{ strtr($ui['admin_temporary_range'], ['{start}' => $admin_temporary_images_range_start, '{end}' => $admin_temporary_images_range_end, '{total}' => $admin_temporary_images_total, '{page}' => $admin_temporary_images_page, '{pages}' => $admin_temporary_images_total_pages]) }}
          @if ($admin_temporary_images_page > 1)
            <a href="{{$self}}?mode=admin_temporary_images&amp;page={{$admin_temporary_images_page - 1}}">[{{ $ui['admin_previous'] }}]</a>
          @endif
          @if ($admin_temporary_images_page < $admin_temporary_images_total_pages)
            <a href="{{$self}}?mode=admin_temporary_images&amp;page={{$admin_temporary_images_page + 1}}">[{{ $ui['admin_next'] }}]</a>
          @endif
        </p>
      </nav>
      <form action="{{$self}}?mode=admin_temporary_images_manage" method="post">
        <input type="hidden" name="token" value="{{$token}}">
        <p>
          <button class="button" type="submit" name="operation" value="delete_selected"
            data-confirm="{{ $ui['admin_temporary_confirm_selected'] }}" onclick="return confirm(this.dataset.confirm);">{{ $ui['admin_temporary_delete_selected'] }}</button>
          <button class="button" type="submit" name="operation" value="cleanup_expired"
            data-confirm="{{ $ui['admin_temporary_confirm_cleanup'] }}" onclick="return confirm(this.dataset.confirm);">{{ $ui['admin_temporary_cleanup'] }}</button>
        </p>
        @if (empty($admin_temporary_images))
          <p>{{ $ui['admin_no_temporary'] }}</p>
        @else
          <p>{{ strtr($ui['admin_temporary_displayed'], ['{start}' => $admin_temporary_images_range_start, '{end}' => $admin_temporary_images_range_end]) }}</p>
          <table class="delfo">
            <tr><th><input type="checkbox" id="temporary-image-select-all" aria-label="{{ $ui['admin_select_all'] }}"></th><th>{{ $ui['image'] }}</th><th>{{ $ui['admin_file'] }}</th><th>{{ $ui['admin_saved_at'] }}</th><th>{{ $ui['admin_info'] }}</th><th>{{ $ui['admin_status'] }}</th></tr>
            @foreach ($admin_temporary_images as $image)
              <tr>
                <td><input type="checkbox" name="temporary_image[]" value="{{$image['filename']}}" aria-label="{{ strtr($ui['admin_select_file'], ['{file}' => $image['filename']]) }}"></td>
                <td><a href="{{$image['url']}}" target="_blank" rel="noopener"><img src="{{$image['url']}}" alt="{{$image['filename']}}" style="max-width:160px;max-height:120px;"></a></td>
                <td>{{$image['filename']}}</td>
                <td>{{$image['modified']}}</td>
                <td>{{$image['tool']}} / {{ strtr($ui['admin_related_files'], ['{count}' => $image['related_files']]) }} / {{$image['size']}}@if ($image['resto'] !== '')<br>{{ strtr($ui['admin_reply_to'], ['{post}' => $image['resto']]) }}@endif @if ($image['paint_time'] !== '')<br>{{ strtr($ui['admin_paint_time'], ['{time}' => $image['paint_time']]) }}@endif</td>
                <td>@if ($image['expired']){{ $ui['admin_expired'] }}@else {{ $ui['admin_retained'] }} @endif</td>
              </tr>
            @endforeach
          </table>
        @endif
      </form>
      <nav aria-label="{{ $ui['admin_temporary_pagination'] }}">
        <p>
          @if ($admin_temporary_images_page > 1)
            <a href="{{$self}}?mode=admin_temporary_images&amp;page={{$admin_temporary_images_page - 1}}">[{{ $ui['admin_previous'] }}]</a>
          @endif
          {{$admin_temporary_images_page}} / {{$admin_temporary_images_total_pages}}
          @if ($admin_temporary_images_page < $admin_temporary_images_total_pages)
            <a href="{{$self}}?mode=admin_temporary_images&amp;page={{$admin_temporary_images_page + 1}}">[{{ $ui['admin_next'] }}]</a>
          @endif
        </p>
      </nav>
    </section>
  </main>
  <footer id="footer">@include('components.monoreita_footerCopy')</footer>
  <script>
    document.getElementById('temporary-image-select-all')?.addEventListener('change', function () {
      document.querySelectorAll('input[name="temporary_image[]"]').forEach((checkbox) => { checkbox.checked = this.checked; });
    });
  </script>
</body>
</html>
