<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class EventController extends Controller
{
    /**
     * Tableau de bord : liste des événements du responsable connecté.
     */
    public function index(): View
    {
        $events = Auth::user()
            ->events()
            ->whereNull('archived_at')
            ->withCount('participants')
            ->orderByDesc('start_date')
            ->get();

        return view('events.index', compact('events'));
    }

    /**
     * Liste les événements archivés du responsable connecté.
     */
    public function archived(): View
    {
        $events = Auth::user()
            ->events()
            ->whereNotNull('archived_at')
            ->withCount('participants')
            ->orderByDesc('archived_at')
            ->get();

        return view('events.archived', compact('events'));
    }

    /**
     * Formulaire de création d'un événement.
     */
    public function create(): View
    {
        return view('events.create');
    }

    /**
     * Enregistre un nouvel événement.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'start_date' => 'required|date|after_or_equal:today',
            'days_count' => 'required|integer|min:1|max:7',
            'columns' => 'required|array|min:1|max:10',
            'columns.*.header' => 'required|string|max:100',
            'columns.*.type' => 'required|in:text,phone,number',
            'columns.*.required' => 'required|boolean',
            'key_column' => 'required|string',
        ]);

        // Construire columns_def avec des clés générées
        $columnsDef = [];
        foreach ($validated['columns'] as $i => $col) {
            $key = Str::slug($col['header'], '_') ?: 'col_'.($i + 1);

            // Éviter les doublons de clé
            $baseKey = $key;
            $suffix = 1;
            while (collect($columnsDef)->pluck('key')->contains($key)) {
                $key = $baseKey.'_'.$suffix++;
            }

            $columnsDef[] = [
                'key' => $key,
                'header' => $col['header'],
                'type' => $col['type'],
                'required' => (bool) $col['required'],
            ];
        }

        // Valider que key_column pointe sur un index valide
        $keyIndex = (int) $validated['key_column'];
        if (! isset($columnsDef[$keyIndex])) {
            return back()->withErrors(['key_column' => 'Colonne clé invalide.'])->withInput();
        }

        $event = Auth::user()->events()->create([
            'title' => $validated['title'],
            'start_date' => $validated['start_date'],
            'days_count' => $validated['days_count'],
            'columns_def' => $columnsDef,
            'key_column' => $columnsDef[$keyIndex]['key'],
        ]);

        return redirect()
            ->route('events.show', $event)
            ->with('success', __('Event created successfully.'));
    }

    /**
     * Affiche le détail d'un événement (lien, inscrits, actions).
     */
    public function show(Event $event): View
    {
        $this->authorizeEvent($event);

        $event->loadCount('participants');

        return view('events.show', compact('event'));
    }

    /**
     * Ouvre ou ferme les inscriptions.
     */
    public function toggleRegistration(Event $event): RedirectResponse
    {
        $this->authorizeActiveEvent($event);

        $event->update([
            'registration_open' => ! $event->registration_open,
        ]);

        return back()->with('success', __('Registration status updated.'));
    }

    /**
     * Supprime un événement.
     */
    public function destroy(Event $event): RedirectResponse
    {
        $this->authorizeActiveEvent($event);

        $event->delete();

        return redirect()
            ->route('dashboard')
            ->with('success', __('Event deleted successfully.'));
    }

    /**
     * Vérifie que l'événement appartient au responsable connecté.
     */
    private function authorizeEvent(Event $event): void
    {
        if ($event->user_id !== Auth::id()) {
            abort(403);
        }
    }

    /**
     * Refuse les actions de modification sur un événement archivé.
     */
    private function authorizeActiveEvent(Event $event): void
    {
        $this->authorizeEvent($event);

        abort_if($event->archived_at !== null, 403);
    }
}
