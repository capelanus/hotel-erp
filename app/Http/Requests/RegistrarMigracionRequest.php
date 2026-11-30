<?php

namespace App\Http\Requests;

use App\Models\MigTipoDocumento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validaciones de servidor del registro migratorio (§4 de la especificación).
 * Se aplican SIEMPRE en el servidor, nunca solo en el formulario.
 */
class RegistrarMigracionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tipo_documento' => ['required', Rule::exists('mig_tipo_documento', 'codigo')->where('activo', true)],
            'numero_documento' => ['required', 'string', 'max:32'],
            'fecha_caducidad_doc' => ['required', 'date', 'after:fecha_salida_prevista'],
            'nacionalidad_iso3' => ['required', Rule::exists('mig_nacionalidad', 'iso3')->where('activo', true), 'not_in:PER'],
            'nombres' => ['required', 'string', 'min:2', 'max:120', 'regex:/^[\p{L}\s\'\-]+$/u'],
            'apellido_paterno' => ['required', 'string', 'min:2', 'max:80', 'regex:/^[\p{L}\s\'\-]+$/u'],
            'apellido_materno' => ['nullable', 'string', 'max:80', 'regex:/^[\p{L}\s\'\-]+$/u'],
            'sexo' => ['required', Rule::in(['M', 'F'])],
            'fecha_nacimiento' => [
                'required', 'date',
                'before_or_equal:today',
                'after_or_equal:' . now()->subYears(120)->toDateString(),
            ],
            'telefono' => ['nullable', 'string', 'regex:/^\+?[0-9\s\-]{6,20}$/'],
            'email' => ['nullable', 'email', 'max:160'],

            'fecha_ingreso' => [
                'required', 'date',
                'after_or_equal:' . now()->subDays(30)->toDateString(),
                'before_or_equal:' . now()->addDays(365)->toDateString(),
            ],
            'fecha_salida_prevista' => ['required', 'date', 'after_or_equal:fecha_ingreso'],
            'habitacion' => ['required', 'string', 'max:24'],
            'tarifa_total' => ['required', 'numeric', 'min:0.01', 'regex:/^\d+(\.\d{1,2})?$/'],

            'documento' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:20480'], // 20MB de subida; se comprime después
            'confirmo_legible' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'tipo_documento.required' => 'Selecciona el tipo de documento.',
            'tipo_documento.exists' => 'El tipo de documento no es válido.',
            'numero_documento.required' => 'Ingresa el número de documento.',
            'fecha_caducidad_doc.after' => 'El documento vence antes de la salida del huésped.',
            'nacionalidad_iso3.required' => 'Selecciona la nacionalidad.',
            'nacionalidad_iso3.not_in' => 'Un huésped peruano no va en este registro.',
            'nombres.regex' => 'Revisa el nombre tal como aparece en el documento (solo letras).',
            'apellido_paterno.regex' => 'Revisa el apellido tal como aparece en el documento (solo letras).',
            'apellido_materno.regex' => 'Revisa el apellido materno (solo letras).',
            'fecha_nacimiento.before_or_equal' => 'Fecha de nacimiento inválida.',
            'fecha_nacimiento.after_or_equal' => 'Fecha de nacimiento inválida.',
            'email.email' => 'Correo inválido.',
            'telefono.regex' => 'Teléfono inválido.',
            'fecha_ingreso.after_or_equal' => 'Fecha de ingreso fuera de rango.',
            'fecha_ingreso.before_or_equal' => 'Fecha de ingreso fuera de rango.',
            'fecha_salida_prevista.after_or_equal' => 'La salida no puede ser anterior al ingreso.',
            'habitacion.required' => 'Asigna una habitación.',
            'tarifa_total.required' => 'Ingresa la tarifa.',
            'tarifa_total.min' => 'Ingresa la tarifa.',
            'tarifa_total.regex' => 'La tarifa admite hasta 2 decimales.',
            'documento.required' => 'Falta adjuntar el documento del huésped.',
            'documento.mimes' => 'Sube una foto (JPG/PNG) o un PDF del documento.',
            'confirmo_legible.accepted' => 'Confirma que el documento se lee correctamente antes de guardar.',
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $tipo = $this->input('tipo_documento');
            $numero = $this->input('numero_documento');
            if (!$tipo || !$numero || $validator->errors()->has('numero_documento')) {
                return;
            }

            $catalogo = MigTipoDocumento::find($tipo);
            $normalizado = strtoupper(trim($numero));
            if ($catalogo?->regex && !preg_match('#' . $catalogo->regex . '#', $normalizado)) {
                $validator->errors()->add(
                    'numero_documento',
                    "El número no tiene el formato de un {$catalogo->nombre}."
                );
            }
        });
    }
}
