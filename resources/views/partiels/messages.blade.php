@if (session('succes'))
    <div class="container">
        <p class="message message-succes" role="status">{{ session('succes') }}</p>
    </div>
@endif
@if (session('erreur'))
    <div class="container">
        <p class="message message-erreur" role="alert">{{ session('erreur') }}</p>
    </div>
@endif
