@php
    [$label, $display] = $row;
    $action = $row[2] ?? null;
    $editable = $profile || $field === 'email';
    $details = (array) $profile;
@endphp
<div class="setting-row">
    <span>{{ $label }}</span>
    <div class="setting-value">
        @if(filled($display))
            {{ $display }}
        @elseif($editable)
            <button class="add-value" type="button" data-editor="edit-{{ $field }}">
                <svg width="15" height="15" viewBox="0 0 16 16" aria-hidden="true"><circle cx="8" cy="8" r="8" fill="currentColor"/><path stroke="white" stroke-width="1.5" d="M8 5v6M5 8h6"/></svg>
                Add {{ strtolower($label) }}
            </button>
        @else
            Not provided
        @endif
    </div>
    @if($editable)
        <button type="button" data-editor="edit-{{ $field }}" class="{{ $action ? 'change-value' : 'edit-value' }}" aria-label="{{ $action ?? 'Edit '.strtolower($label) }}">
            @if($action)
                {{ $action }}
            @else
                <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="m3 16 12-12 5 5L8 21l-6 1zm13.5-13.5 1-1a2 2 0 0 1 3 0l2 2a2 2 0 0 1 0 3l-1 1z"/></svg>
            @endif
        </button>
        <dialog class="account-editor" id="edit-{{ $field }}" aria-labelledby="title-{{ $field }}">
            <h2 id="title-{{ $field }}">{{ $action ?? 'Edit '.strtolower($label) }}</h2>
            <form method="post" action="{{ route('recruiter.settings.update') }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="field" value="{{ $field }}">
                @switch($field)
                    @case('name')
                        @include('recruiter.field',['name'=>'first_name','label'=>'First name','required'=>true])
                        @include('recruiter.field',['name'=>'last_name','label'=>'Last name','required'=>true])
                        @break
                    @case('phone')
                        @include('recruiter.field',['name'=>'dial_code','label'=>'Calling code','default'=>'+212','limit'=>5])
                        @include('recruiter.field',['name'=>'phone','label'=>'Phone number','type'=>'tel','limit'=>25])
                        @break
                    @case('email')
                        <p>This changes the email you use to sign in to JobLink.ma.</p>
                        @include('recruiter.field',['name'=>'email','label'=>'Email address','type'=>'email','default'=>$user->email,'required'=>true])
                        <label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label>
                        @error('current_password')<p role="alert" class="error">{{ $message }}</p>@enderror
                        @break
                    @case('hiring_responsibilities')
                        @include('recruiter.field',['name'=>$field,'label'=>$label,'type'=>'textarea','limit'=>1000])
                        @break
                    @case('language')
                        @include('recruiter.field',['name'=>$field,'label'=>'Default language for new job posts','required'=>true,'limit'=>60])
                        @break
                    @case('role')
                        @include('recruiter.field',['name'=>$field,'label'=>$label])
                @endswitch
                <footer>
                    <button type="button" data-cancel>Cancel</button>
                    <button class="button">Save changes</button>
                </footer>
            </form>
        </dialog>
    @else
        <a href="{{ $accountUrl }}">{{ $action ?? 'Edit '.strtolower($label) }}</a>
    @endif
</div>
