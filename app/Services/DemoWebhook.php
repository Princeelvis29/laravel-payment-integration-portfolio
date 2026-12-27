<?php
namespace App\Services;
use App\Models\{Payment,WebhookEvent};
use Illuminate\Support\Facades\{DB,Validator};
use Illuminate\Validation\Rule;
use Symfony\Component\HttpKernel\Exception\HttpException;

class DemoWebhook {
    public function secret(): string {
        $secret=config('demo.webhook_secret');
        if (!is_string($secret) || strlen($secret)<32) throw new HttpException(503,'Configure a local webhook secret.');
        return $secret;
    }
    public function sign(string $raw,string $timestamp): string {
        return hash_hmac('sha256',$timestamp.'.'.$raw,$this->secret());
    }
    public function handle(string $raw,string $timestamp,string $signature): array {
        if (strlen($raw)>8192) throw new HttpException(413,'Webhook payload too large.');
        if (!preg_match('/^[0-9]{1,12}$/D',$timestamp) || abs(now()->timestamp-(int)$timestamp)>300 ||
            !preg_match('/^[a-f0-9]{64}$/D',$signature) || !hash_equals($this->sign($raw,$timestamp),$signature)) {
            throw new HttpException(401,'Invalid or expired signature.');
        }
        try { $data=json_decode($raw,true,16,JSON_THROW_ON_ERROR); }
        catch (\JsonException) { throw new HttpException(422,'Invalid JSON.'); }
        if (!is_array($data)) throw new HttpException(422,'Invalid event.');
        $v=Validator::make($data,[
            'event_id'=>'required|string|max:100|regex:/^[A-Za-z0-9_-]+$/D',
            'reference'=>'required|string|max:100',
            'amount_minor'=>'required|integer|min:1|max:100000000',
            'currency'=>['required',Rule::in(['NGN'])],
            'status'=>['required',Rule::in(['paid'])],
        ]);
        if ($v->fails() || !is_int($data['amount_minor']??null)) throw new HttpException(422,'Invalid event fields.');
        $event=$v->validated(); $hash=hash('sha256',$raw);
        return DB::transaction(function()use($event,$hash){
            $prior=WebhookEvent::where('event_id',$event['event_id'])->first();
            if ($prior) {
                if (!hash_equals($prior->payload_hash,$hash)) throw new HttpException(409,'Event identifier already used with different content.');
                return ['outcome'=>'duplicate'];
            }
            $payment=Payment::where('reference',$event['reference'])->lockForUpdate()->first();
            if (!$payment) throw new HttpException(404,'Unknown reference.');
            if ($payment->amount_minor!==$event['amount_minor'] || $payment->currency!==$event['currency']) throw new HttpException(409,'Amount or currency mismatch.');
            // Check again after obtaining the payment lock. Unique DB constraints remain the final guard.
            $prior=WebhookEvent::where('event_id',$event['event_id'])->first();
            if ($prior) {
                if (!hash_equals($prior->payload_hash,$hash)) throw new HttpException(409,'Event identifier already used with different content.');
                return ['outcome'=>'duplicate'];
            }
            $outcome='already_paid';
            if ($payment->status==='pending') {
                $payment->update(['status'=>'paid','paid_at'=>now()]);
                $payment->ledger()->create(['amount_minor'=>$payment->amount_minor,'currency'=>$payment->currency]);
                $outcome='applied';
            } elseif ($payment->status!=='paid') {
                throw new HttpException(409,'Invalid payment state.');
            }
            WebhookEvent::create(['event_id'=>$event['event_id'],'payload_hash'=>$hash,'payment_id'=>$payment->id,'outcome'=>$outcome]);
            return ['outcome'=>$outcome];
        },3);
    }
}
