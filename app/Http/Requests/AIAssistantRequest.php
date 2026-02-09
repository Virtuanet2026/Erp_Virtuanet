<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AIAssistantRequest extends FormRequest
{
    public function authorize()
    {
        return true; // Solo usuarios autenticados (middleware)
    }

    public function rules()
    {
        return [
            'message' => 'required|string|max:2000',
            'history' => 'nullable|array|max:10',
            'history.*.role' => 'required|in:user,assistant',
            'history.*.content' => 'required|string|max:2000',
        ];
    }

    public function messages()
    {
        return [
            'message.required' => 'El mensaje es obligatorio',
            'message.max' => 'El mensaje no puede exceder 2000 caracteres',
            'history.max' => 'El historial no puede exceder 10 mensajes',
        ];
    }
}
