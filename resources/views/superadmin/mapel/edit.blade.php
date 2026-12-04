@extends('layout.app')

@section('content')

<div class="max-w-5xl mx-auto py-8">

    <div class="bg-white rounded-xl shadow card">

        <div class="border-b px-6 py-4">
            <h1 class="text-2xl font-bold text-gray-800">
                Edit Mata Pelajaran
            </h1>
            <p class="text-gray-500 text-sm mt-1">
                Edit mata pelajaran yang sudah ada.
            </p>
        </div>

        <form action="{{ route('mapels.update', $mapel->id) }}" method="POST">

            @csrf
            @method('PUT')

            <div class="p-6 space-y-6">

                {{-- Nama Mapel --}}
                <div>
                    <label class="block font-medium mb-2">
                        Nama Mata Pelajaran
                    </label>

                    <input
                        type="text"
                        name="name"
                        value="{{ old('name', $mapel->name) }}"
                        class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:ring focus:ring-blue-200 form-control">

                    @error('name')
                        <small class="text-red-500">{{ $message }}</small>
                    @enderror
                </div>

                {{-- Kode Mapel --}}
                <div>
                    <label class="block font-medium mb-2">
                        Kede Mata Pelajaran
                    </label>

                    <input
                        type="text"
                        name="kode_mapel"
                        value="{{ old('kode_mapel', $mapel->kode_mapel) }}"
                        class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:ring focus:ring-blue-200 form-control">

                    @error('kode_mapel')
                        <small class="text-red-500">{{ $message }}</small>
                    @enderror
                </div>

            </div>

            <div class="border-t px-6 py-4 flex justify-end gap-3">

                <a href="{{ route('mapels.index') }}"
                    class="px-5 py-2 rounded-lg bg-gray-200 hover:bg-gray-300">

                    Batal

                </a>

                <button
                    type="submit"
                    class="px-5 py-2 rounded-lg bg-blue-600 text-white hover:bg-blue-700 btn btn-primary">

                    Simpan

                </button>

            </div>

        </form>

    </div>

</div>

@endsection