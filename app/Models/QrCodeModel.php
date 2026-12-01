<?php

namespace App\Models;

use CodeIgniter\Model;

class QrCodeModel extends Model
{
    protected $table            = 'qrcodes';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;

    protected $allowedFields = [
        'user_id',
        'short_url_id',
        'title',
        'style',
        'user_name',
        'created_at',
        'updated_at',
    ];

    protected $useTimestamps = false;
}
