<!DOCTYPE html>
<html lang="{{ $ui_locale ?? 'ja' }}">

<head>
  <meta charset="utf-8">
  <title>@if ($admin_log_is_audit ?? false){{ $ui['admin_audit_log'] }}@else {{ $ui['admin_error_log'] }} @endif - {{$board_title}}</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  @include('components.monoreita_headCss')
  @include('components.monoreita_customCss')
</head>

<body>
  <header id="header">
    <h1><a href="{{$self}}">{{$board_title}}</a></h1>
    <p class="top menu">
      <a href="{{$self}}?mode=admin">[{{ $ui['admin_back'] }}]</a>
      <a href="{{$self}}">[{{ $ui['admin_board'] }}]</a>
    </p>
    @include('components.monoreita_localePicker')
    <hr>
    <section class="epost">
      <p>{{ $ui['admin_heading'] }} / @if ($admin_log_is_audit ?? false){{ $ui['admin_audit_log'] }}@else {{ $ui['admin_error_log'] }} @endif</p>
      <form action="{{$self}}?mode=admin_logout" method="post">
        <input type="hidden" name="token" value="{{$token}}">
        <input class="button" type="submit" value="{{ $ui['admin_logout'] }}">
      </form>
    </section>
  </header>

  <main>
    <section class="thread">
      <h2>@if ($admin_log_is_audit ?? false){{ $ui['admin_audit_heading'] }}@else {{ $ui['admin_error_heading'] }} @endif</h2>
      <p>{{ strtr($ui['admin_log_hint'], ['{limit}' => $admin_errorlog_limit]) }}</p>
      <p>@if ($admin_log_is_audit ?? false)<a href="{{$self}}?mode=admin_errorlog">[{{ $ui['admin_show_error_log'] }}]</a>@else <a href="{{$self}}?mode=admin_auditlog">[{{ $ui['admin_show_audit_log'] }}]</a> @endif</p>
      <form action="{{$self}}" method="get">
        <input type="hidden" name="mode" value="{{$admin_log_mode ?? 'admin_errorlog'}}">
        <p>
          <label>{{ $ui['admin_date'] }}
            <select class="form" name="log_date">
              @foreach ($admin_errorlog_dates as $date)
                <option value="{{$date}}" @if ($date === $admin_errorlog_date) selected @endif>{{$date}}</option>
              @endforeach
            </select>
          </label>
          @if (!($admin_log_is_audit ?? false))<label>{{ $ui['admin_log_type'] }}
            <select class="form" name="log_type">
              <option value="all" @if ($admin_errorlog_type === 'all') selected @endif>{{ $ui['search_all'] }}</option>
              @foreach ($admin_errorlog_types as $type)
                <option value="{{$type}}" @if ($type === $admin_errorlog_type) selected @endif>{{$type}}</option>
              @endforeach
            </select>
          </label>
          <label>{{ $ui['admin_http_status'] }}
            <select class="form" name="log_status">
              <option value="all" @if ($admin_errorlog_status === 'all') selected @endif>{{ $ui['search_all'] }}</option>
              <option value="4xx" @if ($admin_errorlog_status === '4xx') selected @endif>4xx</option>
              <option value="5xx" @if ($admin_errorlog_status === '5xx') selected @endif>5xx</option>
            </select>
          </label>@endif
          <button class="button" type="submit">{{ $ui['admin_filter'] }}</button>
        </p>
      </form>
    </section>

    <section class="thread">
      @if ($admin_errorlog_date === '')
        <p>{{ ($admin_log_is_audit ?? false) ? $ui['admin_no_audit_log'] : $ui['admin_no_error_log'] }}</p>
      @else
        <p>{{ strtr($ui['admin_log_results'], ['{date}' => $admin_errorlog_date, '{total}' => $admin_errorlog_total, '{count}' => count($admin_errorlog_records)]) }}</p>
        @if (empty($admin_errorlog_records))
          <p>{{ $ui['admin_no_log_results'] }}</p>
        @else
          <table class="delfo">
            <tr><th>{{ $ui['admin_timestamp_id'] }}</th><th>{{ $ui['admin_log_type'] }}</th><th>HTTP</th><th>{{ $ui['admin_request'] }}</th><th>{{ $ui['admin_log_message'] }}</th></tr>
            @foreach ($admin_errorlog_records as $record)
              <tr>
                <td>{{$record['timestamp']}}@if ($record['error_id'] !== '')<br>{{$record['error_id']}}@endif</td>
                <td>{{$record['type']}}</td>
                <td>@if ($record['http_status'] > 0){{$record['http_status']}}@else － @endif</td>
                <td>{{$record['request_method']}} {{$record['request_path']}}</td>
                <td style="white-space:pre-wrap;overflow-wrap:anywhere;">{{$record['message']}}</td>
              </tr>
            @endforeach
          </table>
        @endif
      @endif
    </section>
  </main>

  <footer id="footer">
    @include('components.monoreita_footerCopy')
  </footer>
</body>

</html>
