@extends('layout.app')

@section('content')
<div class="space-y-6 p-6">

    {{-- Header --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between p-6">

        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                Mapel Management
            </h1>

            <p class="text-sm text-gray-500">
                Kelola seluruh mata pelajaran sekolah.
            </p>
        </div>

        <a href="{{ route('mapels.create') }}"
            class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-5 py-3 text-sm font-medium text-white shadow-lg shadow-indigo-200 transition hover:bg-indigo-700 btn btn-primary">

            <span>+</span>
            Tambah Mapel

        </a>

    </div>

    {{-- Card --}}
    <div class="overflow-hidden rounded-2xl bg-white shadow-sm border border-gray-100 card">

        {{-- Search --}}
        <div class="border-b border-gray-100 p-5">

            <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">

                <div class="relative w-full md:w-80">

                    <input
                        type="text"
                        placeholder="Cari mata pelajaran..."
                        class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm focus:border-indigo-500 focus:bg-white focus:outline-none form-control">

                </div>

                <div class="text-sm text-gray-500">

                    Total Mata Pelajaran :

                    <span class="font-semibold text-gray-700">
                        {{ $mapels->total() }}
                    </span>

                </div>

            </div>

        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">

            <table class="min-w-full table table-vcenter card-table">

                <thead>

                    <tr class="bg-gray-50">

                        <th class="px-6 py-4 text-left text-xs font-semibold uppercase text-gray-500">
                            #
                        </th>

                        <th class="px-6 py-4 text-left text-xs font-semibold uppercase text-gray-500">
                            Nama 
                        </th>

                        <th class="px-6 py-4 text-left text-xs font-semibold uppercase text-gray-500">
                            Kode
                        </th>

                        <th class="px-6 py-4 text-center text-xs font-semibold uppercase text-gray-500">
                            Aksi
                        </th>

                    </tr>

                </thead>

                <tbody>

                    @forelse($mapels as $index => $mapel)

                        <tr class="border-t border-gray-100 hover:bg-indigo-50/40 transition">

                            <td class="px-6 py-5 text-sm text-gray-600">
                                {{ $mapels->firstItem() + $index }}
                            </td>

                            <td class="px-6 py-5 text-sm text-gray-700">
                                {{ $mapel->name }}
                            </td>

                            <td class="px-6 py-5 text-sm text-gray-700">
                                {{ $mapel->kode_mapel }}
                            </td>

                            <td class="px-6 py-5">

                                <div class="flex justify-center gap-2">

                                    <a
                                        href="{{ route('mapels.edit',$mapel->id) }}"
                                        class="rounded-lg bg-blue-50 px-4 py-2 text-sm font-medium text-blue-600 hover:bg-blue-100 btn btn-outline-primary btn-sm">

                                        Edit

                                    </a>

                                    <form
                                        action="{{ route('mapels.destroy',$mapel->id) }}"
                                        method="POST">

                                        @csrf
                                        @method('DELETE')

                                        <button
                                            onclick="return confirm('Yakin ingin menghapus mata pelajaran ini?')"
                                            class="rounded-lg bg-red-50 px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-100 btn btn-outline-danger btn-sm">

                                            Hapus

                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="7" class="py-20 text-center">

                                <div class="space-y-2">

                                    <div class="text-lg font-medium text-gray-500">
                                        Tidak ada data mata pelajaran
                                    </div>

                                    <div class="text-sm text-gray-400">
                                        Belum ada mata pelajaran yang terdaftar.
                                    </div>

                                </div>

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        {{-- Pagination --}}
        <div class="border-t border-gray-100 px-6 py-4">
            {{ $mapels->links() }}
        </div>

    </div>

</div>
@endsection