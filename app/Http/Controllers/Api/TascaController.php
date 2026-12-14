<?php

namespace App\Http\Controllers\Api;

use App\Models\Estats;
use App\Models\Projecte_Usuari;
use App\Models\Projects;
use App\Models\Tasques;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class TascaController
{
    public function projectes(): JsonResponse
    {
        $idsProjectes = Projecte_Usuari::where('users_id', Auth::id())->pluck('projecte_id');

        return response()->json(Projects::whereIn('id', $idsProjectes)->orderBy('nom')->get(['id', 'nom', 'descripcion', 'color']));
    }

    public function index(int $projecteId): JsonResponse
    {
        if (! Auth::user()->esMembre($projecteId)) {
            abort(403);
        }

        $esAdmin = Auth::user()->esAdmin($projecteId);
        $tasques = Tasques::with(['estat', 'usuari', 'tipus'])->where('projecte_id', $projecteId)->orderBy('id')->get();

        $llista = [];

        foreach ($tasques as $tasca) {
            $llista[] = $this->tascaAArray($tasca, $esAdmin);
        }

        return response()->json(['data' => $llista]);
    }

    public function store(Request $request): JsonResponse
    {
        $dades = $request->validate([
            'projecte_id' => ['required', 'integer', 'exists:projects,id'],
            'nom' => ['required', 'string', 'max:255'],
            'comentaris' => ['nullable', 'string'],
            'data_finalitzacio' => ['nullable', 'date'],
            'estats_id' => ['required', 'integer', 'exists:estats,id'],
            'tipus_id' => ['nullable', 'integer', 'exists:tipus_tasca,id'],
            'users_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        if (! Auth::user()->esMembre($dades['projecte_id'])) {
            abort(403);
        }

        $dades['users_id'] = $this->responsableValid($dades['projecte_id'], $request->input('users_id'));
        $dades['progres'] = $this->progresPerEstat($dades['estats_id']);

        $tasca = Tasques::create($dades);

        return $this->resposta($tasca, 201);
    }

    public function update(Request $request, Tasques $tasca): JsonResponse
    {
        $this->comprovaModificar($tasca);

        $dades = $request->validate([
            'nom' => ['sometimes', 'required', 'string', 'max:255'],
            'comentaris' => ['nullable', 'string'],
            'data_finalitzacio' => ['nullable', 'date'],
            'estats_id' => ['sometimes', 'required', 'integer', 'exists:estats,id'],
            'tipus_id' => ['nullable', 'integer', 'exists:tipus_tasca,id'],
            'users_id' => ['sometimes', 'required', 'integer', 'exists:users,id'],
        ]);

        if (isset($dades['users_id'])) {
            $dades['users_id'] = $this->responsableValid($tasca->projecte_id, $dades['users_id']);
        }

        if (isset($dades['estats_id']) && $dades['estats_id'] != $tasca->estats_id) {
            $dades['progres'] = $this->progresPerEstat($dades['estats_id']);
        }

        $tasca->update($dades);

        return $this->resposta($tasca);
    }

    public function estat(Request $request, Tasques $tasca): JsonResponse
    {
        $this->comprovaModificar($tasca);

        $dades = $request->validate([
            'estats_id' => ['required', 'integer', 'exists:estats,id'],
        ]);

        $tasca->update([
            'estats_id' => $dades['estats_id'],
            'progres' => $this->progresPerEstat($dades['estats_id']),
        ]);

        return $this->resposta($tasca);
    }

    public function assignarMe(Tasques $tasca): JsonResponse
    {
        if (! Auth::user()->esMembre($tasca->projecte_id)) {
            abort(403);
        }

        if ($tasca->estat->bloqueja) {
            abort(422, 'Una tasca feta ja no es pot canviar.');
        }

        $tasca->update(['users_id' => Auth::id()]);

        return $this->resposta($tasca);
    }

    public function destroy(Tasques $tasca): Response
    {
        $this->comprovaModificar($tasca);

        $tasca->delete();

        return response()->noContent();
    }

    /**
     * Només el responsable o l'administrador poden canviar una tasca, i una tasca feta queda bloquejada.
     */
    private function comprovaModificar(Tasques $tasca): void
    {
        if (! (Auth::user()->esAdmin($tasca->projecte_id) || $tasca->users_id == Auth::id())) {
            abort(403);
        }

        if ($tasca->estat->bloqueja) {
            abort(422, 'Una tasca feta ja no es pot canviar.');
        }
    }

    /**
     * Qualsevol membre s'assigna les tasques a ell mateix; l'administrador les assigna a qualsevol membre.
     */
    private function responsableValid(int $projecteId, ?int $triat): int
    {
        if ($triat === null || $triat == Auth::id()) {
            return Auth::id();
        }

        $esMembre = Projecte_Usuari::where('projecte_id', $projecteId)
            ->where('users_id', $triat)
            ->exists();

        if (! Auth::user()->esAdmin($projecteId) || ! $esMembre) {
            abort(422, "Només l'administrador pot assignar la tasca a un altre membre del projecte.");
        }

        return $triat;
    }

    /**
     * L'estat bloquejat és 100, el primer és 0 i els del mig 50.
     */
    private function progresPerEstat(int $estatId): int
    {
        $estat = Estats::find($estatId);

        if ($estat->bloqueja) {
            return 100;
        }

        if ($estatId == Estats::min('id')) {
            return 0;
        }

        return 50;
    }

    private function resposta(Tasques $tasca, int $codi = 200): JsonResponse
    {
        $tasca->load(['estat', 'usuari', 'tipus']);
        $esAdmin = Auth::user()->esAdmin($tasca->projecte_id);

        return response()->json(['data' => $this->tascaAArray($tasca, $esAdmin)], $codi);
    }

    /**
     * Les dades d'una tasca tal com les rep el JavaScript.
     *
     * @return array<string, mixed>
     */
    private function tascaAArray(Tasques $tasca, bool $esAdmin): array
    {
        $data = '';
        $dataText = 'Sense data';

        if ($tasca->data_finalitzacio) {
            $data = $tasca->data_finalitzacio->format('Y-m-d');
            $dataText = $tasca->data_finalitzacio->format('d/m/Y');
        }

        $tipusNom = 'Sense tipus';
        $tipusColor = '#6b7280';

        if ($tasca->tipus) {
            $tipusNom = $tasca->tipus->nom;
            $tipusColor = $tasca->tipus->color;
        }

        $comentaris = '';

        if ($tasca->comentaris) {
            $comentaris = $tasca->comentaris;
        }

        return [
            'id' => $tasca->id,
            'projecte_id' => $tasca->projecte_id,
            'nom' => $tasca->nom,
            'comentaris' => $comentaris,
            'data' => $data,
            'data_text' => $dataText,
            'estats_id' => $tasca->estats_id,
            'estat_nom' => $tasca->estat->nom,
            'bloquejada' => (bool) $tasca->estat->bloqueja,
            'progres' => $tasca->progres,
            'tipus_id' => $tasca->tipus_id,
            'tipus_nom' => $tipusNom,
            'tipus_color' => $tipusColor,
            'users_id' => $tasca->users_id,
            'responsable' => $tasca->usuari->email,
            'pot' => $esAdmin || $tasca->users_id == Auth::id(),
        ];
    }
}
