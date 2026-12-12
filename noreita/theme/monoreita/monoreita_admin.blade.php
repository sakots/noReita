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
  <header id="header">
    <h1><a href="{{$self}}">{{$board_title}}</a></h1>
    <div>
      <a href="{{$home}}" target="_top">[{{ $ui['home'] }}]</a>
      @include('components.monoreita_adminSession')
    </div>
    @include('components.monoreita_localePicker')
    <hr>
    <div>
      <section>
        <p class="top menu">
          <a href="{{$self}}">[{{ $ui['top'] }}]</a>
          <a href="{{$self}}?mode=catalog">[{{ $ui['catalog'] }}]</a>
          <a href="{{$self}}">[{{ $ui['normal_mode'] }}]</a>
          <a href="{{$self}}?mode=pictmp">[{{ $ui['pending'] }}]</a>
          <a href="#footer">[↓]</a>
        </p>
      </section>
      <section>
        <p class="sysmsg">{{$message ?? ''}}</p>
      </section>
    </div>
    <hr>
    <div>
      <section class="epost">
      <p>{{ $ui['admin_heading'] }}</p>
      <form action="{{$self}}?mode=admin_logout" method="post">
        <input type="hidden" name="token" value="{{$token}}">
        <input class="button" type="submit" value="{{ $ui['admin_logout'] }}">
      </form>
      <p><a href="{{$self}}?mode=admin_errorlog">[{{ $ui['admin_error_log'] }}]</a></p>
      <p><a href="{{$self}}?mode=admin_auditlog">[{{ $ui['admin_audit_log'] }}]</a></p>
      <p><a href="{{$self}}?mode=admin_temporary_images">[{{ $ui['admin_temporary_images'] }}]</a></p>
      <p><a href="{{$self}}?mode=admin_config">[{{ $ui['admin_config'] }}]</a></p>
      </section>
      <hr>
    </div>
  </header>
  <main>
    <section class="thread">
      <h2>{{ $ui['admin_statistics'] }}</h2>
      <table class="delfo">
        <tr>
          <th>{{ $ui['admin_total_posts'] }}</th>
          <th>{{ $ui['thread'] }}</th>
          <th>{{ $ui['reply_option'] }}</th>
          <th>{{ $ui['admin_with_images'] }}</th>
          <th>NSFW</th>
          <th>{{ $ui['admin_hidden'] }}</th>
          <th>{{ $ui['admin_administrator_post'] }}</th>
        </tr>
        <tr>
          <td>{{$admin_stats['total']}}</td>
          <td>{{$admin_stats['threads']}}</td>
          <td>{{$admin_stats['replies']}}</td>
          <td>{{$admin_stats['images']}}</td>
          <td>{{$admin_stats['nsfw']}}</td>
          <td>{{$admin_stats['hidden']}}</td>
          <td>{{$admin_stats['administrators']}}</td>
        </tr>
      </table>
      <p>
        {{ strtr($ui['admin_stats_periods'], ['{today}' => $admin_stats['today'], '{week}' => $admin_stats['last_7_days'], '{month}' => $admin_stats['last_30_days']]) }}
      </p>
      <p>{{ strtr($ui['admin_stats_storage'], ['{count}' => $admin_stats['image_files'], '{size}' => $admin_stats['image_size']]) }}</p>
    </section>
    <section class="thread">
      <form action="{{$self}}" method="get">
        <p>{{ $ui['search'] }}</p>
        <input type="hidden" name="mode" value="admin">
        <p>
          <label>{{ $ui['admin_post_no'] }} <input class="form" type="number" min="1" name="id" value="{{$admin_filters['id']}}" size="8"></label>
          <label>{{ $ui['admin_subject_or_body'] }} <input class="form" type="search" name="q" value="{{$admin_filters['q']}}" maxlength="200"></label>
          <label>{{ $ui['admin_name'] }} <input class="form" type="search" name="name" value="{{$admin_filters['name']}}" maxlength="200"></label>
          <label>{{ $ui['admin_host'] }} <input class="form" type="search" name="host" value="{{$admin_filters['host']}}" maxlength="200"></label>
        </p>
        <p>
          <label>{{ $ui['admin_start_date'] }} <input class="form" type="date" name="date_from" value="{{$admin_filters['date_from']}}"></label>
          <label>{{ $ui['admin_end_date'] }} <input class="form" type="date" name="date_to" value="{{$admin_filters['date_to']}}"></label>
          <label>{{ $ui['admin_type'] }}
            <select class="form" name="type">
              <option value="all" @if ($admin_filters['type'] === 'all') selected @endif>{{ $ui['search_all'] }}</option>
              <option value="thread" @if ($admin_filters['type'] === 'thread') selected @endif>{{ $ui['thread'] }}</option>
              <option value="reply" @if ($admin_filters['type'] === 'reply') selected @endif>{{ $ui['reply_option'] }}</option>
            </select>
          </label>
          <label>{{ $ui['image'] }}
            <select class="form" name="image">
              <option value="all" @if ($admin_filters['image'] === 'all') selected @endif>{{ $ui['search_all'] }}</option>
              <option value="with" @if ($admin_filters['image'] === 'with') selected @endif>{{ $ui['admin_image_present'] }}</option>
              <option value="without" @if ($admin_filters['image'] === 'without') selected @endif>{{ $ui['admin_image_absent'] }}</option>
            </select>
          </label>
          <label>NSFW
            <select class="form" name="nsfw">
              <option value="all" @if ($admin_filters['nsfw'] === 'all') selected @endif>{{ $ui['search_all'] }}</option>
              <option value="yes" @if ($admin_filters['nsfw'] === 'yes') selected @endif>NSFW</option>
              <option value="no" @if ($admin_filters['nsfw'] === 'no') selected @endif>{{ $ui['admin_not_nsfw'] }}</option>
            </select>
          </label>
        </p>
        <p>
          <label>{{ $ui['admin_visibility'] }}
            <select class="form" name="visibility">
              <option value="all" @if ($admin_filters['visibility'] === 'all') selected @endif>{{ $ui['search_all'] }}</option>
              <option value="visible" @if ($admin_filters['visibility'] === 'visible') selected @endif>{{ $ui['admin_visible'] }}</option>
              <option value="hidden" @if ($admin_filters['visibility'] === 'hidden') selected @endif>{{ $ui['admin_hidden'] }}</option>
            </select>
          </label>
          <label>{{ $ui['admin_author_type'] }}
            <select class="form" name="isAdministrator">
              <option value="all" @if ($admin_filters['isAdministrator'] === 'all') selected @endif>{{ $ui['search_all'] }}</option>
              <option value="yes" @if ($admin_filters['isAdministrator'] === 'yes') selected @endif>{{ $ui['admin_administrator_post'] }}</option>
              <option value="no" @if ($admin_filters['isAdministrator'] === 'no') selected @endif>{{ $ui['admin_regular_post'] }}</option>
            </select>
          </label>
          <button class="button" type="submit">{{ $ui['search'] }}</button>
          <a href="{{$self}}?mode=admin">[{{ $ui['admin_clear_filters'] }}]</a>
        </p>
      </form>
    </section>
    <nav class="thread" aria-label="{{ $ui['admin_pagination'] }}">
      <p>
        {{ strtr($ui['admin_post_count'], ['{label}' => $admin_filter_active ? $ui['admin_search_results'] : $ui['admin_all_posts'], '{count}' => $admin_total_posts]) }}
        {{ strtr($ui['admin_thread_range'], ['{start}' => $admin_range_start, '{end}' => $admin_range_end, '{total}' => $admin_total_threads]) }}
        {{ strtr($ui['admin_posts_on_page'], ['{count}' => $admin_page_posts]) }}
      </p>
      <p>
        @if ($admin_page > 1)
          <a href="{{$self}}?mode=admin{{$admin_filter_query}}&amp;page={{$admin_page - 1}}">[{{ $ui['admin_previous'] }}]</a>
        @endif
        {{$admin_page}} / {{$admin_total_pages}}
        @if ($admin_page < $admin_total_pages)
          <a href="{{$self}}?mode=admin{{$admin_filter_query}}&amp;page={{$admin_page + 1}}">[{{ $ui['admin_next'] }}]</a>
        @endif
      </p>
    </nav>
    <form action="{{$self}}?mode=admin_manage" method="post">
      <input type="hidden" name="token" value="{{$token}}">
    <div>
      <div class="thread">
        <section class="delf">
          <button class="button" type="submit" name="operation" value="hide">{{ $ui['admin_hide_selected'] }}</button>
          <button class="button" type="submit" name="operation" value="show">{{ $ui['admin_show_selected'] }}</button>
          <button class="button" type="submit" name="operation" value="delete"
            data-confirm="{{ $ui['admin_confirm_delete_selected'] }}" onclick="return confirm(this.dataset.confirm);">{{ $ui['admin_delete_selected'] }}</button>
        </section>
      </div>
      <section class="thread">
        <table class="delfo">
          <tr>
            <th><input type="checkbox" id="admin-select-all" aria-label="{{ $ui['admin_select_all'] }}"></th>
            <th>ID</th>
            <th>{{ $ui['admin_list_name'] }}</th>
            <th>{{ $ui['admin_list_date'] }}</th>
            <th>{{ $ui['admin_list_subject'] }}</th>
            <th>{{ $ui['admin_list_image'] }}</th>
            <th>{{ $ui['admin_list_comment'] }}</th>
            <th>{{ $ui['admin_list_host'] }}</th>
            <th>{{ $ui['admin_visibility'] }}</th>
          </tr>
          @if (!empty($oya))
            @foreach ($oya as $bbsline)
              <tr>
                <td>
                  @if ($bbsline['_admin_matched'])
                    <input type="checkbox" name="delno[]" value="{{$bbsline['tid']}}" aria-label="{{ strtr($ui['admin_select_post'], ['{post}' => $bbsline['tid']]) }}">
                  @else
                    <span title="{{ $ui['admin_result_parent'] }}">－</span>
                  @endif
                </td>
                <td><a href="{{$self}}?mode=admin_post&amp;id={{$bbsline['tid']}}">{{$bbsline['tid']}}</a></td>
                <td>{{$bbsline['a_name']}}</td>
                <td>{{$bbsline['modified']}}</td>
                <td>{{ mb_substr($bbsline['sub'], 0, 6) }}</td>
                <td>
                  @if ($bbsline['picfile'] == true)
                    <a href="{{$path}}{{$bbsline['picfile']}}" target="_brank">{{$bbsline['picfile']}}</a>
                  @endif
                </td>
                <td>{!! mb_substr($bbsline['com'], 0, 10) !!}</td>
                <td>{{$bbsline['host']}}</td>
                <td>@if ($bbsline['invz']) {{ $ui['admin_hidden'] }} @else {{ $ui['admin_visible'] }} @endif</td>
              </tr>
              @if (!empty($ko[$bbsline['tid']]))
                @foreach ($ko[$bbsline['tid']] as $res)
                  <tr>
                    <td>
                      @if ($res['_admin_matched'])
                        <input type="checkbox" name="delno[]" value="{{$res['tid']}}" aria-label="{{ strtr($ui['admin_select_post'], ['{post}' => $res['tid']]) }}">
                      @else
                        <span title="{{ $ui['admin_result_reply'] }}">－</span>
                      @endif
                    </td>
                    <td>└<a href="{{$self}}?mode=admin_post&amp;id={{$res['tid']}}">{{$res['tid']}}</a></td>
                    <td>{{$res['a_name']}}</td>
                    <td>{{$res['modified']}}</td>
                    <td>{{ mb_substr($res['sub'], 0, 6) }}</td>
                    <td>
                      @if ($res['picfile'] == true)
                        <a href="{{$path}}{{$res['picfile']}}" target="_brank">{{$res['picfile']}}</a>
                      @endif
                    </td>
                    <td>{!! mb_substr($res['com'], 0, 10) !!}</td>
                    <td>{{$res['host']}}</td>
                    <td>@if ($res['invz']) {{ $ui['admin_hidden'] }} @else {{ $ui['admin_visible'] }} @endif</td>
                  </tr>
                @endforeach
              @endif
            @endforeach
          @endif
        </table>
      </section>
    </div>
    <div class="thread">
      <section class="delf">
        <button class="button" type="submit" name="operation" value="hide">{{ $ui['admin_hide_selected'] }}</button>
        <button class="button" type="submit" name="operation" value="show">{{ $ui['admin_show_selected'] }}</button>
        <button class="button" type="submit" name="operation" value="delete"
          data-confirm="{{ $ui['admin_confirm_delete_selected'] }}" onclick="return confirm(this.dataset.confirm);">{{ $ui['admin_delete_selected'] }}</button>
      </section>
    </div>
    </form>
    <nav class="thread" aria-label="{{ $ui['admin_pagination'] }}">
      <p>
        @if ($admin_page > 1)
          <a href="{{$self}}?mode=admin{{$admin_filter_query}}&amp;page={{$admin_page - 1}}">[{{ $ui['admin_previous'] }}]</a>
        @endif
        {{$admin_page}} / {{$admin_total_pages}}
        @if ($admin_page < $admin_total_pages)
          <a href="{{$self}}?mode=admin{{$admin_filter_query}}&amp;page={{$admin_page + 1}}">[{{ $ui['admin_next'] }}]</a>
        @endif
      </p>
    </nav>
  </main>
  <footer id="footer">
    @include('components.monoreita_footerCopy') <!-- コピーライト -->
  </footer>
  <script>
    document.getElementById('admin-select-all')?.addEventListener('change', function () {
      document.querySelectorAll('input[name="delno[]"]').forEach((checkbox) => {
        checkbox.checked = this.checked;
      });
    });
  </script>
</body>

</html>
