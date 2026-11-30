<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminActivityLog extends Model
{
    protected $table = 'admin_activity_logs';

    protected $primaryKey = 'id_log';

    public $timestamps = false;

    protected $fillable = [
        'id_user',
        'admin_code',
        'log_code',
        'admin_name',
        'admin_email',
        'action',
        'description',
        'status',
        'created_at',
    ];
}
