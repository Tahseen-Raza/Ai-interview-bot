<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminUserController extends Controller
{
    public function index()
    {
        $admins = User::where('role', 'admin')->orderByDesc('id')->paginate(20);
        return view('admin.admins.index', compact('admins'));
    }

    public function create()
    {
        return view('admin.admins.form', ['user' => new User()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'     => ['required','string','max:255'],
            'email'    => ['required','email','max:255','unique:users,email'],
            'password' => ['required','string','min:8','confirmed'],
        ]);

        User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => Hash::make($data['password']),
            'role'     => 'admin',
        ]);

        return redirect()->route('admin.admins.index')->with('ok', 'Admin created successfully.');
    }

    public function edit(User $admin)
    {
        abort_unless($admin->role === 'admin', 404);
        return view('admin.admins.form', ['user' => $admin]);
    }

    public function update(Request $request, User $admin)
    {
        abort_unless($admin->role === 'admin', 404);

        $data = $request->validate([
            'name'     => ['required','string','max:255'],
            'email'    => ['required','email','max:255','unique:users,email,'.$admin->id],
            'password' => ['nullable','string','min:8','confirmed'],
        ]);

        $admin->name  = $data['name'];
        $admin->email = $data['email'];

        if (!empty($data['password'])) {
            $admin->password = Hash::make($data['password']);
        }

        $admin->save();

        return redirect()->route('admin.admins.index')->with('ok', 'Admin updated.');
    }

    public function destroy(User $admin)
    {
        abort_unless($admin->role === 'admin', 404);

        // 1) Self delete block
        if ($admin->id === auth()->id()) {
            return back()->with('err', "You can't delete yourself.");
        }

        // 2) Don't delete last remaining admin
        $adminsCount = User::where('role','admin')->count();
        if ($adminsCount <= 1) {
            return back()->with('err', "You can't delete the last admin.");
        }

        $admin->delete();

        return back()->with('ok', 'Admin deleted.');
    }
}
