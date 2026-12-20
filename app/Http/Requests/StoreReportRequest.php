<?php

namespace App\Http\Requests;

use App\Enums\ReportPriority;
use App\Enums\ReportType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $center = config('fod.center');
        $radius = config('fod.radius_deg');

        return [
            'type' => ['required', Rule::enum(ReportType::class)],
            'priority' => ['required', Rule::enum(ReportPriority::class)],
            // Nur Punkte auf dem Flughafengelände sind gültig.
            'latitude' => ['required', 'numeric', 'between:'.($center['lat'] - $radius).','.($center['lat'] + $radius)],
            'longitude' => ['required', 'numeric', 'between:'.($center['lng'] - $radius).','.($center['lng'] + $radius)],
            'description' => ['required', 'string', 'min:5', 'max:2000'],
            // Echte Bildprüfung: Dateiendung UND Inhalt (MIME) müssen passen, max. 5 MB, keine SVG (könnte Skripte enthalten).
            'photo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=8000,max_height=8000'],
        ];
    }

    public function messages(): array
    {
        return [
            'latitude.required' => 'Bitte klicken Sie auf die Karte, um den Ort zu wählen.',
            'longitude.required' => 'Bitte klicken Sie auf die Karte, um den Ort zu wählen.',
            'latitude.between' => 'Der Ort liegt außerhalb des Flughafengeländes.',
            'longitude.between' => 'Der Ort liegt außerhalb des Flughafengeländes.',
        ];
    }

    public function attributes(): array
    {
        return [
            'type' => 'Art',
            'priority' => 'Priorität',
            'description' => 'Beschreibung',
            'photo' => 'Foto',
        ];
    }
}
