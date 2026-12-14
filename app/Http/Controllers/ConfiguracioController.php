<?php

namespace App\Http\Controllers;

use App\Models\Estats;
use App\Models\Tasques;
use App\Models\TipusTasca;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ConfiguracioController
{
    public function index(): View
    {
        return view('pages.configuracio', [
            'tipus' => TipusTasca::orderBy('id')->get(),
            'estats' => Estats::orderBy('id')->get(),
            'potGestionar' => Auth::user()->esAdminDeAlgun(),
        ]);
    }

    public function guardarTipus(Request $request): RedirectResponse
    {
        $this->nomesAdministradors();

        $dades = $request->validate([
            'nom' => ['required', 'string', 'max:255'],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        TipusTasca::create($dades);

        return back()->with('status', 'Tipus de tasca creat.');
    }

    public function actualitzarTipus(Request $request, TipusTasca $tipus): RedirectResponse
    {
        $this->nomesAdministradors();

        $dades = $request->validate([
            'nom' => ['required', 'string', 'max:255'],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        $tipus->update($dades);

        return back()->with('status', 'Tipus de tasca actualitzat.');
    }

    public function esborrarTipus(TipusTasca $tipus): RedirectResponse
    {
        $this->nomesAdministradors();

        // Les tasques d'aquest tipus es queden sense tipus (nullOnDelete)
        $tipus->delete();

        return back()->with('status', 'Tipus de tasca eliminat.');
    }

    public function guardarEstat(Request $request): RedirectResponse
    {
        $this->nomesAdministradors();

        $dades = $request->validate([
            'nom' => ['required', 'string', 'max:255'],
        ]);

        Estats::create([
            'nom' => $dades['nom'],
            'bloqueja' => $request->boolean('bloqueja'),
        ]);

        return back()->with('status', 'Estat creat.');
    }

    public function actualitzarEstat(Request $request, Estats $estat): RedirectResponse
    {
        $this->nomesAdministradors();

        $dades = $request->validate([
            'nom' => ['required', 'string', 'max:255'],
        ]);

        $estat->update([
            'nom' => $dades['nom'],
            'bloqueja' => $request->boolean('bloqueja'),
        ]);

        return back()->with('status', 'Estat actualitzat.');
    }

    public function esborrarEstat(Estats $estat): RedirectResponse
    {
        $this->nomesAdministradors();

        if (Tasques::where('estats_id', $estat->id)->exists()) {
            return back()->with('error', 'No es pot eliminar un estat que té tasques.');
        }

        if (Estats::count() <= 2) {
            return back()->with('error', 'Hi ha d\'haver almenys dos estats.');
        }

        $estat->delete();

        return back()->with('status', 'Estat eliminat.');
    }

    private function nomesAdministradors(): void
    {
        if (! Auth::user()->esAdminDeAlgun()) {
            abort(403);
        }
    }
}
