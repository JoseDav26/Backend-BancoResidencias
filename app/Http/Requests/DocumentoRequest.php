<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DocumentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // 5120 KB = 5 MB por archivo.
        return ['archivo' => 'required|file|mimes:pdf,doc,docx,xlsx,jpg,png|max:5120'];
    }
}