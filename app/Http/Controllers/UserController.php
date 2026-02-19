<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Hash;

class UserController extends Controller
{
    public function index()
    {
        $columns = [
            ['data' => 'id', 'title' => 'ID'],
            ['data' => 'name', 'title' => 'Nombre'],
            ['data' => 'email', 'title' => 'Email'],
            ['data' => 'actions', 'title' => 'Acciones', 'orderable' => false, 'searchable' => false],
        ];

        return view('users.index', compact('columns'));
    }

    // AJAX endpoint para datatable
    public function data(Request $request)
    {
        $query = User::query();

        // simple search via filters.q if provided
        $filters = $request->input('filters', []);
        if (!empty($filters['q'])) {
            $q = $filters['q'];
            $query->where(function($qq) use ($q) {
                $qq->where('name', 'like', "%{$q}%")
                   ->orWhere('email', 'like', "%{$q}%");
            });
        }

        $users = $query->get();

        $data = $users->map(function($u) {
            return [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'actions' => '<button type="button" class="edit-user px-2 py-1 bg-yellow-500 text-white rounded mr-2" data-id="'. $u->id .'" title="Editar" aria-label="Editar"><i class="fas fa-user-edit"></i></button>' .
                             '<button type="button" class="delete-user px-2 py-1 bg-red-600 text-white rounded" data-id="'. $u->id .'" title="Eliminar" aria-label="Eliminar"><i class="fas fa-trash"></i></button>',
            ];
        })->values();

        $columns = [
            ['data' => 'id', 'title' => 'ID'],
            ['data' => 'name', 'title' => 'Nombre'],
            ['data' => 'email', 'title' => 'Email'],
            ['data' => 'actions', 'title' => 'Acciones', 'orderable' => false, 'searchable' => false],
        ];

        return response()->json(['columns' => $columns, 'data' => $data]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email:dns|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => bcrypt($data['password']),
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'user_id' => $user->id]);
        }

        return redirect()->route('users.index');
    }

    public function edit(User $user)
    {
        if (request()->wantsJson() || request()->ajax()) {
            return response()->json([
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ]);
        }
        return view('users.edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email:dns|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:8|confirmed',
        ]);

        $user->name = $data['name'];
        $user->email = $data['email'];
        if (!empty($data['password'])) {
            $user->password = bcrypt($data['password']);
        }
        $user->save();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'user_id' => $user->id]);
        }

        return redirect()->route('users.index');
    }

    public function destroy(User $user)
    {
        $user->delete();
        if (request()->wantsJson() || request()->ajax()) {
            return response()->json(['success' => true]);
        }
        return redirect()->route('users.index');
    }
}
