<p>{{ $ui['search_posts'] }}</p>
<form class="search" method="GET" action="{{$self}}">
  <input type="hidden" name="mode" value="search">
  <label>{{ $ui['search_target'] }}
    <select name="target">
      <option value="author"@if ($search_criteria['target'] === 'author') selected @endif>{{ $ui['author'] }}</option><option value="subject"@if ($search_criteria['target'] === 'subject') selected @endif>{{ $ui['search_subject'] }}</option>
      <option value="comment"@if ($search_criteria['target'] === 'comment') selected @endif>{{ $ui['search_comment'] }}</option><option value="all"@if ($search_criteria['target'] === 'all') selected @endif>{{ $ui['search_all'] }}</option>
    </select>
  </label>
  <label><input type="radio" name="match" value="partial"@if ($search_criteria['match'] === 'partial') checked @endif>{{ $ui['partial'] }}</label>
  <label><input type="radio" name="match" value="exact"@if ($search_criteria['match'] === 'exact') checked @endif>{{ $ui['exact'] }}</label>
  <br>
  <label>{{ $ui['post_type'] }} <select name="post_type"><option value="all"@if ($search_criteria['post_type'] === 'all') selected @endif>{{ $ui['search_all'] }}</option><option value="thread"@if ($search_criteria['post_type'] === 'thread') selected @endif>{{ $ui['thread'] }}</option><option value="reply"@if ($search_criteria['post_type'] === 'reply') selected @endif>{{ $ui['reply_option'] }}</option></select></label>
  <label>{{ $ui['image'] }} <select name="image"><option value="any"@if ($search_criteria['image'] === 'any') selected @endif>{{ $ui['any'] }}</option><option value="with"@if ($search_criteria['image'] === 'with') selected @endif>{{ $ui['with'] }}</option><option value="without"@if ($search_criteria['image'] === 'without') selected @endif>{{ $ui['without'] }}</option></select></label>
  <label>NSFW <select name="nsfw"><option value="any"@if ($search_criteria['nsfw'] === 'any') selected @endif>{{ $ui['any'] }}</option><option value="safe"@if ($search_criteria['nsfw'] === 'safe') selected @endif>{{ $ui['without'] }}</option><option value="nsfw"@if ($search_criteria['nsfw'] === 'nsfw') selected @endif>{{ $ui['with'] }}</option></select></label>
  <label>{{ $ui['sort'] }} <select name="sort"><option value="newest"@if ($search_criteria['sort'] === 'newest') selected @endif>{{ $ui['newest'] }}</option><option value="oldest"@if ($search_criteria['sort'] === 'oldest') selected @endif>{{ $ui['oldest'] }}</option></select></label>
  <br>
  <input type="search" name="search" placeholder="{{ $ui['search_placeholder'] }}" size="20" maxlength="100" value="{{$search_criteria['query']}}">
  <input type="submit" value=" {{ $ui['search'] }} ">
</form>
