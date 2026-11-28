<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Participant;
use App\Services\QrImageService;
use App\Services\QrService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    /**
     * Affiche le formulaire d'inscription public.
     * Route : GET /e/{code}
     */
    public function show(string $code): View
    {
        $event = Event::where('public_code', $code)->firstOrFail();

        return view('registration.form', compact('event'));
    }

    /**
     * Traite l'inscription d'un participant.
     * Route : POST /e/{code}
     */
    public function store(Request $request, string $code): RedirectResponse|View
    {
        $event = Event::where('public_code', $code)->firstOrFail();

        // Vérifier que les inscriptions sont ouvertes
        if (!$event->registration_open) {
            return back()->with('error', 'Les inscriptions sont fermées pour cet événement.');
        }

        // Construire les règles de validation à partir des colonnes
        $rules = $this->buildValidationRules($event->columns_def);
        $messages = $this->buildValidationMessages($event->columns_def);

        $validated = $request->validate($rules, $messages);
        $fields = $validated['fields'] ?? [];

        // Normaliser la valeur de la colonne clé
        $keyColDef = collect($event->columns_def)->firstWhere('key', $event->key_column);
        $rawKeyValue = $fields[$event->key_column] ?? '';
        $keyValue = $this->normalizeKeyValue($rawKeyValue, $keyColDef['type'] ?? 'text');

        if (empty($keyValue)) {
            return back()
                ->withErrors(['fields.' . $event->key_column => 'Cette valeur est requise.'])
                ->withInput();
        }

        // Vérifier les doublons AVANT d'insérer (message lisible plutôt qu'exception SQL)
        $alreadyExists = Participant::where('event_id', $event->id)
            ->where('key_value', $keyValue)
            ->exists();

        if ($alreadyExists) {
            return back()
                ->withErrors([
                    'fields.' . $event->key_column =>
                        'Cette valeur est déjà inscrite à cet événement. Chaque personne ne peut s\'inscrire qu\'une seule fois.',
                ])
                ->withInput();
        }

        // Créer le participant
        try {
            $participant = Participant::create([
                'event_id'  => $event->id,
                'answers'   => $fields,
                'key_value' => $keyValue,
            ]);
        } catch (UniqueConstraintViolationException) {
            // The database index remains the source of truth under concurrent submissions.
            return back()
                ->withErrors(['fields.' . $event->key_column => 'Cette valeur est déjà inscrite à cet événement.'])
                ->withInput();
        }

        return redirect()->route('registration.success', [
            'code' => $code,
            'uuid' => $participant->uuid,
        ]);
    }

    /**
     * Page de confirmation après inscription réussie.
     * Affiche les informations du participant et les QR codes SVG (M4).
     */
    public function success(string $code, string $uuid): View
    {
        $event = Event::where('public_code', $code)->firstOrFail();

        $participant = Participant::where('event_id', $event->id)
            ->where('uuid', $uuid)
            ->firstOrFail();

        // Générer les contenus QR pour chaque jour de l'événement
        $qrContents = QrService::generateAll(
            $participant->uuid,
            $event->days_count,
            $event->qr_secret,
        );

        // Convertir chaque contenu QR en SVG inline
        $qrSvgs = QrImageService::svgAll($qrContents);

        return view('registration.success', compact('event', 'participant', 'qrSvgs'));
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    /**
     * Construit les règles de validation Laravel depuis columns_def.
     * Les champs sont soumis sous la forme fields[phone], fields[nom], etc.
     */
    private function buildValidationRules(array $columnsDef): array
    {
        $rules = [];

        foreach ($columnsDef as $col) {
            $key = 'fields.' . $col['key'];
            $fieldRules = [$col['required'] ? 'required' : 'nullable'];

            match ($col['type']) {
                'phone'  => array_push($fieldRules, 'string', 'max:20'),
                'number' => array_push($fieldRules, 'numeric'),
                default  => array_push($fieldRules, 'string', 'max:255'),
            };

            $rules[$key] = $fieldRules;
        }

        return $rules;
    }

    /**
     * Messages d'erreur personnalisés avec le nom du champ en français.
     */
    private function buildValidationMessages(array $columnsDef): array
    {
        $messages = [];

        foreach ($columnsDef as $col) {
            $key = 'fields.' . $col['key'];
            $messages["{$key}.required"] = "Le champ « {$col['header']} » est obligatoire.";
            $messages["{$key}.max"]      = "Le champ « {$col['header']} » ne doit pas dépasser :max caractères.";
            $messages["{$key}.numeric"]  = "Le champ « {$col['header']} » doit être un nombre.";
            $messages["{$key}.string"]   = "Le champ « {$col['header']} » doit être du texte.";
        }

        return $messages;
    }

    /**
     * Normalise la valeur de la colonne clé pour la comparaison des doublons.
     *
     * - phone  : ne garde que les chiffres (ex. "+226 70 00 00 01" → "22670000001")
     * - number : entier en chaîne (ex. "007" → "7")
     * - text   : minuscules sans espaces en début/fin
     */
    private function normalizeKeyValue(string $value, string $type): string
    {
        return match ($type) {
            'phone'  => preg_replace('/\D/', '', $value),
            'number' => (string) intval($value),
            default  => mb_strtolower(trim($value)),
        };
    }
}
