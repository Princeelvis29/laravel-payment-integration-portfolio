<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class WebhookEvent extends Model {
    protected $fillable=['event_id','payload_hash','payment_id','outcome'];
}
