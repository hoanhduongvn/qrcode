<?php
namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table            = 'users';
    protected $primaryKey       = 'id';
    protected $allowedFields    = ['google_id', 'name', 'email', 'password', 'role', 'active'];
    protected $useTimestamps     = true;
}