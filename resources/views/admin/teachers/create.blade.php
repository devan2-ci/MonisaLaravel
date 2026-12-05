@extends('layout.app')

@section('content')

<div class="teacher-create mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">

    {{-- ========================================================= --}}
    {{-- ERROR VALIDATION --}}
    {{-- ========================================================= --}}

    @if ($errors->any())

        <div class="mb-7 rounded-2xl border border-red-200 bg-red-50 p-5 alert alert-danger">

            <div class="flex items-start gap-3">

                <div class="text-xl text-red-600">
                    ⚠
                </div>

                <div>

                    <h3 class="font-semibold text-red-700">
                        Data belum dapat disimpan
                    </h3>

                    <ul class="mt-2 list-disc pl-5 text-sm text-red-600">

                        @foreach ($errors->all() as $error)

                            <li>
                                {{ $error }}
                            </li>

                        @endforeach

                    </ul>

                </div>

            </div>

        </div>

    @endif


    {{-- ========================================================= --}}
    {{-- SUCCESS MESSAGE --}}
    {{-- ========================================================= --}}

    @if (session('success'))

        <div class="mb-7 rounded-2xl border border-green-200 bg-green-50 p-5 alert alert-success">

            <p class="text-sm font-medium text-green-700">
                {{ session('success') }}
            </p>

        </div>

    @endif


    {{-- ========================================================= --}}
    {{-- ERROR MESSAGE --}}
    {{-- ========================================================= --}}

    @if (session('error'))

        <div class="mb-7 rounded-2xl border border-red-200 bg-red-50 p-5 alert alert-danger">

            <p class="text-sm font-medium text-red-700">
                {{ session('error') }}
            </p>

        </div>

    @endif


    {{-- ========================================================= --}}
    {{-- LANGKAH 1 --}}
    {{-- ========================================================= --}}

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-800">
            Tambah Guru
        </h1>
        <p class="mt-1 text-gray-500">
            Tambahkan data guru ke dalam sistem.
        </p>
    </div>


    {{-- ========================================================= --}}
    {{-- FORM --}}
    {{-- ========================================================= --}}

    <form
        action="{{ route('teachers.create.step1.store') }}"
        method="POST"
        class="space-y-6"
    >

        @csrf


        {{-- ===================================================== --}}
        {{-- DATA GURU --}}
        {{-- ===================================================== --}}

        <div class="rounded-2xl border border-gray-100 bg-white shadow-sm card">
            <div class="border-b border-gray-100 px-8 py-5">
                <h2 class="text-lg font-semibold text-gray-800">
                    Informasi Guru
                    <span class="text-red-500">*</span>
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    Informasi dasar mengenai guru.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-6 p-8 md:grid-cols-2">


                {{-- ================================================= --}}
                {{-- NAMA --}}
                {{-- ================================================= --}}

                <div>

                    <label class="mb-2 block text-base font-semibold text-gray-900">
                        Nama Guru
                    </label>

                    <input
                        type="text"
                        name="name"
                        value="{{ old('name') }}"
                        placeholder="Masukkan nama guru"
                        required
                        class="h-[54px] w-full rounded-lg border border-gray-900 bg-white px-4 text-base text-gray-900 outline-none focus:ring-2 focus:ring-gray-200 form-control"
                    >

                    @error('name')

                        <p class="mt-1 text-sm text-red-500">
                            {{ $message }}
                        </p>

                    @enderror

                </div>


                {{-- ================================================= --}}
                {{-- NIP --}}
                {{-- ================================================= --}}

                <div>

                    <label class="mb-2 block text-base font-semibold text-gray-900">
                        NIP
                    </label>

                    <input
                        type="text"
                        name="nip"
                        value="{{ old('nip') }}"
                        placeholder="Masukkan NIP"
                        required
                        class="h-[54px] w-full rounded-lg border border-gray-900 bg-white px-4 text-base text-gray-900 outline-none focus:ring-2 focus:ring-gray-200 form-control"
                    >

                    @error('nip')

                        <p class="mt-1 text-sm text-red-500">
                            {{ $message }}
                        </p>

                    @enderror

                </div>


                {{-- ================================================= --}}
                {{-- NUPTK --}}
                {{-- ================================================= --}}

                <div>

                    <label class="mb-2 block text-base font-semibold text-gray-900">
                        NUPTK
                    </label>

                    <input
                        type="text"
                        name="nuptk"
                        value="{{ old('nuptk') }}"
                        placeholder="Masukkan NUPTK"
                        required
                        class="h-[54px] w-full rounded-lg border border-gray-900 bg-white px-4 text-base text-gray-900 outline-none focus:ring-2 focus:ring-gray-200 form-control"
                    >

                    @error('nuptk')

                        <p class="mt-1 text-sm text-red-500">
                            {{ $message }}
                        </p>

                    @enderror

                </div>


                {{-- ================================================= --}}
                {{-- JENIS KELAMIN --}}
                {{-- ================================================= --}}

                <div>

                    <label class="mb-2 block text-base font-semibold text-gray-900">
                        Jenis Kelamin
                    </label>

                    <select
                        name="gender"
                        required
                        class="h-[54px] w-full rounded-lg border border-gray-900 bg-white px-4 text-base text-gray-900 outline-none focus:ring-2 focus:ring-gray-200 form-select"
                    >

                        <option value="">
                            Select
                        </option>

                        <option
                            value="l"
                            @selected(old('gender') === 'l')
                        >
                            Laki-laki
                        </option>

                        <option
                            value="p"
                            @selected(old('gender') === 'p')
                        >
                            Perempuan
                        </option>

                    </select>

                    @error('gender')

                        <p class="mt-1 text-sm text-red-500">
                            {{ $message }}
                        </p>

                    @enderror

                </div>


                {{-- ================================================= --}}
                {{-- TANGGAL LAHIR --}}
                {{-- ================================================= --}}

                <div>

                    <label class="mb-2 block text-base font-semibold text-gray-900">
                        Tanggal Lahir
                    </label>

                    <input
                        type="date"
                        name="tanggal_lahir"
                        value="{{ old('tanggal_lahir') }}"
                        class="h-[54px] w-full rounded-lg border border-gray-900 bg-white px-4 text-base text-gray-900 outline-none focus:ring-2 focus:ring-gray-200 form-control"
                    >

                    @error('tanggal_lahir')

                        <p class="mt-1 text-sm text-red-500">
                            {{ $message }}
                        </p>

                    @enderror

                </div>


                {{-- ================================================= --}}
                {{-- ALAMAT --}}
                {{-- ================================================= --}}

                <div class="md:col-span-2">

                    <label class="mb-2 block text-base font-semibold text-gray-900">
                        Alamat
                    </label>

                    <input
                        type="text"
                        name="alamat"
                        value="{{ old('alamat') }}"
                        placeholder="Masukkan alamat"
                        class="h-[54px] w-full rounded-lg border border-gray-900 bg-white px-4 text-base text-gray-900 outline-none focus:ring-2 focus:ring-gray-200 form-control"
                    >

                    @error('alamat')

                        <p class="mt-1 text-sm text-red-500">
                            {{ $message }}
                        </p>

                    @enderror

                </div>


                {{-- ================================================= --}}
                {{-- EMAIL --}}
                {{-- ================================================= --}}

                <div>

                    <label class="mb-2 block text-base font-semibold text-gray-900">
                        E-Mail
                    </label>

                    <input
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        placeholder="Masukkan email"
                        class="h-[54px] w-full rounded-lg border border-gray-900 bg-white px-4 text-base text-gray-900 outline-none focus:ring-2 focus:ring-gray-200 form-control"
                    >

                    @error('email')

                        <p class="mt-1 text-sm text-red-500">
                            {{ $message }}
                        </p>

                    @enderror

                </div>


                {{-- ================================================= --}}
                {{-- NO HP --}}
                {{-- ================================================= --}}

                <div>

                    <label class="mb-2 block text-base font-semibold text-gray-900">
                        No. Handphone
                    </label>

                    <input
                        type="text"
                        name="no_hp"
                        value="{{ old('no_hp') }}"
                        placeholder="Masukkan nomor handphone"
                        class="h-[54px] w-full rounded-lg border border-gray-900 bg-white px-4 text-base text-gray-900 outline-none focus:ring-2 focus:ring-gray-200 form-control"
                    >

                    @error('no_hp')

                        <p class="mt-1 text-sm text-red-500">
                            {{ $message }}
                        </p>

                    @enderror

                </div>

            </div>

        </div>


        {{-- ===================================================== --}}
        {{-- MATA PELAJARAN --}}
        {{-- ===================================================== --}}

        <div class="rounded-2xl border border-gray-100 bg-white shadow-sm card">
            <div class="border-b border-gray-100 px-8 py-5">
                <h2 class="text-lg font-semibold text-gray-800">
                    Mata Pelajaran
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    Pilih mata pelajaran yang akan diajar.
                </p>
            </div>

            <div class="p-8">
                <div id="mapel-list" class="grid grid-cols-1 gap-4 md:grid-cols-2">

                {{-- ================================================= --}}
                {{-- MAPEL PERTAMA --}}
                {{-- ================================================= --}}

                <div
                    class="mapel-row grid min-w-0 grid-cols-[minmax(0,1fr)_2.75rem] items-end gap-3 rounded-xl border border-gray-100 p-4"
                >

                    <div>

                        <label class="mb-2 block text-base font-semibold text-gray-900">

                            <span class="mapel-number">
                                Mata pelajaran 1
                            </span>

                            <span class="text-red-500">
                                *
                            </span>

                        </label>


                        <select
                            name="mapel_ids[]"
                            required
                            class="mapel-select h-[54px] w-full rounded-lg border border-gray-900 bg-white px-4 text-base text-gray-900 outline-none focus:ring-2 focus:ring-gray-200 form-select"
                        >

                            <option value="">
                                Select
                            </option>


                            @foreach($schoolMapels as $schoolMapel)

                                <option
                                    value="{{ $schoolMapel->id }}"
                                    @selected(
                                        old('mapel_ids.0') == $schoolMapel->id
                                    )
                                >
                                    {{ $schoolMapel->masterMapel->name ?? '-' }}
                                </option>

                            @endforeach

                        </select>


                        @error('mapel_ids')

                            <p class="mt-1 text-sm text-red-500">
                                {{ $message }}
                            </p>

                        @enderror

                        </div>


                    {{-- DELETE --}}

                    <button
                        type="button"
                        class="delete-mapel btn btn-outline-danger flex h-[54px] w-12 items-center justify-center rounded-lg border border-gray-900 bg-white text-lg hover:bg-gray-50"
                        style="visibility: hidden;"
                        title="Hapus"
                    >
                        🗑
                    </button>

                </div>

            </div>


            {{-- ================================================= --}}
            {{-- TAMBAH MAPEL --}}
            {{-- ================================================= --}}

            <button
                type="button"
                id="add-mapel"
                class="btn btn-outline-primary mt-5 inline-flex items-center gap-2"
            >

                <span class="text-xl">
                    +
                </span>

                <span>
                    Tambah
                </span>

            </button>

        </div>

        </div>

        {{-- ===================================================== --}}
        {{-- SELANJUTNYA --}}
        {{-- ===================================================== --}}

        <div class="flex justify-end border-t border-gray-100 pt-5">

            <button
                type="submit"
                class="btn btn-primary"
            >
                Selanjutnya
            </button>

        </div>

    </form>

</div>


{{-- ============================================================= --}}
{{-- DATA MAPEL UNTUK JAVASCRIPT --}}
{{-- ============================================================= --}}

@php

    $mapelOptions = $schoolMapels
        ->map(function ($schoolMapel) {

            return [
                'id' => (int) $schoolMapel->id,

                'name' =>
                    $schoolMapel->masterMapel->name ?? '-',
            ];

        })
        ->values();

@endphp


<script>

    /*
    |--------------------------------------------------------------------------
    | DATA MAPEL
    |--------------------------------------------------------------------------
    */

    const mapelOptions =
        @json($mapelOptions);


    /*
    |--------------------------------------------------------------------------
    | ELEMENT
    |--------------------------------------------------------------------------
    */

    const mapelList =
        document.getElementById(
            'mapel-list'
        );

    const addMapelButton =
        document.getElementById(
            'add-mapel'
        );


    /*
    |--------------------------------------------------------------------------
    | BUAT OPTION MAPEL
    |--------------------------------------------------------------------------
    */

    function getMapelOptions()
    {

        let html = `

            <option value="">
                Select
            </option>

        `;


        mapelOptions.forEach(
            function(mapel)
            {

                html += `

                    <option value="${mapel.id}">
                        ${mapel.name}
                    </option>

                `;

            }
        );


        return html;

    }


    /*
    |--------------------------------------------------------------------------
    | UPDATE NOMOR MAPEL
    |--------------------------------------------------------------------------
    */

    function updateMapelNumbers()
    {

        const rows =
            mapelList.querySelectorAll(
                '.mapel-row'
            );


        rows.forEach(
            function(row, index)
            {

                const number =
                    row.querySelector(
                        '.mapel-number'
                    );


                if (number) {

                    number.textContent =
                        `Mata pelajaran ${index + 1}`;

                }


                const deleteButton =
                    row.querySelector(
                        '.delete-mapel'
                    );


                if (!deleteButton) {
                    return;
                }


                if (rows.length === 1) {

                    deleteButton.style.visibility =
                        'hidden';

                } else {

                    deleteButton.style.visibility =
                        'visible';

                }

            }
        );


        updateDuplicateOptions();

    }


    /*
    |--------------------------------------------------------------------------
    | CEGAH MAPEL DUPLIKAT
    |--------------------------------------------------------------------------
    */

    function updateDuplicateOptions()
    {

        const selects =
            mapelList.querySelectorAll(
                '.mapel-select'
            );


        const selectedValues = [];


        selects.forEach(
            function(select)
            {

                if (select.value) {

                    selectedValues.push(
                        select.value
                    );

                }

            }
        );


        selects.forEach(
            function(select)
            {

                Array.from(
                    select.options
                ).forEach(
                    function(option)
                    {

                        if (!option.value) {
                            return;
                        }


                        option.disabled =
                            selectedValues.includes(
                                option.value
                            )
                            &&
                            option.value !==
                                select.value;

                    }
                );

            }
        );

    }


    /*
    |--------------------------------------------------------------------------
    | TAMBAH MAPEL
    |--------------------------------------------------------------------------
    */

    addMapelButton.addEventListener(
        'click',
        function()
        {

            const row =
                document.createElement(
                    'div'
                );


            row.className =
                'mapel-row grid min-w-0 grid-cols-[minmax(0,1fr)_2.75rem] items-end gap-3 rounded-xl border border-gray-100 p-4';


            row.innerHTML = `

                <div>

                    <label class="mb-2 block text-base font-semibold text-gray-900">

                        <span class="mapel-number">
                            Mata pelajaran
                        </span>

                        <span class="text-red-500">
                            *
                        </span>

                    </label>


                    <select
                        name="mapel_ids[]"
                        required
                        class="mapel-select h-[54px] w-full rounded-lg border border-gray-900 bg-white px-4 text-base text-gray-900 outline-none focus:ring-2 focus:ring-gray-200 form-select"
                    >

                        ${getMapelOptions()}

                    </select>

                </div>


                <button
                    type="button"
                    class="delete-mapel btn btn-outline-danger flex h-[54px] w-12 items-center justify-center rounded-lg border border-gray-900 bg-white text-lg hover:bg-gray-50"
                    title="Hapus"
                >
                    🗑
                </button>

            `;


            mapelList.appendChild(
                row
            );


            updateMapelNumbers();

        }
    );


    /*
    |--------------------------------------------------------------------------
    | HAPUS MAPEL
    |--------------------------------------------------------------------------
    */

    mapelList.addEventListener(
        'click',
        function(event)
        {

            const button =
                event.target.closest(
                    '.delete-mapel'
                );


            if (!button) {
                return;
            }


            const row =
                button.closest(
                    '.mapel-row'
                );


            if (!row) {
                return;
            }


            row.remove();


            updateMapelNumbers();

        }
    );


    /*
    |--------------------------------------------------------------------------
    | PERUBAHAN MAPEL
    |--------------------------------------------------------------------------
    */

    mapelList.addEventListener(
        'change',
        function(event)
        {

            if (
                event.target.classList.contains(
                    'mapel-select'
                )
            ) {

                updateDuplicateOptions();

            }

        }
    );


    /*
    |--------------------------------------------------------------------------
    | INITIAL
    |--------------------------------------------------------------------------
    */

    updateMapelNumbers();

</script>

@endsection