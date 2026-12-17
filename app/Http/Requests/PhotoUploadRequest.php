<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** One photograph, as multipart. What is in the file is Uploads::save()'s to judge. */
class PhotoUploadRequest extends FormRequest
{
    public function rules(): array
    {
        return ['file' => ['required', 'file']];
    }
}
