@extends('layout.app')

@section('title', 'Students - ' . config('app.name'))

@section('content')
    <div class="page-header d-print-none mb-4">
        <div class="row align-items-center">
            <div>
                <h2 class="page-title">Student Management</h2>
                <div class="text-secondary">Kelola seluruh siswa di sekolah</div>
            </div>
            <div class="col-auto ms-auto d-print-none">
                <a href="{{ route('students.create') }}" class="btn btn-primary">
                    <i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Tambah Siswa
                </a>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible" role="alert">
            <div>{{ session('success') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="card">
        <div class="border-b border-gray-100 p-5">
            <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <form action="{{ route('students.index') }}" method="GET" class="gallery-search-form relative w-full md:w-80" role="search">
                    <label for="student-search" class="visually-hidden">Cari siswa</label>
                    <input
                        id="student-search"
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari siswa..."
                        class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm focus:border-indigo-500 focus:bg-white focus:outline-none form-control"
                    >
                </form>
                <div class="text-sm text-gray-500">
                    Total Siswa:
                    <span class="font-semibold text-gray-700">{{ $students->total() }}</span>
                </div>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>NIS</th>
                        <th>NISN</th>
                        <th>Gender</th>
                        <th class="w-1">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($students as $index => $student)
                        <tr>
                            <td class="text-secondary">{{ $students->firstItem() + $index }}</td>
                            <td class="fw-semibold">{{ ucfirst($student->name) }}</td>
                            <td>{{ $student->user->email ?? $student->email }}</td>
                            <td>{{ $student->nis }}</td>
                            <td>{{ $student->nisn }}</td>
                            <td>
                                <span class="badge bg-blue-lt">{{ ucfirst($student->gender) }}</span>
                            </td>
                            <td>
                                <div class="btn-list flex-nowrap">
                                    <a href="{{ route('students.edit', $student->id) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                    <form action="{{ route('students.destroy', $student->id) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" onclick="return confirm('Yakin ingin menghapus siswa ini?')" class="btn btn-sm btn-outline-danger">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-5 text-center text-secondary">
                                Belum ada siswa yang dibuat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex justify-content-center">
            {{ $students->links() }}
        </div>
    </div>
@endsection