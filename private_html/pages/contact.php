<section class="page-hero">
    <div class="container">
        <p class="eyebrow reveal">Kontakt</p>
        <h1 class="page-hero__title reveal">Säg <em>hej</em>.</h1>
        <p class="page-hero__lead reveal">Frågor, beröm eller något annat på hjärtat? Skriv till oss så hör vi av oss så snart vi kan.</p>
    </div>
</section>

<section class="section section--tight">
    <div class="container contact">
        <form class="form reveal" id="contact-form" novalidate data-contact-form>
            <div class="form__field">
                <label for="type">Vad gäller det?</label>
                <select id="type" name="type" required>
                    <option value="1">Vanlig fråga</option>
                    <option value="2">Tekniskt fel på webbplatsen</option>
                </select>
            </div>
            <div class="form__grid">
                <div class="form__field">
                    <label for="email">E-post <span aria-hidden="true">*</span></label>
                    <input type="email" id="email" name="email" placeholder="namn@exempel.se" autocomplete="email" required>
                </div>
                <div class="form__field">
                    <label for="phone">Telefon <small>(valfritt)</small></label>
                    <input type="tel" id="phone" name="phone" placeholder="070-123 45 67" autocomplete="tel">
                </div>
            </div>
            <div class="form__field">
                <label for="message">Meddelande <span aria-hidden="true">*</span></label>
                <textarea id="message" name="message" rows="6" required></textarea>
            </div>
            <!-- Honeypot against spam bots -->
            <div class="form__hp" aria-hidden="true">
                <label for="website">Lämna tomt</label>
                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
            </div>
            <button class="btn btn--primary btn--lg btn--block" type="submit" data-submit>
                Skicka meddelande <i class="bi bi-send" aria-hidden="true"></i>
            </button>
            <p class="form__status" role="status" aria-live="polite" data-form-status></p>
        </form>

        <aside class="contact__aside">
            <div class="visit__card reveal">
                <i class="bi bi-bag-check contact__icon" aria-hidden="true"></i>
                <h2 class="contact__title">Vill du beställa mat?</h2>
                <p>Beställningar görs inte via formuläret – använd vår onlinebeställning istället.</p>
                <a class="btn btn--ghost btn--block" href="<?=functions::e($orderUrl)?>" target="_blank" rel="noopener">Beställ online <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
            </div>
            <div class="visit__card reveal">
                <i class="bi bi-instagram contact__icon" aria-hidden="true"></i>
                <h2 class="contact__title">Följ oss</h2>
                <p>Nyheter, månadens burgare och avvikande öppettider.</p>
                <div class="socials">
                    <a href="https://www.instagram.com/knifetownburgers/" target="_blank" rel="noopener" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
                    <a href="https://www.facebook.com/profile.php?id=100063505151036" target="_blank" rel="noopener" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
                </div>
            </div>
        </aside>
    </div>
</section>
