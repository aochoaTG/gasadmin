<x-guest-layout>
    <p class="login-box-msg">Recuperar contraseña</p>

    <p class="text-secondary small">
        Escribe tu correo electrónico y te enviaremos un enlace para restablecer tu contraseña.
    </p>

    <x-auth-session-status class="mb-3" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <div class="mb-3">
            <x-input-label for="email" value="Correo electrónico" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div class="d-grid">
            <x-primary-button>Enviar enlace de recuperación</x-primary-button>
        </div>
    </form>

    <p class="mt-3 mb-0">
        <a href="{{ route('login') }}">Volver a iniciar sesión</a>
    </p>
</x-guest-layout>
