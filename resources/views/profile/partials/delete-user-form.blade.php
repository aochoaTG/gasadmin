<section>
    <header>
        <h2 class="h5">Eliminar cuenta</h2>
        <p class="text-secondary small">
            Una vez que tu cuenta sea eliminada, todos sus recursos y datos se borrarán permanentemente.
        </p>
    </header>

    <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#confirm-user-deletion">
        Eliminar cuenta
    </button>

    <div class="modal fade" id="confirm-user-deletion" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="post" action="{{ route('profile.destroy') }}">
                    @csrf
                    @method('delete')

                    <div class="modal-header">
                        <h2 class="h5 modal-title">¿Seguro que quieres eliminar tu cuenta?</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>

                    <div class="modal-body">
                        <p class="text-secondary small">
                            Esta acción no se puede deshacer. Escribe tu contraseña para confirmar.
                        </p>

                        <x-input-label for="password" value="Contraseña" class="visually-hidden" />
                        <x-text-input id="password" name="password" type="password" placeholder="Contraseña" />
                        <x-input-error :messages="$errors->userDeletion->get('password')" />
                    </div>

                    <div class="modal-footer">
                        <x-secondary-button data-bs-dismiss="modal">Cancelar</x-secondary-button>
                        <x-danger-button>Eliminar cuenta</x-danger-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>
