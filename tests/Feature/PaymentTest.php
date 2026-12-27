<?php
namespace Tests\Feature;
use App\Models\{Payment,LedgerEntry,WebhookEvent};
use App\Services\DemoWebhook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class PaymentTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); config(['demo.webhook_secret'=>str_repeat('t',32)]); }
    private function payment(): Payment { return Payment::create(['reference'=>'DEMO-TEST','amount_minor'=>125000,'currency'=>'NGN','status'=>'pending']); }
    private function data(Payment $p,array $overrides=[]): array {
        return array_replace(['event_id'=>'evt-1','reference'=>$p->reference,'amount_minor'=>$p->amount_minor,'currency'=>'NGN','status'=>'paid'],$overrides);
    }
    private function send(array $data,?string $sig=null,?string $time=null) {
        $raw=json_encode($data,JSON_THROW_ON_ERROR); $time??=(string)now()->timestamp;
        $sig??=app(DemoWebhook::class)->sign($raw,$time);
        return $this->call('POST','/webhooks/demo',[],[],[],['CONTENT_TYPE'=>'application/json','HTTP_ACCEPT'=>'application/json','HTTP_X_DEMO_TIMESTAMP'=>$time,'HTTP_X_DEMO_SIGNATURE'=>$sig],$raw);
    }
    public function test_initialize_and_dashboard(): void {
        $this->post('/payments',['amount_minor'=>125000])->assertRedirect();
        $this->assertDatabaseHas('payments',['amount_minor'=>125000,'status'=>'pending','currency'=>'NGN']);
        $this->get('/')->assertOk()->assertSee('Transaction reconciliation');
    }
    public function test_invalid_amount_rejected(): void {
        $this->post('/payments',['amount_minor'=>-100])->assertSessionHasErrors('amount_minor');
        $this->assertDatabaseCount('payments',0);
    }
    public function test_signed_event_commits_once_and_replay_safe(): void {
        $p=$this->payment(); $event=$this->data($p);
        $this->send($event)->assertOk()->assertJson(['outcome'=>'applied']);
        $this->send($event)->assertOk()->assertJson(['outcome'=>'duplicate']);
        $this->assertSame('paid',$p->fresh()->status);
        $this->assertDatabaseCount('webhook_events',1); $this->assertDatabaseCount('ledger_entries',1);
        $this->assertDatabaseHas('ledger_entries',['payment_id'=>$p->id,'amount_minor'=>125000]);
    }
    public function test_different_event_does_not_duplicate_ledger(): void {
        $p=$this->payment(); $this->send($this->data($p))->assertOk();
        $this->send($this->data($p,['event_id'=>'evt-2']))->assertOk()->assertJson(['outcome'=>'already_paid']);
        $this->assertDatabaseCount('ledger_entries',1); $this->assertDatabaseCount('webhook_events',2);
    }
    public function test_invalid_signature_leaves_payment_pending(): void {
        $p=$this->payment(); $this->send($this->data($p),str_repeat('0',64))->assertUnauthorized();
        $this->assertSame('pending',$p->fresh()->status); $this->assertDatabaseCount('ledger_entries',0);
    }
    public function test_expired_signature_rejected(): void {
        $p=$this->payment(); $this->send($this->data($p),null,(string)(now()->timestamp-301))->assertUnauthorized();
        $this->assertSame('pending',$p->fresh()->status);
    }
    public function test_mismatch_rejected(): void {
        $p=$this->payment(); $this->send($this->data($p,['amount_minor'=>1]))->assertConflict();
        $this->send($this->data($p,['currency'=>'USD']))->assertUnprocessable();
        $this->assertDatabaseCount('ledger_entries',0); $this->assertSame('pending',$p->fresh()->status);
    }
    public function test_reused_event_id_with_changed_content_rejected(): void {
        $p=$this->payment(); $this->send($this->data($p))->assertOk();
        $this->send($this->data($p,['amount_minor'=>10]))->assertConflict(); $this->assertDatabaseCount('ledger_entries',1);
    }
    public function test_unknown_reference_and_invalid_payload(): void {
        $p=$this->payment(); $this->send($this->data($p,['reference'=>'missing']))->assertNotFound();
        $this->send($this->data($p,['amount_minor'=>'125000']))->assertUnprocessable();
        $this->assertDatabaseCount('webhook_events',0);
    }
    public function test_dashboard_simulation_uses_same_service(): void {
        $p=$this->payment(); $this->post('/payments/'.$p->id.'/simulate')->assertRedirect();
        $this->post('/payments/'.$p->id.'/simulate')->assertSessionHas('status','Local signed notification: duplicate');
        $this->assertDatabaseCount('ledger_entries',1); $this->assertDatabaseCount('webhook_events',1);
    }
    public function test_dashboard_reports_missing_posting(): void {
        $p=$this->payment(); $p->update(['status'=>'paid']);
        $this->get('/')->assertOk()->assertViewHas('exceptions',1);
    }
}
