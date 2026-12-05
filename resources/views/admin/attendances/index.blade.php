@extends('layout.app')

@section('title', 'Attendance - ' . config('app.name'))

@section('content')
    <div class="page-header d-print-none mb-4">
        <div class="row align-items-center">
            <div>
                <h2 class="page-title">Data Presensi</h2>
                <div class="text-secondary">Kelola seluruh data kehadiran siswa.</div>
            </div>
            <div class="col-auto ms-auto d-print-none">
                <a href="{{ route('attendances.create') }}" class="btn btn-primary">
                    <i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Tambah Presensi
                </a>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success" role="alert">{{ session('success') }}</div>
    @endif

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Riwayat Presensi</h3>
            <div class="card-actions text-secondary">
                Total: <span class="fw-semibold text-body">{{ $attendances->total() }}</span>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Siswa</th>
                        <th>Rombel</th>
                        <th>Tanggal</th>
                        <th>Jam</th>
                        <th>Status</th>
                        <th>Lampiran</th>
                        <th class="w-1">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($attendances as $attendance)
                        <tr>
                            <td class="text-secondary">{{ $attendances->firstItem() + $loop->index }}</td>
                            <td class="fw-semibold">{{ $attendance->student->name ?? '-' }}</td>
                            <td>{{ $attendance->rombel->name ?? '-' }}</td>
                            <td>{{ \Carbon\Carbon::parse($attendance->tanggal)->format('d/m/Y') }}</td>
                            <td>{{ $attendance->jam }}</td>
                            <td>
                                @php
                                    $statusBadge = match ($attendance->status) {
                                        'hadir' => 'bg-green-lt',
                                        'izin' => 'bg-yellow-lt',
                                        'sakit' => 'bg-blue-lt',
                                        default => 'bg-red-lt',
                                    };
                                @endphp
                                <span class="badge {{ $statusBadge }}">{{ ucfirst($attendance->status) }}</span>
                            </td>
                            <td>
                                @if($attendance->lampiran)
                                    <a href="{{ asset('storage/' . $attendance->lampiran) }}" target="_blank" rel="noopener">
                                        Lihat
                                    </a>
                                @else
                                    <span class="text-secondary">Tidak ada</span>
                                @endif
                            </td>
                            <td>
                                <div class="btn-list flex-nowrap">
                                    <a href="{{ route('attendances.edit', $attendance) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                    <form
                                        action="{{ route('attendances.destroy', $attendance) }}"
                                        method="POST"
                                        onsubmit="return confirm('Yakin ingin menghapus data presensi ini?')"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-5 text-center text-secondary">Belum ada data presensi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex justify-content-center">
            {{ $attendances->links() }}
        </div>
    </div>
@endsection
