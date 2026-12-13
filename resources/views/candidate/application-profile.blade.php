<dl>
    @foreach(['name'=>'Name','email'=>'Email','phone'=>'Phone','city'=>'City','job_titles'=>'Preferred job titles','job_types'=>'Job types','relocation'=>'Relocation','available_now'=>'Available now'] as $key => $label)
        @php($value = $profile[$key] ?? null)
        <dt><strong>{{ $label }}</strong></dt>
        <dd>{{ is_bool($value) ? ($value ? 'Yes' : 'No') : (is_array($value) ? (implode(', ', $value) ?: 'Unspecified') : ($value ?? 'Unspecified')) }}</dd>
    @endforeach
</dl>
