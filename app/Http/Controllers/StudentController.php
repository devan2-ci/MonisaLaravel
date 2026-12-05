<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class StudentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $admin = Auth::user()->admin;

        if (!$admin || !$admin->school) {
            abort(404, 'Sekolah belum terhubung dengan akun admin.');
        }

        $school = $admin->school;

        $search = trim((string) $request->input('search', ''));

        $query = Student::with('user')->where('school_id', $school->id);

        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $term = "%{$search}%";

                $query->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('nis', 'like', $term)
                    ->orWhere('nisn', 'like', $term)
                    ->orWhere('gender', 'like', $term)
                    ->orWhere('no_hp', 'like', $term)
                    ->orWhereHas('user', fn ($user) => $user->where('email', 'like', $term));
            });
        }

        $students = $query->latest()->paginate(10)->withQueryString();

        return view('admin.students.index', compact('students', 'school', 'search'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $admin = Auth::user()->admin;

        if (!$admin || !$admin->school) {
            abort(404, 'Sekolah belum terhubung dengan akun admin.');
        }

        $school = $admin->school;

        return view('admin.students.create', compact('school'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $admin = Auth::user()->admin;

        if (!$admin || !$admin->school) {
            abort(404, 'Sekolah belum terhubung dengan akun admin.');
        }

        $school = $admin->school;

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'nis' => 'required|string|max:255|unique:students,nis',
            'nisn' => 'required|string|max:255|unique:students,nisn',
            'email' => 'required|string|max:255|unique:students,email',
            'gender' => 'required|in:l,p',
            'tanggal_lahir' => 'nullable|date',
            'alamat' => 'nullable|string|max:255',
            'no_hp' => 'nullable|string|max:20|unique:students,no_hp'
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'username' => $validated['nisn'],
            'gender' => $validated['gender'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['nisn']),
            'phone' => $validated['no_hp'],
        ]);

        $user->assignRole('student');

        Student::create([
            'name' => $validated['name'],
            'nis' => $validated['nis'],
            'nisn' => $validated['nisn'],
            'email' => $validated['email'],
            'gender' => $validated['gender'],
            'school_id' => $school->id,
            'user_id' => $user->id,
            'tanggal_lahir' => $validated['tanggal_lahir'],
            'alamat' => $validated['alamat'],
            'no_hp' => $validated['no_hp'],
        ]);

        return redirect()->route('students.index')->with('success', 'Siswa berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Student $student)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Student $student)
    {
        $admin = Auth::user()->admin;

        if (!$admin || !$admin->school) {
            abort(404, 'Sekolah belum terhubung dengan akun admin.');
        }

        $school = $admin->school;

        if ($student->school_id !== $school->id) {
            abort(403, 'Anda tidak memiliki izin untuk mengedit siswa ini.');
        }

        return view('admin.students.edit', compact('student', 'school'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Student $student)
    {
        $admin = Auth::user()->admin;

        if (!$admin || !$admin->school) {
            abort(404, 'Sekolah belum terhubung dengan akun admin.');
        }

        $school = $admin->school;

        if ($student->school_id !== $school->id) {
            abort(403, 'Anda tidak memiliki izin untuk mengedit siswa ini.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'nis' => 'required|string|max:255|unique:students,nis,' . $student->id,
            'nisn' => 'required|string|max:255|unique:students,nisn,' . $student->id,
            'email' => 'required|string|max:255|unique:students,email,' . $student->id,
            'gender' => 'required|in:l,p',
            'tanggal_lahir' => 'nullable|date',
            'alamat' => 'nullable|string',
            'no_hp' => 'nullable|string|max:20|unique:students,no_hp,' . $student->id,
        ]);

        $user = $student->user;
        $user->update([
            'name' => $validated['name'],
            'gender' => $validated['gender'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['nisn']),
            'phone' => $validated['no_hp'],
        ]);

        $student->update($validated);

        return redirect()->route('students.index')->with('success', 'Siswa berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Student $student)
    {
        $student->user->delete();
        $student->delete();

        return redirect()->route('students.index')->with('success', 'Siswa berhasil dihapus.');
    }
}
