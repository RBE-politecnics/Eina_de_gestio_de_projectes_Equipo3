<?php

namespace App\Http\Controllers;

use App\Models\Estats;
use App\Models\Projecte_Usuari;
use App\Models\Projects;
use App\Models\Rols;
use App\Models\Tasques;
use App\Models\TipusTasca;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PaginesController
{
    public function dashboard(): View
    {
        $idsProjectes = Projecte_Usuari::where('users_id', Auth::id())->pluck('projecte_id');

        return view('pages.main-dashboard', [
            'projects' => Projects::whereIn('id', $idsProjectes)->latest()->get(),
            'tasks' => Tasques::whereIn('projecte_id', $idsProjectes)->get(),
        ]);
    }

    public function calendari(): View
    {
        $idsProjectes = Projecte_Usuari::where('users_id', Auth::id())->pluck('projecte_id');

        $tasquesBD = Tasques::with('tipus')
            ->whereIn('projecte_id', $idsProjectes)
            ->whereNotNull('data_finalitzacio')
            ->get();

        return view('pages.calendari', ['tasquesBD' => $tasquesBD]);
    }

    public function analitiques(): View
    {
        $idsProjectes = Projecte_Usuari::where('users_id', Auth::id())->pluck('projecte_id');

        return view('pages.analitiques', [
            'tasquesBD' => Tasques::with(['estat', 'usuari', 'tipus'])->whereIn('projecte_id', $idsProjectes)->get(),
            'estatsBD' => Estats::orderBy('id')->get(),
        ]);
    }

    public function projectes(Request $request): View
    {
        $idsProjectes = Projecte_Usuari::where('users_id', Auth::id())->pluck('projecte_id');

        $projectes = Projects::whereIn('id', $idsProjectes)
            ->where('nom', 'like', '%'.$request->input('q').'%')
            ->latest()
            ->get();

        return view('pages.projectes', [
            'projectes' => $projectes,
            'tasques' => Tasques::whereIn('projecte_id', $idsProjectes)->get(),
            'cerca' => $request->input('q'),
        ]);
    }

    public function tauler(?int $projecteId = null): View
    {
        $idsProjectes = Projecte_Usuari::where('users_id', Auth::id())->pluck('projecte_id');
        $projectes = Projects::whereIn('id', $idsProjectes)->orderBy('nom')->get();

        // Si no ens diuen quin projecte, agafem el primer de l'usuari
        $projecte = $projectes->firstWhere('id', $projecteId);

        if (! $projecte) {
            $projecte = $projectes->first();
        }

        $esAdmin = false;
        $membres = [];

        if ($projecte) {
            $esAdmin = Auth::user()->esAdmin($projecte->id);

            // Els membres serveixen per triar el responsable d'una tasca
            $membres = Projecte_Usuari::with('usuari')->where('projecte_id', $projecte->id)->get();
        }

        // Les tasques no es carreguen aquí: les demana el JavaScript a l'API
        return view('projects.tauler', [
            'projectes' => $projectes,
            'projecte' => $projecte,
            'esAdmin' => $esAdmin,
            'membres' => $membres,
            'estatsDisponibles' => Estats::orderBy('id')->get(),
            'tipusDisponibles' => TipusTasca::orderBy('id')->get(),
        ]);
    }

    public function equip(Request $request): View
    {
        $idsProjectes = Projecte_Usuari::where('users_id', Auth::id())->pluck('projecte_id');
        $projectes = Projects::whereIn('id', $idsProjectes)->orderBy('nom')->get();

        $projecte = $projectes->firstWhere('id', $request->input('projecte'));

        if (! $projecte) {
            $projecte = $projectes->first();
        }

        $membres = [];
        $esAdmin = false;

        if ($projecte) {
            $membres = Projecte_Usuari::with(['usuari', 'rol'])->where('projecte_id', $projecte->id)->get();
            $esAdmin = Auth::user()->esAdmin($projecte->id);
        }

        return view('pages.equip', [
            'projectes' => $projectes,
            'projecte' => $projecte,
            'membres' => $membres,
            'esAdmin' => $esAdmin,
            'cerca' => $request->input('q'),
        ]);
    }

    public function afegirMembre(Request $request): RedirectResponse
    {
        $dades = $request->validate([
            'projecte_id' => ['required', 'integer', 'exists:projects,id'],
            'email' => ['required', 'email', 'exists:users,email'],
        ], [
            'email.exists' => 'No hi ha cap usuari amb aquest correu.',
        ]);

        if (! Auth::user()->esAdmin($dades['projecte_id'])) {
            abort(403);
        }

        $usuari = User::where('email', $dades['email'])->first();

        if (! $usuari->esMembre($dades['projecte_id'])) {
            Projecte_Usuari::create([
                'projecte_id' => $dades['projecte_id'],
                'users_id' => $usuari->id,
                'rols_id' => Rols::where('nom', 'Col·laborador')->value('id'),
            ]);
        }

        return redirect()->route('equip', ['projecte' => $dades['projecte_id']])
            ->with('status', 'Col·laborador afegit.');
    }

    public function canviarRol(Request $request, int $projecteId, int $usuariId): RedirectResponse
    {
        if (! Auth::user()->esAdmin($projecteId)) {
            abort(403);
        }

        $dades = $request->validate([
            'rol' => ['required', 'in:Administrador,Col·laborador'],
        ]);

        $membre = Projecte_Usuari::where('projecte_id', $projecteId)
            ->where('users_id', $usuariId)
            ->first();

        if (! $membre) {
            abort(404);
        }

        // Sempre ha d'haver almenys un administrador al projecte
        if ($dades['rol'] != 'Administrador' && $this->esUnicAdministrador($projecteId, $usuariId)) {
            return redirect()->route('equip', ['projecte' => $projecteId])
                ->with('error', 'El projecte ha de tenir almenys un administrador.');
        }

        $membre->update(['rols_id' => Rols::where('nom', $dades['rol'])->value('id')]);

        return redirect()->route('equip', ['projecte' => $projecteId])
            ->with('status', 'Rol actualitzat.');
    }

    public function treureMembre(int $projecteId, int $usuariId): RedirectResponse
    {
        if (! Auth::user()->esAdmin($projecteId)) {
            abort(403);
        }

        if ($this->esUnicAdministrador($projecteId, $usuariId)) {
            return redirect()->route('equip', ['projecte' => $projecteId])
                ->with('error', 'No es pot treure l\'únic administrador del projecte.');
        }

        // Les tasques del membre que marxa passen a l'administrador que el treu
        Tasques::where('projecte_id', $projecteId)
            ->where('users_id', $usuariId)
            ->update(['users_id' => Auth::id()]);

        Projecte_Usuari::where('projecte_id', $projecteId)
            ->where('users_id', $usuariId)
            ->delete();

        return redirect()->route('equip', ['projecte' => $projecteId])
            ->with('status', 'Membre eliminat del projecte.');
    }

    /**
     * Cert si aquest usuari és l'administrador i no n'hi ha cap més.
     */
    private function esUnicAdministrador(int $projecteId, int $usuariId): bool
    {
        $rolAdmin = Rols::where('nom', 'Administrador')->value('id');

        $administradors = Projecte_Usuari::where('projecte_id', $projecteId)
            ->where('rols_id', $rolAdmin)
            ->pluck('users_id');

        return $administradors->count() == 1 && $administradors->first() == $usuariId;
    }
}
