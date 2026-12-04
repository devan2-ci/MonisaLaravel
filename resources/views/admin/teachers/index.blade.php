@extends('layout.app')

@section('title', 'Teachers - ' . config('app.name'))

@section('content')
    <div class="page-header d-print-none mb-4">
        <div class="row align-items-center">
            <div>
                <h2 class="page-title">Teacher Management</h2>
                <div class="text-secondary">Kelola seluruh guru di sekolah</div>
            </div>
            <div class="col-auto ms-auto d-print-none">
                <a href="{{ route('teachers.create') }}" class="btn btn-primary">
                    <i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Tambah Guru
                </a>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="border-b border-gray-100 p-5">
            <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <form action="{{ route('teachers.index') }}" method="GET" class="gallery-search-form relative w-full md:w-80" role="search">
                    <label for="teacher-search" class="visually-hidden">Cari guru</label>
                    <input
                        id="teacher-search"
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari guru..."
                        class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm focus:border-indigo-500 focus:bg-white focus:outline-none form-control"
                    >
                </form>
                <div class="text-sm text-gray-500">
                    Total Guru:
                    <span class="font-semibold text-gray-700">{{ $teachers->total() }}</span>
                </div>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nama</th>
                        <th>Mata Pelajaran</th>
                        <th>Email</th>
                        <th>NIP</th>
                        <th>NUPTK</th>
                        <th>Gender</th>
                        <th class="w-1">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($teachers as $index => $teacher)
                        <tr>
                            <td class="text-secondary">{{ $teachers->firstItem() + $index }}</td>
                            <td class="fw-semibold">{{ ucfirst($teacher->name) }}</td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    @forelse($teacher->schoolMapels as $schoolMapel)
                                        <span class="badge bg-blue-lt">{{ $schoolMapel->masterMapel->name ?? '-' }}</span>
                                    @empty
                                        <span class="text-secondary">Belum ada mata pelajaran</span>
                                    @endforelse
                                </div>
                            </td>
                            <td>{{ $teacher->user->email ?? $teacher->email ?? '-' }}</td>
                            <td>{{ $teacher->nip }}</td>
                            <td>{{ $teacher->nuptk }}</td>
                            <td><span class="badge bg-secondary-lt">{{ ucfirst($teacher->gender) }}</span></td>
                            <td>
                                <div class="btn-list flex-nowrap">
                                    <a href="{{ route('teachers.edit', $teacher->id) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                    <form action="{{ route('teachers.destroy', $teacher->id) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            onclick="return confirm('Yakin ingin menghapus guru ini?')"
                                            class="btn btn-sm btn-outline-danger"
                                        >
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-5 text-center text-secondary">Belum ada guru yang dibuat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex justify-content-center">
            {{ $teachers->links() }}
        </div>
    </div>
@endsection
