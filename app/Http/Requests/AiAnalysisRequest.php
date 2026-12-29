<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class AiAnalysisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'resume_id' => ['nullable', 'required_without:file', 'integer', 'exists:resumes,id'],
            'file' => ['nullable', 'required_without:resume_id', 'file', 'mimes:pdf,docx,txt', 'max:5120'],
            'title' => ['nullable', 'string', 'max:150'],
            'job_title' => ['nullable', 'string', 'max:150'],
            'job_description' => ['nullable', 'string', 'min:20', 'max:4000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->filled('resume_id') && $this->hasFile('file')) {
                    $validator->errors()->add('file', 'Choose either a saved resume or a new file, not both.');
                }
            },
        ];
    }
}
