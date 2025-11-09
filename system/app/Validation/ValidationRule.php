<?php

namespace App\Validation;

use App\Models\ApplicationModel;

class ValidationRule
{
    // public function custom_rule(): bool
    // {
    //     return true;
    // }

    public function validateUser($str, string $fields, array $data): bool
    {
        $model = new ApplicationModel('admin', 'id');
        $detail = $model->select(['id', 'password'])->where(['username' => $data['username'] ?? '', 'status' => 1, 'is_deleted' => 0])->first();
        if ($detail) {
            return password_verify($data['password'], $detail['password']);
        }
        return false;
    }

    public function checkOldPassword($str, string $fields, array $data): bool
    {
        $model = new ApplicationModel('admin', 'id');
        $detail = $model->select(['password'])->where(['id' => session('id')])->first();
        if ($detail) {
            return password_verify($data['old_password'], $detail['password']);
        }
        return false;
    }
    public function validateSlug($str, string $fields, array $data): bool
    {
        $model = new ApplicationModel('pages', 'id');
        $detail = $model->select(['id'])->where(['page_slug' => url_title($data['page_slug'], '-', true)])->first();
        if ($detail) {
            if (($data['old_slug'] ?? '') == url_title($data['page_slug'], '-', true)) {
                return true;
            }
            return false;
        }
        return true;
    }
}
