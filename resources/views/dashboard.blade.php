<x-app-layout>
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    Bienvenido, {{ auth()->user()->name }}.
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
