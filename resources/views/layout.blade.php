<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>@yield('title', 'Portfolio Lab')</title><link rel="stylesheet" href="{{ asset('styles.css') }}"></head>
<body><header><div><strong>ARKTECH SOLUTIONS</strong> <span> / PORTFOLIO LAB</span></div><nav><a href="{{ route('payments.index') }}">Transactions &amp; reconciliation</a></nav></header>
<main>
@if(session('status'))<div class="alert" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="alert error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@yield('content')
<footer>Independent demonstration with fictional data. Not a production service.</footer>
</main></body></html>
