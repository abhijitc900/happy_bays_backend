<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransContactInquiry extends Model
{
    protected $table = 'trans_contact_inquiries';

    protected $fillable = [
        'full_name',
        'email',
        'phone',
        'service',
        'message',
    ];
}
