@php($value = old($name, $details[$name] ?? ($default ?? '')))
<label>{{ $label }} @if($required ?? false)<span aria-hidden="true">*</span>@endif
@if(isset($options))
<select name="{{ $name }}" @required($required ?? false)>
@foreach($options as $option)<option value="{{ $option }}" @selected($value === $option)>{{ $option ?: 'Select an option' }}</option>@endforeach</select>
@elseif(($type ?? '') === 'textarea')
<textarea name="{{ $name }}" rows="4" maxlength="{{ $limit ?? 2000 }}">{{ $value }}</textarea>
@else
<input type="{{ $type ?? 'text' }}" name="{{ $name }}" value="{{ $value }}" @required($required ?? false) maxlength="{{ $limit ?? 255 }}" @if(isset($min)) min="{{ $min }}" @endif @if(isset($increment)) step="{{ $increment }}" @endif>
@endif</label>
@error($name)<p role="alert" class="error">{{ $message }}</p>@enderror
