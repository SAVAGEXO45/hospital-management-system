<form method="POST" action="{{ route('content.save',$entry ?? []) }}" enctype="multipart/form-data" class="stack panel-gap">@csrf
<label>Content type<select name="type">@foreach(['service','gallery','testimonial','faq'] as $type)<option value="{{ $type }}" @selected($entry?->type === $type)>{{ ucfirst($type) }}</option>@endforeach</select></label>
<label>Title<input name="title" value="{{ $entry?->title }}" required maxlength="200"></label><label>Body<textarea name="body" rows="4">{{ $entry?->body }}</textarea></label>
<label>Public image<input type="file" name="image" accept=".jpg,.jpeg,.png,.webp"></label>
<input type="hidden" name="published" value="0"><label class="check"><input type="checkbox" name="published" value="1" @checked($entry?->published)> Published</label>
<button class="btn primary">Save entry</button></form>
