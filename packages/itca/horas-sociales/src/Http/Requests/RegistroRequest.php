<?php

/*
 Valida el formato de los datos del registro diario y las reglas R3 R4 R5 y R7
 Las reglas R1 R13 y R2 dependen de otros registros y las revisa la acción GuardarRegistro
 con el estudiante bloqueado
 Solo un estudiante puede enviar este formulario
*/

namespace Itca\HorasSociales\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Itca\HorasSociales\Models\Estudiante;
use Itca\HorasSociales\Models\Proyecto;
use Itca\HorasSociales\Models\Registro;
use Itca\HorasSociales\Rules\DiaHabil;
use Itca\HorasSociales\Support\Fechas;
use Itca\HorasSociales\Support\ProyectoElegido;

class RegistroRequest extends FormRequest
{
    private ?Estudiante $estudiante = null;

    private ?Proyecto $proyecto = null;

    public function authorize(): bool
    {
        return $this->estudiante() !== null;
    }

    /* Perfil del estudiante que envía y nulo si es el profesor */
    public function estudiante(): ?Estudiante
    {
        if (! $this->estudiante && ! Gate::allows('sse-revisar')) {
            $this->estudiante = Estudiante::delUsuario($this->user());
        }

        return $this->estudiante;
    }

    /* Proyecto elegido en la pantalla y si no llega ninguno el aprobado más reciente */
    public function proyecto(): ?Proyecto
    {
        return $this->proyecto ??= ProyectoElegido::de($this->estudiante(), $this->input('proyecto_id'), preferirAprobado: true);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('horas'))) {
            $this->merge(['horas' => trim($this->input('horas'))]);
        }
        if (is_string($this->input('actividad'))) {
            $this->merge(['actividad' => trim($this->input('actividad'))]);
        }
    }

    public function rules(): array
    {
        /* Las fotos solo se piden y se revisan en medio ambiente */
        $ambiental = 'exclude_unless:tipo,'.Registro::AMBIENTAL;

        return [
            'tipo' => ['required', Rule::in([Registro::GENERAL, Registro::AMBIENTAL])],
            'fecha' => ['bail', 'required', 'date_format:Y-m-d', $this->fechaEnRango(...), new DiaHabil],
            'actividad' => ['required', 'string', 'min:5', 'max:500'],
            'horas' => ['bail', 'required', 'integer', 'between:1,'.$this->maxDia()],
            'fotos' => [$ambiental, 'required', 'array', 'max:'.config('horas-sociales.max_fotos')],
            'fotos.*' => [$ambiental, 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.config('horas-sociales.max_kb_foto')],
        ];
    }

    /* R4 la fecha no puede ser futura ni anterior al inicio del proyecto */
    private function fechaEnRango(string $atributo, mixed $valor, Closure $fallar): void
    {
        if ($valor > Fechas::hoy()) {
            $fallar('La fecha no puede ser futura.');

            return;
        }

        $inicio = $this->proyecto()?->fecha_inicio?->format('Y-m-d');
        if ($inicio && $valor < $inicio) {
            $fallar('Es anterior al inicio de tu proyecto ('.Fechas::larga($inicio).').');
        }
    }

    public function messages(): array
    {
        $horas = 'Escribe horas enteras, de 1 a '.$this->maxDia().'.';
        $sinFotos = 'Sube al menos una foto de evidencia: es obligatoria para las horas de medio ambiente.';
        $foto = 'Cada foto debe ser JPG, PNG o WEBP de hasta '.round(config('horas-sociales.max_kb_foto') / 1024, 1).' MB.';

        return [
            'tipo.required' => 'Elige el tipo de actividad.',
            'tipo.in' => 'Elige el tipo de actividad.',
            'fecha.required' => 'Elige la fecha.',
            'fecha.date_format' => 'Escribe una fecha válida.',
            'actividad.max' => 'La descripción puede tener hasta 500 letras.',
            'actividad.required' => 'Describe la actividad que hiciste (al menos 5 letras).',
            'actividad.string' => 'Describe la actividad que hiciste (al menos 5 letras).',
            'actividad.min' => 'Describe la actividad que hiciste (al menos 5 letras).',
            'horas.required' => $horas,
            'horas.integer' => $horas,
            'horas.between' => $horas,
            'fotos.required' => $sinFotos,
            'fotos.array' => $sinFotos,
            'fotos.max' => 'Puedes subir hasta '.config('horas-sociales.max_fotos').' fotos por registro.',
            'fotos.*.uploaded' => $foto,
            'fotos.*.file' => $foto,
            'fotos.*.mimes' => $foto,
            'fotos.*.max' => $foto,
        ];
    }

    private function maxDia(): int
    {
        return (int) config('horas-sociales.max_horas_por_dia');
    }
}
