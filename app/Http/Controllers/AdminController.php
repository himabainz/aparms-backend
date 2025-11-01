<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * @OA\Tag(
 *     name="Admin",
 *     description="Admin management"
 * )
 */
class AdminController extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/admins",
     *     tags={"Admin"},
     *     summary="Create a new admin",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"code","password","email"},
     *             @OA\Property(property="code", type="string", example="admin"),
     *             @OA\Property(property="password", type="string", example="000000"),
     *             @OA\Property(property="email", type="string", example="ibrahimhaytham235@gmail.com")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Admin created successfully"
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Invalid input"
     *     )
     * )
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email|unique:admins,email',
            'password' => 'required|string|min:6',
            'code' => 'required|string',
        ]);
        $admin = Admin::create([
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'code' => $validated['code'],
        ]);
        return response()->json($admin, 201);
    }

    /**
     * @OA\Put(
     *     path="/api/admins/{id}",
     *     tags={"Admin"},
     *     summary="Update an admin",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="code", type="string", example="admin"),
     *             @OA\Property(property="password", type="string", example="000000"),
     *             @OA\Property(property="email", type="string", example="ibrahimhaytham235@gmail.com")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Admin updated successfully"
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Admin not found"
     *     )
     * )
     */
    public function update(Request $request, $id)
    {
        $admin = Admin::find($id);
        if (!$admin) {
            return response()->json(['message' => 'Admin not found'], 404);
        }
        $data = $request->only(['email', 'password', 'code']);
        if (isset($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }
        $admin->update($data);
        return response()->json($admin);
    }

    /**
     * @OA\Delete(
     *     path="/api/admins/{id}",
     *     tags={"Admin"},
     *     summary="Delete an admin",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Admin deleted successfully"
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Admin not found"
     *     )
     * )
     */
    public function destroy($id)
    {
        $admin = Admin::find($id);
        if (!$admin) {
            return response()->json(['message' => 'Admin not found'], 404);
        }
        $admin->delete();
        return response()->json(['message' => 'Admin deleted successfully']);
    }
}
