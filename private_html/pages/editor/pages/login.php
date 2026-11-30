<main class="ed-login">
    <img class="ed-login__logo" src="/static/media/images/logo.png" alt="Knifetown Burgers">
    <h1>Editor</h1>
    <p class="ed-login__sub">Logga in för att redigera webbplatsen.</p>
    <form id="loginForm" novalidate>
        <div class="mb-3">
            <label for="username" class="form-label">Användarnamn</label>
            <input type="text" class="form-control" id="username" name="username" autocomplete="username" required autofocus>
        </div>
        <div class="mb-4">
            <label for="password" class="form-label">Lösenord</label>
            <input type="password" class="form-control" id="password" name="password" autocomplete="current-password" required>
        </div>
        <div class="alert alert-danger py-2 small d-none" role="alert" id="loginError">Fel användarnamn eller lösenord.</div>
        <button type="submit" class="btn btn-primary w-100 py-2">Logga in</button>
    </form>
    <a class="ed-login__back" href="/"><i class="bi bi-arrow-left"></i> Tillbaka till webbplatsen</a>
</main>
