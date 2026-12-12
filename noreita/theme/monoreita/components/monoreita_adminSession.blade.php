@if ($admin_authenticated ?? false)
<a class="admin-session-status" href="{{$self}}?mode=admin"><strong>[{{ $ui['admin_active'] }}]</strong></a>
@else
<a href="{{$self}}?mode=admin_in">[{{ $ui['admin_mode'] }}]</a>
@endif
