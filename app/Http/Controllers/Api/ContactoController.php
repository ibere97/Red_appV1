<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\ContactosConnection;
use App\Http\Resources\ContactoResource;
use App\Models\Contacto;

class ContactoController extends Controller
{
    public function index() {
        $contactos = \App\Models\User::with('images')->get()->map(function ($user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'phone' => $user->phone,
                'email' => $user->email,
                'foto' => $user->images->first()?->url,

                'fotos' => $user->images
                ->pluck('url')
                ->values(),
            ];
        });
        return response()->json($contactos, 200);
    }

    public function store(Request $request) {
        $validated = $request->validate([
            'name'  => 'required|string|max:255',
            'phone' => 'required|string|max:20',    
            'email' => 'nullable|email|max:255',   
            'foto'  => 'nullable|string', 

            'fotos' => 'nullable|array|max:4',
            'fotos.*' => 'string',        
        ]);
        
        // 1 y 2. Guardar el registro usando User
        $user = \App\Models\User::create([
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?? null,
            'password' => bcrypt('secret123'),
        ]);

        // Guardar varias imágenes (máximo 4)
if (!empty($validated['fotos'])) {

    foreach ($validated['fotos'] as $foto) {
        $user->images()->create([
            'url' => $foto
        ]);
    }

}
// Compatibilidad con la app actual (una sola imagen)
elseif (!empty($validated['foto'])) {

    $user->images()->create([
        'url' => $validated['foto']
    ]);

}
        
        // 5. Retornar el JSON compatible
        $user->load('images');

        return response()->json([
        'id' => $user->id,
        'name' => $user->name,
        'phone' => $user->phone,
        'email' => $user->email,
        'foto' => $user->images->first()?->url,
        'fotos' => $user->images->pluck('url')->values(),
    ], 201);
    }

    public function show($id) {
        $user = \App\Models\User::with('images')->find($id);
        if (!$user) return response()->json(['message' => 'No encontrado'], 404);
        
        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'phone' => $user->phone,
            'email' => $user->email,
            'foto' => $user->images->first()?->url,

            'fotos' => $user->images
            ->pluck('url')
            ->values(),
        ], 200);
    }

    public function update(Request $request, $id) {
        $user = \App\Models\User::with('images')->find($id);
        if (!$user) return response()->json(['message' => 'No encontrado'], 404);
        
        $validated = $request->validate([
            'name'  => 'sometimes|required|string|max:255',
            'phone' => 'sometimes|required|string|max:20', 
            'email' => 'nullable|email|max:255',

            'foto'  => 'nullable|string',  

            'fotos' => 'nullable|array|max:4',
            'fotos.*' => 'string',        
        ]);
        
        $userData = collect($validated)->except(['foto', 'fotos'])->toArray();
        if (!empty($userData)) {
            $user->update($userData);
        }

        if (array_key_exists('fotos', $validated)) {

    // Eliminar todas las imágenes actuales
    $user->images()->delete();

    // Guardar las nuevas imágenes
    foreach ($validated['fotos'] as $foto) {
        $user->images()->create([
            'url' => $foto
        ]);
    }

} elseif (array_key_exists('foto', $validated)) {

    // Compatibilidad con la app actual

    if (empty($validated['foto'])) {

        $user->images()->delete();

    } else {

        if ($user->images()->exists()) {

            $user->images()->first()->update([
                'url' => $validated['foto']
            ]);

        } else {

            $user->images()->create([
                'url' => $validated['foto']
            ]);

        }

    }

}
        
        $user->load('images'); // Recargar relación actualizada
        
        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'phone' => $user->phone,
            'email' => $user->email,
            'foto' => $user->images->first()?->url,
            'fotos' => $user->images->pluck('url')->values(),
        ], 200);
    }

    public function destroy($id)
    {
    $user = \App\Models\User::with('images')->find($id);

    if (!$user) {
        return response()->json(['message' => 'No encontrado'], 404);
    }

    // Eliminar todas las imágenes del contacto
    $user->images()->delete();

    // Eliminar el contacto
    $user->delete();

    return response()->json([
        'message' => 'Eliminado correctamente'
    ], 200);
    }
}