<?php

/*
 Validación de la hoja de finalización FBSSE 003
 Los dos botones mandan el mismo formulario y borrador solo revisa formatos mientras
 enviar además pide todos los datos
 Las reglas R1 y R8 las revisa la acción que guarda
*/

namespace Itca\HorasSociales\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Itca\HorasSociales\Models\Estudiante;
use Itca\HorasSociales\Models\Proyecto;
use Itca\HorasSociales\Support\ProyectoElegido;

class FinalizacionRequest extends FormRequest
{
    private const TELEFONOS = ['telefono', 'institucion_telefono'];

    private ?Estudiante $estudiante = null;

    private ?Proyecto $proyecto = null;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function enviando(): bool
    {
        return $this->input('accion') === 'enviar';
    }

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
        abort_unless($this->estudiante(), 403);

        /* Los teléfonos se aceptan con guion o espacios y se guardan solo con cifras */
        $limpios = [];
        foreach (self::TELEFONOS as $campo) {
            if (is_string($this->input($campo))) {
                $limpios[$campo] = preg_replace('/[\s-]/', '', $this->input($campo));
            }
        }
        foreach (['institucion_direccion', 'correo', 'institucion_correo', 'observaciones'] as $campo) {
            if (is_string($this->input($campo))) {
                $limpios[$campo] = trim($this->input($campo));
            }
        }

        $this->merge($limpios);
    }

    public function rules(): array
    {
        $obligatorio = $this->enviando() ? 'required' : 'nullable';

        return [
            'accion' => ['required', Rule::in(['borrador', 'enviar'])],

            'sede' => [$obligatorio, Rule::in(Estudiante::SEDES)],
            'jornada' => [$obligatorio, Rule::in(Estudiante::JORNADAS)],
            'modalidad' => [$obligatorio, Rule::in(Estudiante::MODALIDADES)],
            'anio_estudios' => [$obligatorio, Rule::in(Estudiante::ANIOS_ESTUDIO)],
            'telefono' => [$obligatorio, 'digits:8'],
            'correo' => [$obligatorio, 'email', 'max:255'],

            'institucion_direccion' => [$obligatorio, 'string', 'max:255'],
            'institucion_telefono' => [$obligatorio, 'digits:8'],
            'institucion_correo' => [$obligatorio, 'email', 'max:255'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Este dato es obligatorio para enviar la hoja de finalización.',
            'email' => 'Escribe un correo válido, por ejemplo nombre@ejemplo.com.',
            'in' => 'Elige una opción de la lista.',
            'string' => 'Escribe un texto.',
            'max' => 'Es demasiado largo: máximo :max caracteres.',
            'digits' => 'Escribe solo números: :digits cifras.',
        ];
    }

    public function datosEstudiante(): array
    {
        return $this->safe()->only(['sede', 'jornada', 'modalidad', 'anio_estudios', 'telefono', 'correo']);
    }

    public function datosFinalizacion(): array
    {
        return $this->safe()->only([
            'institucion_direccion', 'institucion_telefono', 'institucion_correo', 'observaciones',
        ]);
    }
}
