@extends('layout')
@section('title','Payments & reconciliation | Payment Lab')
@section('content')
<p class="eyebrow">Payment engineering / Sandbox</p><h1>Transaction reconciliation</h1><p class="muted">Simulated payments only. No live card data, gateway credentials or money movement.</p>
<div class="cards">
<div class="card"><div class="muted">Paid total</div><div class="metric">₦{{ number_format($paid/100,2) }}</div></div>
<div class="card"><div class="muted">Ledger total</div><div class="metric">₦{{ number_format($ledger/100,2) }}</div></div>
<div class="card"><div class="muted">Pending</div><div class="metric">{{ $pending }}</div></div>
<div class="card"><div class="muted">Reconciliation exceptions</div><div class="metric">{{ $exceptions }}</div></div>
<div class="card"><div class="muted">Accepted event IDs</div><div class="metric">{{ $events }}</div></div>
</div>
<div class="layout"><section class="panel"><h2>Payment records</h2><div class="table-wrap"><table><thead><tr><th>Reference</th><th>Amount</th><th>Status</th><th>Events</th><th>Action</th></tr></thead><tbody>
@forelse($payments as $payment)<tr><td title="{{ $payment->reference }}">#{{ $payment->id }} · {{ \Illuminate\Support\Str::limit($payment->reference,18) }}</td><td>₦{{ number_format($payment->amount_minor/100,2) }}</td><td><span class="status {{ $payment->status }}">{{ ucfirst($payment->status) }}</span></td><td>{{ $payment->events_count }}</td><td><form method="post" action="{{ route('payments.simulate',$payment) }}">@csrf<button class="{{ $payment->status==='paid'?'secondary':'' }}">{{ $payment->status==='paid'?'Replay event':'Simulate paid' }}</button></form></td></tr>
@empty<tr><td colspan="5">Initialize a fictional payment to get started.</td></tr>@endforelse
</tbody></table></div><div class="pagination">@if($payments->previousPageUrl())<a href="{{ $payments->previousPageUrl() }}">Previous</a>@endif Page {{ $payments->currentPage() }} of {{ $payments->lastPage() }} @if($payments->nextPageUrl())<a href="{{ $payments->nextPageUrl() }}">Next</a>@endif</div></section>
<section class="panel"><h2>Initialize payment</h2><form class="stack" method="post" action="{{ route('payments.store') }}">@csrf<div><label for="amount_minor">Amount in kobo (NGN)</label><input id="amount_minor" name="amount_minor" type="number" min="1" max="100000000" value="{{ old('amount_minor',125000) }}" required><small class="muted">125000 kobo = ₦1,250.00</small></div><button>Initialize demo payment</button></form><hr><h2>Notification path</h2><ol><li>Initialize pending payment.</li><li>Validate signed notification.</li><li>Apply payment and ledger entry atomically.</li><li>Replay the event to verify idempotency.</li></ol></section></div>
@endsection
