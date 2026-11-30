<section class="page-hero">
    <div class="container container--narrow">
        <p class="eyebrow reveal">Integritet</p>
        <h1 class="page-hero__title reveal">Integritet &amp; <em>cookies</em>.</h1>
        <p class="page-hero__lead reveal">Kort och tydligt: vad vi samlar in, varför, och hur du bestämmer själv.</p>
    </div>
</section>

<section class="section section--tight">
    <div class="container container--narrow">
        <div class="prose">
            <h2>Cookies</h2>
            <p>Vi använder bara cookies för besöksstatistik, och bara om du säger ja. Säger du nej sparas inga statistik-cookies alls.</p>
            <ul>
                <li><strong>_ga, _ga_*</strong> – Google Analytics. Skiljer besökare åt så att vi ser hur sajten används (t.ex. vilka sidor som besöks och hur många som klickar på ”Beställ”). Sparas i upp till 2 år. <em>Kräver ditt samtycke.</em></li>
                <li><strong>ktb_consent</strong> – kommer ihåg ditt val i bannern, så att vi inte frågar varje gång. Sparas lokalt i din webbläsare i 12 månader. Nödvändig.</li>
                <li><strong>PHPSESSID</strong> – används bara när personal loggar in i redigeringsverktyget. Sätts aldrig för vanliga besökare.</li>
            </ul>
            <p>Vi använder inga cookies för annonsering eller marknadsföring.</p>
            <p><button type="button" class="btn btn--ghost" data-consent-open>Ändra mina cookie-inställningar</button></p>

            <h2>Google Analytics</h2>
            <p>Statistiken samlas in med Google Analytics 4 via Google Tag Manager, med Googles samtyckesläge (Consent Mode). Innan du har sagt ja skickas ingen statistik som kan kopplas till dig. Google kan behandla uppgifter i USA; Google är certifierat enligt EU–US Data Privacy Framework.</p>

            <h2>Karta</h2>
            <p>Kartan på sidan <a href="<?=functions::url('findus')?>">Hitta oss</a> kommer från Google Maps. Den laddas först när du klickar på ”Visa karta”, eftersom Google då får din IP-adress och kan sätta egna cookies.</p>

            <h2>Kontaktformuläret</h2>
            <p>Det du skriver i <a href="<?=functions::url('contact')?>">kontaktformuläret</a> – e-post, telefonnummer (valfritt) och ditt meddelande – skickas till oss som e-post så att vi kan svara dig. Vi sparar det inte i någon databas och använder det inte till något annat.</p>

            <h2>Beställningar</h2>
            <p>Onlinebeställningar görs hos vår partner Qopla. När du klickar på ”Beställ” lämnar du vår sajt, och Qoplas villkor och integritetspolicy gäller där.</p>

            <h2>Serverloggar</h2>
            <p>Som alla webbservrar loggar vår server tekniska uppgifter om anrop (bl.a. IP-adress och vilken sida som efterfrågas) för säkerhet och felsökning. Loggarna sparas i 14 dagar och raderas sedan automatiskt.</p>

            <h2>Dina rättigheter</h2>
            <p>Du har rätt att få veta vilka uppgifter vi har om dig, få dem rättade eller raderade, och att invända mot behandlingen. Hör av dig via <a href="<?=functions::url('contact')?>">kontaktformuläret</a>. Är du inte nöjd kan du vända dig till Integritetsskyddsmyndigheten (<a href="https://www.imy.se" target="_blank" rel="noopener">imy.se</a>).</p>

            <p class="note-small">Personuppgiftsansvarig: Knifetown Burgers, <?=functions::e($address)?>.</p>
        </div>
    </div>
</section>
