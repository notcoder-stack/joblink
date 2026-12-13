@extends('recruiter.layout')
@section('title', App\Http\Controllers\RecruiterController::STEPS[$step])
@section('content')
@php($steps = App\Http\Controllers\RecruiterController::STEPS)
<p class="muted">Post a job · Step {{ $step }} of {{ count($steps) }}</p>
<progress value="{{ $step }}" max="6"></progress><h1>{{ $steps[$step] }}</h1>
@if($errors->any())<div class="notice" role="alert"><strong>Check these fields before continuing</strong><ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>@endif
<form method="post" action="{{ route('recruiter.save', ['step'=>$step,'job'=>$job->id]) }}">@csrf
@switch($step)
@case(1)
@include('recruiter.field',['name'=>'title','label'=>'Job title','required'=>true,'limit'=>160])
@include('recruiter.field',['name'=>'company','label'=>'Company','required'=>true])
<div class="row">@include('recruiter.field',['name'=>'country','label'=>'Country','default'=>'Morocco','required'=>true])
@include('recruiter.field',['name'=>'language','label'=>'Posting language','default'=>'French','required'=>true])</div>
@include('recruiter.field',['name'=>'mobility','label'=>'Work arrangement','options'=>['On-site','Hybrid','Remote'],'required'=>true])
@include('recruiter.field',['name'=>'location','label'=>'City or work location','required'=>true,'limit'=>160])
@break
@case(2)
<fieldset><legend>Contract types *</legend><div class="chips">@foreach(App\Http\Controllers\RecruiterController::CONTRACTS as $contract)
<label><input type="checkbox" name="contracts[]" value="{{ $contract }}" @checked(in_array($contract, (array)old('contracts',$details['contracts'] ?? [])))>{{ $contract }}</label>@endforeach</div></fieldset>
@include('recruiter.field',['name'=>'timeline','label'=>'Hiring timeline','options'=>['','1–3 days','Within a week','Within two weeks','Within a month','More than a month'],'required'=>true])
@include('recruiter.field',['name'=>'openings','label'=>'People to hire in the next 30 days','type'=>'number','min'=>1,'default'=>1,'required'=>true])
@include('recruiter.field',['name'=>'duration','label'=>'Contract duration (optional)'])
@break
@case(3)
@include('recruiter.field',['name'=>'pay_mode','label'=>'Display pay as','options'=>['Range','Starting at','Up to','Exact','Undisclosed']])
<div data-paid><div class="row">@include('recruiter.field',['name'=>'pay','label'=>'Amount or minimum (MAD)','type'=>'number','min'=>0,'increment'=>'0.01'])
<div data-range>@include('recruiter.field',['name'=>'maximum','label'=>'Maximum (MAD)','type'=>'number','min'=>0,'increment'=>'0.01'])</div></div>
@include('recruiter.field',['name'=>'frequency','label'=>'Pay per','options'=>['hour','day','week','month','year']])</div>
@include('recruiter.field',['name'=>'benefits','label'=>'Benefits (optional)','type'=>'textarea','limit'=>1500])
@break
@case(4)
<label for="description">Job description *</label><div class="toolbar"><button type="button" data-format="bold"><b>Bold</b></button><button type="button" data-format="italic"><i>Italic</i></button><button type="button" data-format="list">• List</button><button type="button" data-format="clear">Clear</button></div>
<textarea name="description" id="description" rows="12" minlength="30" maxlength="20000" required aria-describedby="hint">{{ old('description',$details['description'] ?? '') }}</textarea><p id="hint" class="muted">Write at least 30 characters. Preview your formatting before publishing.</p>
@break
@case(5)
<label>Application method<select name="method">
    <option value="Email">Direct application on JobLink</option>
    <option value="Website" @selected(old('method', $details['method'] ?? '') === 'Website')>Company website</option>
</select></label>
<div data-website>@include('recruiter.field',['name'=>'website','label'=>'Application URL','type'=>'url'])</div>
@include('recruiter.field',['name'=>'resume','label'=>'Candidate resume','options'=>['Required','Optional']])
@include('recruiter.field',['name'=>'screening','label'=>'Screening questions (optional)','type'=>'textarea'])
@break
@case(6)
@foreach([1=>['title'=>'Job title','company'=>'Company','country'=>'Country','language'=>'Language','location'=>'Location','mobility'=>'Work arrangement'],2=>['contracts'=>'Contract types','duration'=>'Contract duration','openings'=>'Openings','timeline'=>'Hiring timeline'],3=>['pay_mode'=>'Pay display','pay'=>'Amount (MAD)','maximum'=>'Maximum (MAD)','frequency'=>'Pay per','benefits'=>'Benefits'],4=>['description'=>'Description'],5=>['method'=>'Apply via','website'=>'Application URL','application_email'=>'Contact email','resume'=>'Resume','screening'=>'Screening questions']] as $section=>$labels)
<section class="review"><div class="heading"><h2>{{ $steps[$section] }}</h2><a href="{{ route('recruiter.edit',[$job,$section]) }}">Edit</a></div><dl>@foreach($labels as $key=>$label)
@if(filled($details[$key] ?? null) && $key !== 'application_email')<dt>{{ $label }}</dt><dd>{{ $key === 'method' && $details[$key] === 'Email' ? 'Direct application on JobLink' : (is_array($details[$key]) ? implode(', ',$details[$key]) : $details[$key]) }}</dd>@endif
@endforeach</dl></section>@endforeach
@break
@endswitch
<footer><a href="{{ $step > 1 ? route('recruiter.edit',[$job,$step-1]) : route('recruiter.dashboard') }}">← Back</a><div class="actions">
@if(in_array($step,[4,6]))<button type="button" id="preview" data-url="{{ route('recruiter.preview',$job) }}">Preview</button>@endif
@if($step < 6)<button name="action" value="exit">Save and exit</button>@endif
<button class="button">{{ $step === 6 ? 'Confirm and publish' : 'Continue →' }}</button></div></footer></form>
<dialog aria-labelledby="preview-heading"><h2 id="preview-heading">Job preview</h2><div id="preview-body"></div><form method="dialog"><button>Close preview</button></form></dialog>
<script src="{{ asset('recruiter-wizard.js') }}" defer></script>
@endsection
