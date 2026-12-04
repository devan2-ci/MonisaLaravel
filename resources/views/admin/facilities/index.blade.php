@extends('layout.app')

@section('content')

<section>
    <div class="flex flex-row justify-between items-start md:items-center gap-4">
        <h1 class="text-2xl font-bold">
            Menus
        </h1>
        <div class="flex flex-wrap gap-2 items-end">
            <div class="flex gap-2">
                <a href="" class="py-1.5 px-4 rounded-md text-center bg-green-600 text-white hover:bg-green-700 btn btn-primary">
                    Add Menu
                </a>
            </div>
        </div>
    </div>
</section>

@endsection
