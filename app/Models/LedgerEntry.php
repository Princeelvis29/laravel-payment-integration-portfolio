<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class LedgerEntry extends Model {
    protected $fillable=['payment_id','amount_minor','currency'];
    protected function casts(): array { return ['amount_minor'=>'integer']; }
}
