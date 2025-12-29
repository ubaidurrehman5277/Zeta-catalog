<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FtpSourceRequest extends FormRequest
{
    public function authorize()
    {
        // change to permission check if needed
        return true;
    }

    public function rules()
    {
        return [
            'name' => 'required|string|max:255',
            'region_id' => 'required|exists:data_regions,id',
            'protocol' => 'required|in:ftp,sftp,ftps',
            'host' => 'required|string|max:255',
            'port' => 'required|integer|min:1|max:65535',
            'username' => 'required|string|max:255',
            'password' => 'nullable|string|max:65535',
            'product_file_url' => 'nullable|max:255',
            'prices_file_url' => 'nullable|max:255',
        ];
    }
}
