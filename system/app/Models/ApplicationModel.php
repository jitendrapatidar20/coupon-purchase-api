<?php

namespace App\Models;

use CodeIgniter\Model;

class ApplicationModel extends Model
{

    protected $table;
    protected $primaryKey;
    protected $returnType       = 'array';
    protected $protectFields    = false;

    public function __construct($table, $primaryKey)
    {
        parent::__construct();
        $this->table = $table;
        $this->primaryKey = $primaryKey;
    }

    // Callbacks
    protected $allowCallbacks = true;
    protected $beforeInsert   = ['hashPassword'];
    protected $afterInsert    = [];
    protected $beforeUpdate   = ['hashPassword'];
    protected $afterUpdate    = [];
    protected $beforeFind     = [];
    protected $afterFind      = [];
    protected $beforeDelete   = [];
    protected $afterDelete    = [];

    public function hashPassword(array $data)
    {
        if (!isset($data['data']['password'])) {
            return $data;
        }
        $data['data']['password'] = password_hash($data['data']['password'], PASSWORD_DEFAULT);
        return $data;
    }
}
