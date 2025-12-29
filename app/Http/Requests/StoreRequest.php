<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRequest extends FormRequest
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
            'url' => 'nullable|url|max:255',
            'contact_email' => 'nullable|email|max:255',
            'marketing_manager_email' => 'nullable|email|max:255',
            'ftp_source_id' => 'nullable|exists:ftp_sources,id',
            'region_id' => 'nullable|exists:data_regions,id',
            'api_key' => 'nullable|string|max:255',
            'api_secret' => 'nullable|string|max:2000',
        ];
    }
}
