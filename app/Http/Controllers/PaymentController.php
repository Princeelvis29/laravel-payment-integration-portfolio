<?php
namespace App\Http\Controllers;
use App\Models\{Payment,LedgerEntry,WebhookEvent};
use App\Services\DemoWebhook;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
class PaymentController {
    public function index() {
        $payments=Payment::withCount('events')->latest('id')->paginate(12);
        $paid=Payment::where('status','paid')->sum('amount_minor');
        $ledger=LedgerEntry::sum('amount_minor');
        $pending=Payment::where('status','pending')->count();
        $exceptions=Payment::where(function($q){
            $q->where(function($a){$a->where('status','paid')->whereDoesntHave('ledger');})
              ->orWhere(function($a){$a->where('status','!=','paid')->whereHas('ledger');})
              ->orWhereHas('ledger',fn($l)=>$l->whereColumn('ledger_entries.amount_minor','!=','payments.amount_minor')->orWhereColumn('ledger_entries.currency','!=','payments.currency'));
        })->count();
        $events=WebhookEvent::count();
        return view('payments.index',compact('payments','paid','ledger','pending','exceptions','events'));
    }
    public function store(Request $request) {
        $data=$request->validate(['amount_minor'=>'required|integer|min:1|max:100000000']);
        Payment::create(['reference'=>'DEMO-'.Str::uuid(),'amount_minor'=>(int)$data['amount_minor'],'currency'=>'NGN','status'=>'pending']);
        return back()->with('status','Fictional payment initialized.');
    }
    public function simulate(Payment $payment,DemoWebhook $webhook) {
        $raw=json_encode(['event_id'=>'event_'.$payment->id,'reference'=>$payment->reference,'amount_minor'=>$payment->amount_minor,'currency'=>$payment->currency,'status'=>'paid'],JSON_THROW_ON_ERROR);
        $timestamp=(string)now()->timestamp;
        $result=$webhook->handle($raw,$timestamp,$webhook->sign($raw,$timestamp));
        return back()->with('status','Local signed notification: '.$result['outcome']);
    }
    public function webhook(Request $request,DemoWebhook $webhook) {
        try {
            return response()->json($webhook->handle($request->getContent(),(string)$request->header('X-Demo-Timestamp'),(string)$request->header('X-Demo-Signature')));
        } catch (HttpExceptionInterface $e) {
            return response()->json(['error'=>$e->getMessage()],$e->getStatusCode());
        }
    }
}
