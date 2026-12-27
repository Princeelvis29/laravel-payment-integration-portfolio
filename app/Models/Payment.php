<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Payment extends Model {
    protected $fillable=['reference','amount_minor','currency','status','paid_at'];
    protected function casts(): array { return ['amount_minor'=>'integer','paid_at'=>'datetime']; }
    public function ledger() { return $this->hasOne(LedgerEntry::class); }
    public function events() { return $this->hasMany(WebhookEvent::class); }
}
