@extends('layout.app')

@section('content')

<div class="space-y-6, p-6">

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-800">
            Edit Siswa
        </h1>
        <p class="text-gray-500">
            Perbarui informasi siswa.
        </p>
    </div>

    <div class="rounded-2xl bg-white shadow-sm border border-gray-100 card">

        <form action="{{ route('students.update', $student->id) }}" method="POST" enctype="multipart/form-data">

            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 gap-6 p-8 md:grid-cols-2">

                {{-- Nama --}}
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">
                        Nama Siswa
                    </label>

                    <input
                        type="text"
                        name="name"
                        value="{{ old('name', $student->name) }}"
                        class="w-full rounded-xl border border-gray-300 px-4 py-3 focus:border-indigo-500 focus:ring-indigo-500 form-control">

                    @error('name')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Nis --}}
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">
                        Nis
                    </label>

                    <input
                        type="text"
                        name="nis"
                        value="{{ old('nis', $student->nis) }}"
                        class="w-full rounded-xl border border-gray-300 px-4 py-3 focus:border-indigo-500 focus:ring-indigo-500 form-control">

                    @error('nis')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Nisn --}}
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">
                        Nisn
                    </label>

                    <input
                        type="text"
                        name="nisn"
                        value="{{ old('nisn', $student->nisn) }}"
                        class="w-full rounded-xl border border-gray-300 px-4 py-3 focus:border-indigo-500 focus:ring-indigo-500 form-control">

                    @error('nisn')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Tanggal Lahir --}}
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">
                        Tanggal Lahir
                    </label>

                    <input
                        type="date"
                        name="tanggal_lahir"
                        value="{{ old('tanggal_lahir', $student->tanggal_lahir) }}"
                        class="w-full rounded-xl border border-gray-300 px-4 py-3 focus:border-indigo-500 focus:ring-indigo-500 form-control">

                    @error('tanggal_lahir')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Gender --}}
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">
                        Jenis Kelamin <span class="text-red-500">*</span>
                    </label>

                    <select
                        name="gender"
                        class="w-full rounded-xl border border-gray-300 px-4 py-3 focus:border-indigo-500 focus:ring-indigo-500 form-select"
                    >
                        <option value="">Pilih jenis kelamin</option>

                        <option value="l" {{ old('gender', $student->gender) == 'l' ? 'selected' : '' }}>
                            Laki-laki
                        </option>

                        <option value="p" {{ old('gender', $student->gender) == 'p' ? 'selected' : '' }}>
                            Perempuan
                        </option>
                    </select>

                    @error('gender')
                        <p class="mt-1 text-sm text-red-500">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                {{-- Alamat --}}
                <div class="md:col-span-2">
                    <label class="mb-2 block text-sm font-medium text-gray-700">
                        Alamat
                    </label>

                    <input
                        type="text"
                        name="alamat"
                        value="{{ old('alamat', $student->alamat) }}"
                        class="w-full rounded-xl border border-gray-300 px-4 py-3 focus:border-indigo-500 focus:ring-indigo-500 form-control">

                    @error('alamat')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- No Hp --}}
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">
                        Nomor HP
                    </label>

                    <input
                        type="text"
                        name="no_hp"
                        value="{{ old('no_hp', $student->no_hp) }}"
                        class="w-full rounded-xl border border-gray-300 px-4 py-3 focus:border-indigo-500 focus:ring-indigo-500 form-control">

                    @error('no_hp')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Email --}}
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">
                        Email
                    </label>

                    <input
                        type="email"
                        name="email"
                        value="{{ old('email', $student->email) }}"
                        class="w-full rounded-xl border border-gray-300 px-4 py-3 focus:border-indigo-500 focus:ring-indigo-500 form-control">

                    @error('email')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

            </div>

            <div class="flex justify-end gap-3 border-t border-gray-100 px-8 py-5">

                <a href="{{ route('students.index') }}"
                    class="rounded-xl border border-gray-300 px-5 py-2.5 hover:bg-gray-100">
                    Batal
                </a>

                <button
                    type="submit"
                    class="rounded-xl bg-indigo-600 px-5 py-2.5 text-white hover:bg-indigo-700 btn btn-primary">
                    Simpan
                </button>

            </div>

        </form>

    </div>

</div>

@endsection