<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use \Illuminate\Database\Eloquent\Factories\HasFactory;

    protected $fillable = [
        'transaction_id',
        'ref_id',
        'order_id',
        'amount',
        'remark',
        'status',
        'upi_id',
        'customer_name',
        'upi_txn_id',
        'cust_ref_no',
        'mcc',
        'txn_time'
    ];
}
