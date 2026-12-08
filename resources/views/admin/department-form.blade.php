<form method="POST" action="{{ route('departments.save',$department ?? []) }}" enctype="multipart/form-data" class="stack panel-gap">@csrf
<label>Name<input name="name" value="{{ $department?->name }}" maxlength="150" required></label>
<label>Description<textarea name="description" rows="3" required>{{ $department?->description }}</textarea></label>
<label>Public department image<input type="file" name="image" accept=".jpg,.jpeg,.png,.webp"></label>
<input type="hidden" name="published" value="0"><label class="check"><input type="checkbox" name="published" value="1" @checked($department?->published ?? true)> Published</label>
<button class="btn primary">Save department</button></form>
