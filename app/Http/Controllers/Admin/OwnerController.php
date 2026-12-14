<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class OwnerController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | List Owners
    |--------------------------------------------------------------------------
    */
    public function index()
    {
        $owners = DB::table('users')
            ->leftJoin('parking_space_owners', 'users.id', '=', 'parking_space_owners.user_id')
            ->where('users.role', 'owner')
            ->select('users.*', 'parking_space_owners.contact', 'parking_space_owners.address')
            ->get();

        return view('admin.owners.index', compact('owners'));
    }

    /*
    |--------------------------------------------------------------------------
    | Create Owner
    |--------------------------------------------------------------------------
    */
    public function create()
    {
        return view('admin.owners.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:6',
            'contact' => 'required',
        ]);

        DB::transaction(function () use ($request) {
            // Create owner user
            $userId = DB::table('users')->insertGetId([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => 'owner',
                'status' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Owner profile
            DB::table('parking_space_owners')->insert([
                'user_id' => $userId,
                'contact' => $request->contact,
                'address' => $request->address,
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return redirect('/admin/owners')
            ->with('success', 'Owner created successfully');
    }

    /*
    |--------------------------------------------------------------------------
    | Edit Owner
    |--------------------------------------------------------------------------
    */
    public function edit($id)
    {
        $owner = DB::table('users')
            ->where('id', $id)
            ->where('role', 'owner')
            ->first();

        if (!$owner) {
            abort(404, 'Owner not found.');
        }

        return view('admin.owners.edit', compact('owner'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required',
            'email' => 'required|email|unique:users,email,' . $id,
            'status' => 'required|boolean'
        ]);

        DB::table('users')->where('id', $id)->update([
            'name' => $request->name,
            'email' => $request->email,
            'status' => (bool) $request->status,
            'updated_at' => now()
        ]);

        return redirect('/admin/owners')
            ->with('success', 'Owner updated successfully');
    }
}
