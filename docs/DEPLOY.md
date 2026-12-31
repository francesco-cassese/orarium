# Pubblicazione su Laravel Cloud

Come è pubblicato il backend di Orarium, cosa ho provato e cosa no. Lo stato è quello del 10 dicembre 2026, tranne la sezione sul dominio proprio, che è del 31 dicembre 2026. La scelta di Cloud e le alternative sono in [DECISIONS.md](DECISIONS.md) (D-016), quelle sul rilascio in D-017; le misure di tempo sono in [PERFORMANCE.md](PERFORMANCE.md).

Il backend è online. Dal 31 dicembre 2026 risponde anche su un dominio proprio (vedi «Dominio proprio per l'API»). L'indirizzo `laravel.cloud` dell'app non è scritto in questo repository.

## Come è configurato

Nessun segreto in questo file. Dove un valore è un segreto scrivo solo il nome.

- **Applicazione** `orarium-api`, cartella `/backend`, ambiente `production`, EU Central (Francoforte), Flex 512 MiB e 1 vCPU. Dopo 5 minuti senza richieste l'app si spegne (scale to zero).
- **Versioni:** PHP 8.4.28 e Laravel 13.44.1. Ho scelto PHP 8.4 perché è la versione su cui gira la CI.
- **Database:** Laravel MySQL 8.4, Flex 512 MiB, 5 GiB, backup giornalieri con retention di 7 giorni. Il ridimensionamento automatico e l'endpoint pubblico sono spenti. Le credenziali le inietta Cloud: non le ho mai copiate.
- **Variabili d'ambiente personalizzate:** `APP_KEY` (generata in locale, mai nel repository), `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_DRIVER=database`, `QUEUE_CONNECTION=database`, `CACHE_STORE=database`, `CORS_ALLOWED_ORIGINS` (le origini del frontend, separate da virgola: dal 31 dicembre 2026 ce n'è una sola, quella del dominio proprio, `https://orarium.francescocassese.dev`).
- **Deploy:** push to deploy spento, deploy hook spento, accesso al repository in sola lettura. Il deploy parte dal pulsante **Deploy** della dashboard, che pubblica l'ultimo commit di `main`, oppure dal workflow descritto in «Rilascio con GitHub Actions».
- **Comandi:** quelli predefiniti di Cloud. Di build: `composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader`. Di deploy: `php artisan migrate --force`. `php artisan optimize` non l'ho aggiunto: la baseline su Cloud è misurata con i comandi predefiniti, senza `optimize` ([PERFORMANCE.md](PERFORMANCE.md)).
- **Controlli di salute:** `/up` per l'avvio e per la disponibilità; il controllo di vita è quello predefinito.
- **Spesa:** limite di 10 $ al mese con «Stop compute at the limit».

## Primo deploy: cosa ho controllato

Il primo deploy (2 dicembre 2026, commit `679e3e7`) è durato 1 minuto e 6 secondi. Poi:

- `/up` e `/api/v1/health` rispondono 200 (`{"status":"ok"}`).
- `/api/v1/ingredients` risponde 200 con una lista vuota e `total` a 0. In produzione il seeder si rifiuta di girare, quindi il database ha solo le tabelle create dalle migrazioni. La risposta dimostra che app, database e migrazioni lavorano insieme.
- I link di paginazione sono in `https://`: Laravel riconosce di stare dietro HTTPS.
- Nelle intestazioni `X-Powered-By` non compare, e `access-control-allow-origin` contiene solo l'origine del frontend (PR #149).
- `Strict-Transport-Security` e le intestazioni di limite delle richieste (`X-RateLimit-*`) non compaiono. Non so se la piattaforma applichi comunque un limite.
- Il traffico passa da Cloudflare. Il cookie `__cf_bm` è di Cloudflare e non della mia applicazione.

Per rifare la verifica dal terminale, con il dominio dell'app al posto di `<dominio>`:

```powershell
foreach ($p in '/up','/api/v1/health') { curl.exe -s -o NUL -w "$p %{http_code} total=%{time_total}\n" "https://<dominio>$p" }
```

## Prova di ripristino del backup (9 dicembre 2026)

Volevo sapere se un backup si ripristina davvero, prima di avere dati da perdere.

1. Ho creato un backup manuale, `restore-test-2026-12-09` (77,8 MiB, 22:19:53 UTC).
2. L'ho ripristinato dal menu del backup, con il nome `orarium_api_restore`. Il ripristino non sovrascrive niente: crea un **nuovo cluster** con la stessa configurazione (MySQL 8.4, Flex 512 MiB, 5 GiB, Francoforte) e un database, `production`. Il cluster nuovo non era collegato a nessun ambiente e la produzione non è stata toccata.
3. Dal clic su «Restore backup» al cluster sveglio sono passati meno di 3 minuti.
4. Ho cancellato il cluster di prova e il backup manuale: i backup manuali non scadono e si pagano. Restano i sette backup automatici dal 2 all'8 dicembre, uno al giorno, alle 23:15 UTC circa.

![Il cluster ripristinato: MySQL 8.4, Francoforte, database production, non usato in nessun ambiente](images/deploy/restore-cluster.png)

**Limiti.** Il database di produzione contiene solo le tabelle delle migrazioni e nessun dato, quindi ho provato che il meccanismo funziona e non che i dati tornano. Non ho guardato dentro le tabelle del cluster ripristinato: servirebbe attivare l'endpoint pubblico e collegarsi con un client SQL, e per un database vuoto non ne valeva la pena. Non ho misurato il costo del cluster di prova. L'orario dei backup automatici (circa le 23:15 UTC) non coincide con la finestra che indica la documentazione di Cloud, e non so perché.

## Prova di rollback (9 dicembre 2026)

Ho fatto un secondo deploy, poi sono tornato al primo e infine sono ripartito in avanti. I due commit differiscono solo per un pacchetto: `predis` 3.7.1 nel `composer.lock` di `679e3e7`, 3.8.0 in `2e88a54`. Così il pacchetto installato dice quale codice sta girando.

| Passo | Commit attivo | Durata | `/up` e `/api/v1/health` | `predis` sull'istanza |
|---|---|---|---|---|
| Deploy | `2e88a54` | 1 min 3 s (build 36 s, deploy 26 s) | 200 | non letto |
| Roll back | `679e3e7` | 20 s (build saltata) | 200 | v3.7.1 |
| Deploy | `2e88a54` | 55 s (build 32 s, deploy 22 s) | 200 | v3.8.0 |

Nella pagina di ogni deploy il menu del pulsante **Redeploy** ha due voci: «Redeploy», che rifà build e deploy dello stesso commit, e «Roll back», che ripubblica l'immagine già costruita senza rifare la build. La finestra di conferma avvisa che il ripristino riporta l'ambiente allo stato esatto di quel deploy, **variabili d'ambiente comprese**, e che i comandi di deploy girano di nuovo. Ogni rollback compare nello storico come una nuova voce.

![La finestra di conferma del rollback verso 679e3e7](images/deploy/rollback-confirm.png)

![Il deploy dopo il rollback: build saltata, 20 secondi](images/deploy/rollback-result.png)

![L'elenco dei deploy: attivo 2e88a54, nella cronologia 679e3e7, 2e88a54 e 679e3e7](images/deploy/deployments-history.png)

**Limiti.**
- Il rollback non annulla le migrazioni: i comandi di deploy eseguono solo `migrate --force`, che va avanti. Tra i due commit non c'erano migrazioni, quindi questo caso non l'ho messo alla prova.
- Non ho provato il ripristino delle variabili d'ambiente: tra i due deploy non le avevo cambiate.
- Una sola prova, tra due commit quasi uguali.
- Una copia della documentazione del 26 ottobre non descriveva «Roll back», e l'ho trovato nell'interfaccia. La pagina sui deploy che ho letto il 10 dicembre lo descrive, e coincide con quello che ho osservato: riusa l'immagine già costruita, ripristina le variabili d'ambiente e i segreti, rifà girare i comandi di deploy. Dice anche che Cloud tiene un solo bersaglio di rollback per ambiente, cioè il deploy riuscito che era attivo prima dell'attuale, e che l'API non supporta né il rollback né l'annullamento dei deploy.

## Rilascio con GitHub Actions

Il file `.github/workflows/deploy.yml` avvia un deploy con l'API di Cloud. Parte solo a mano, da `main` (D-017). L'ho provato il 10 dicembre 2026: le corse sono nella tabella più sotto.

1. **Controllo della CI**, senza segreti: i job `backend` e `frontend` devono essere riusciti sul commit del run.
2. **Approvazione:** il job di rilascio usa l'ambiente `production` e aspetta la mia approvazione. Le impostazioni dell'ambiente sono in [REPOSITORY-SETUP.md](REPOSITORY-SETUP.md).
3. **Controllo di `main`:** se `main` è avanzato dopo l'avvio del run, il job si ferma, perché l'API non permette di scegliere il commit.
4. **Avvio:** `POST /environments/{environment}/deployments` con un `Idempotency-Key`. Il job si ferma se la risposta non è 200, 201 o 202, o se il `commit_hash` non è quello del run.
5. **Attesa:** legge lo stato con `GET /deployments/{deployment}` ogni 10 secondi, fino a 10 minuti. Riesce con `deployment.succeeded`. Si ferma con `build.failed`, `deployment.failed`, `failed` o `cancelled`, e stampa il `failure_reason` (fino a 3000 caratteri).
6. **Controllo finale:** `/up` deve rispondere 200, con cinque tentativi a 5 secondi l'uno dall'altro.

Il workflow non stampa mai una risposta intera dell'API: quella dell'ambiente contiene le variabili d'ambiente con i loro valori.

### Le corse del 10 dicembre 2026

| Corsa | Esito | Cosa ha mostrato |
|---|---|---|
| 1 | Approvazione rifiutata da me. `verify` riuscito in 4 s, `deploy` senza nessun passaggio eseguito. | Il rifiuto ferma il job e su Cloud non compare nessun deploy. Il controllo della CI funziona con il solo permesso `contents: read`. |
| 2 | Annullata da me durante l'attesa, per spostare due valori da variabili a segreti (#163). | Nessun deploy. |
| 3 | Approvata. Il passaggio di avvio è fallito dopo 6 s con «HTTP 201», ma il deploy di `f9bec8f` era partito ed è diventato l'attivo. | L'API risponde 201, non 200 come credevo. Il token, l'identificatore dell'ambiente e i permessi erano giusti. L'errore era nel mio controllo e l'ho corretto (#165). |
| 4 | Approvata. Riuscita in 1 min 1 s: avvio in 2 s, poi `build.running`, `deployment.running` e `deployment.succeeded` in circa 54 s, e `/up` a 200. Il deploy è quello di `31d2866`. | Tutti i passaggi funzionano: avvio, attesa dello stato, confronto del `commit_hash` e controllo finale. |
| 5 | Approvata, dopo la PR #169. Riuscita in 59 s e `/up` a 200. Il deploy è quello di `dc9e0b4`. | È la prima corsa che pubblica una modifica vera al codice dell'app (Carbon 3.15.2). Anche `/api/v1/health` risponde 200. |
| 6 | Approvata, dopo la PR #173. Tutti i passaggi riusciti; `gh run view` dà 2 min 42 s per il job `deploy`. Il deploy è quello di `ec656b6`. | Pubblica il seeder della demo. Non so perché sia durata più delle corse 4 e 5 (1 min 1 s e 59 s). |
| 7 | Approvata, dopo la PR #177. Tutti i passaggi riusciti, con il job `deploy` in 1 min 11 s. Il deploy è quello di `7038215`. | Pubblica la sola lettura e il limite di richieste (D-019). La variabile `API_READ_ONLY` non era ancora impostata. |
| 8 | Approvata. Riuscita, stesso commit `7038215`. Avevo lanciato il rilascio credendo di aver salvato `API_READ_ONLY=true` tra le variabili di Cloud, ma non l'avevo salvata. | Dopo questa corsa `POST` e `PUT` con corpo vuoto rispondevano 422 e non 405: la protezione non era attiva. Un rilascio senza la variabile salvata non cambia niente, e la prova dall'esterno se ne accorge. |
| 9 | Approvata, dopo aver salvato `API_READ_ONLY=true`. Riuscita, stesso commit `7038215`. | Dopo questa corsa `POST` e `PUT` rispondono 405, con `Allow: GET, HEAD`, e `GET` risponde 200. La variabile ha effetto dal rilascio successivo al salvataggio, come dice la documentazione di Cloud. |

Nel log della corsa 4 il dominio e l'identificatore dell'ambiente non compaiono in chiaro (0 occorrenze su 156 righe): `env` li stampa come `***`. Il log stampa l'identificatore del deploy, che non è un segreto.

**Limiti.**
- Non ho provato la build fallita, il caso in cui `main` avanza durante l'attesa dell'approvazione, la risposta `202` e l'attesa oltre i 10 minuti.
- L'API di avvio non dice quale commit pubblica. Nelle due corse approvate ha pubblicato il commit attuale di `main`, che era anche quello del run: non so cosa farebbe se `main` avanzasse tra il controllo e la chiamata.
- Per il deploy hook la documentazione dice che, senza `commit_hash`, Cloud pubblica l'ultimo commit del ramo.
- Il permesso `environment.view` basta per leggere lo stato di un deploy. Non ho mai letto la risposta dell'ambiente, quindi non so se mostrerebbe i valori delle variabili d'ambiente.
- Con «Prevent self-review» spento, l'approvazione è un controllo che faccio io su me stesso.

## Dati della demo

Il database di produzione era vuoto. Per la demo ho usato `DemoIngredientSeeder` (D-018): 80 ingredienti scritti a mano, con prezzi indicativi.

Il 10 dicembre 2026, dopo il deploy di `ec656b6` (corsa 6), ho lanciato dalla console dei comandi di Cloud:

```
php artisan db:seed --class=DemoIngredientSeeder --force
```

Il comando è finito in 595 ms, senza errori. Dall'esterno ho interrogato l'API: la prima pagina ha 50 righe, la seconda 30, e `total` è 80. Le prime tre righe sono farina 00 (100 centesimi al chilo), farina integrale (110) e farina manitoba (140).

La prima volta l'avevo lanciato per sbaglio sul mio computer, dove il database locale era già pieno: il seeder si è fermato con l'errore previsto e non ha scritto niente.

**Limiti.**
- Ho letto dall'API solo le prime tre righe, non tutte e 80.
- Il rifiuto su una tabella piena l'ho visto solo sul database locale, non su Cloud.
- Il seeder non si può rilanciare su una tabella piena: per rifare i dati devo prima svuotarla.

## Protezione dagli abusi

D-019 aggiunge al backend due cose: la sola lettura (`API_READ_ONLY`) e un limite di 60 richieste al minuto per indirizzo. Il 10 dicembre 2026 le ho provate su Cloud, dall'esterno, dopo il deploy di `7038215`.

L'indirizzo dell'API non si può nascondere: finisce nel codice del sito e in ogni richiesta del browser. Il server è protetto dalla sola lettura e dal limite di richieste, non dal fatto che l'indirizzo sia poco noto. Le regole CORS di Cloud, che lasciano passare solo l'origine del sito, non cambiano questo: le richieste fatte con `curl`, che non passano dal browser, hanno ricevuto risposta (200, 429 e 405) senza nessuna origine.

**Limite di richieste.** Dal mio computer ho mandato 65 richieste di fila a `/api/v1/health`: 60 hanno ricevuto 200 e 5 hanno ricevuto 429. Ho ripetuto la prova una seconda volta, con lo stesso risultato. Durante la seconda, ho ricaricato la stessa pagina dal telefono, con il Wi-Fi spento e i dati mobili: ha continuato a mostrare la risposta normale. Ho guardato il contenuto della pagina, non il codice di stato.

**Sola lettura.** Le richieste di scrittura avevano il corpo vuoto (`{}`) e `PUT` puntava all'id 1: con la protezione spenta falliscono la validazione e non scrivono niente.

| Momento | `GET` | `POST` | `PUT` |
|---|---|---|---|
| Dopo la corsa 8, variabile non salvata | 200 | 422 | 422 |
| Dopo la corsa 9, variabile salvata | 200 | 405 | 405 |

Dopo la corsa 9 la risposta alla scrittura ha anche l'intestazione `Allow: GET, HEAD`. Per stampare le intestazioni ho tenuto solo le righe `HTTP` e `allow`, così i cookie non compaiono.

**Limiti.**
- Il limite conta per l'indirizzo che Laravel vede. Non so se dietro il bordo di Cloud sia quello del visitatore o quello del proxy. Il telefono non era bloccato mentre il mio computer lo era, ma può aver raggiunto un altro nodo di Cloud, quindi la prova è compatibile con il visitatore e non lo dimostra. La documentazione di Cloud che ho letto non dice cosa restituisce `$request->ip()`.
- Ho provato su Cloud solo `GET`, `POST` e `PUT`. Il codice rifiuta ogni metodo diverso da `GET` e `HEAD`, ma `PATCH` e `DELETE` non li ho visti rispondere.
- Non ho guardato il carico sul database né il comportamento del frontend con le risposte 405 e 429.
- Se `API_READ_ONLY` viene tolta dalle variabili, le scritture tornano aperte al rilascio successivo.

## Dominio proprio per l'API (31 dicembre 2026)

D-021 sceglie `francescocassese.dev`, comprato in Cloud, con il sottodominio `orarium-api` per l'API. Qui scrivo cosa ho fatto e cosa ho controllato (issue #226). Ho guardato le impostazioni di rete dell'ambiente il 31 dicembre 2026.

**Cosa ho fatto.**
- Nelle impostazioni di rete dell'ambiente `production` ho premuto **Connect domain** e ho scritto `orarium-api.francescocassese.dev`. La finestra dice «Create this subdomain of francescocassese.dev and connect it to this environment». L'unica opzione, «Enable wildcard domains», è rimasta spenta.
- Prima il contatore dei domini propri diceva «Using 0 out of 10 custom domains included in your plan». Dopo il collegamento diceva «1 out of 10»: un sottodominio conta come un dominio proprio.
- Lo stato è passato da «Connecting» a «Connected» in pochi minuti. Non ho scritto nessun record DNS a mano.
- In `production` ho cambiato `CORS_ALLOWED_ORIGINS` da `https://francesco-cassese.github.io` a `https://francesco-cassese.github.io,https://orarium.francescocassese.dev`. Cloud ha mostrato la modifica come «pending». L'ho resa attiva con il workflow `deploy.yml` (D-017): commit `9d3a833`, job `deploy` in 1 minuto e 18 secondi, `deployment.succeeded` e `/up` a 200.

**Cosa ho controllato.** Con `curl.exe` dal mio computer:

| Richiesta | Quando | Risultato |
|---|---|---|
| `GET /up` su `orarium-api.francescocassese.dev` | prima del rilascio | 200 |
| `GET /api/v1/health` | prima del rilascio | 200 |
| `GET /api/v1/health` con `Origin: https://orarium.francescocassese.dev` | dopo il rilascio | 200, `access-control-allow-origin` con quell'origine |
| `GET /api/v1/health` con `Origin: https://francesco-cassese.github.io` | dopo il rilascio | 200, `access-control-allow-origin` con quell'origine |

Dopo il rilascio ho anche aperto nel browser il sito su `github.io`: l'elenco degli ingredienti compare e il paginatore funziona.

**Limiti.**
- Quando ho fatto questi controlli il frontend pubblicato era ancora su `github.io`: l'ho spostato dopo (vedi «Frontend su GitHub Pages»).
- Non ho provato `fetch` con `credentials: 'include'` verso il sottodominio.

## Frontend su GitHub Pages

Il frontend è pubblicato da `.github/workflows/pages.yml` (issue #180, PR #181), come previsto in D-016. Parte solo a mano e solo da `main`, come il rilascio del backend, ma senza approvazione: l'ambiente `github-pages` non ha revisori. Le impostazioni su GitHub sono in [REPOSITORY-SETUP.md](REPOSITORY-SETUP.md#pubblicazione-su-github-pages).

Ha tre job:
1. **Controllo della CI:** i job `backend` e `frontend` devono essere riusciti su quel commit, come in `deploy.yml`.
2. **Build:** `pnpm exec vite build --base=/`, perché dal 31 dicembre 2026 il sito sta sulla radice di `https://orarium.francescocassese.dev/`. Il 10 dicembre stava su `https://francesco-cassese.github.io/orarium/` e la base era `/orarium/`. L'indirizzo dell'API viene dal segreto `VITE_API_BASE_URL`, un valore pubblico che tengo solo fuori dai log: finisce nel codice del sito. Il job si ferma se il segreto è vuoto o se `dist/index.html` non contiene `src="/assets/`.
3. **Pubblicazione:** `upload-pages-artifact` v5.0.0 e `deploy-pages` v5.0.1, fissate al commit. Ho confrontato i due commit con i tag su GitHub (`git ls-remote`) e coincidono. Alla fine un `curl` controlla che la pagina risponda.

### La prova del 10 dicembre 2026

Ho avviato il workflow due volte, la seconda per sbaglio, a pochi minuti dalla prima. Entrambe le corse sono riuscite (53 e 48 secondi) e hanno pubblicato lo stesso commit di `main`, `54a0fe5`. Poi ho controllato:
- `https://francesco-cassese.github.io/orarium/` risponde 200 (`curl`).
- Il log della prima corsa non contiene il dominio di Cloud: zero occorrenze di `laravel.cloud`, cercate con `Select-String` sull'output di `gh run view --log`.
- Nel browser, cercando «farina» compaiono tre righe (farina 00, farina integrale e farina manitoba) con i prezzi del seeder, 1,00, 1,10 e 1,40 € al chilo, e «Pagina 1 di 1». Senza ricerca il paginatore passa alla pagina 2 e torna indietro.
- La richiesta dal sito all'API è riuscita, quindi le regole CORS di Cloud lasciano passare l'origine `https://francesco-cassese.github.io`.

**Limiti.**
- I due controlli della build, quello sul segreto vuoto e quello sulla base, non li ho mai visti scattare: ho provato solo il caso in cui tutto va bene.
- Non ho guardato cosa vede un visitatore alla prima richiesta dopo che l'app di Cloud è andata a riposo. Le misure dell'avvio a freddo sono nella sezione sotto, ma non sul sito pubblicato.
- Il sito l'ho guardato solo dal mio computer.
- Non so se la seconda corsa abbia aspettato la prima: il gruppo `pages` è fatto per non annullare quella in corso, ma non l'ho osservato.

### Il passaggio al dominio proprio (31 dicembre 2026)

Issue #229, in due pull request: la #230 (la base di `pages.yml`) e quella che ha scritto questa sezione. L'ordine dei passi:
1. Ho cambiato il segreto `VITE_API_BASE_URL` con l'indirizzo di `orarium-api.francescocassese.dev`, con `/api/v1` in fondo.
2. Ho verificato `francescocassese.dev` nelle impostazioni del mio profilo (Pages, «Verified domains»), seguendo la pagina di GitHub «Verifying your custom domain for GitHub Pages». Ho creato il record `TXT` `_github-pages-challenge-francesco-cassese` nel DNS di Cloud, e `Resolve-DnsName` lo mostrava prima che premessi Verify. GitHub ha risposto «Successfully verified francescocassese.dev». Il record resta nel DNS.
3. Ho creato in Cloud il record `CNAME` `orarium`, verso `francesco-cassese.github.io`, con TTL 300. `Resolve-DnsName orarium.francescocassese.dev -Type CNAME` lo mostrava.
4. In Settings, Pages, ho scritto `orarium.francescocassese.dev` in «Custom domain» e ho salvato: «DNS check successful». Subito dopo ho lanciato il workflow `Pages` (corsa 3, 55 secondi, riuscita).

**Cosa ho controllato.**
- `https://orarium.francescocassese.dev/` risponde 200 (`curl.exe`), e `ssl_verify_result` è 0: il certificato è valido per quel nome.
- Nel browser il sito funziona: l'elenco, il paginatore e la ricerca.
- Subito dopo la corsa, «Enforce HTTPS» era grigia, con la scritta «Unavailable for your site because a certificate has not yet been issued for your domain», anche se HTTPS rispondeva già. Con la casella grigia, `https://francesco-cassese.github.io/orarium/` rispondeva 301 verso `http://orarium.francescocassese.dev/`. Qualche minuto dopo la casella era cliccabile e l'ho spuntata io. Da allora lo stesso indirizzo risponde 301 verso `https://orarium.francescocassese.dev/`.

**Limiti.**
- Non ho misurato quanto è durato il momento tra il salvataggio del dominio in GitHub e la fine del workflow, in cui il sito costruito con la base `/orarium/` poteva non trovare i suoi file: non l'ho guardato.
- Non so perché «Enforce HTTPS» fosse grigia mentre HTTPS rispondeva già con un certificato valido.
- Quando ho scritto questa parte, la vecchia origine `https://francesco-cassese.github.io` era ancora in `CORS_ALLOWED_ORIGINS`. L'ho tolta dopo (vedi «La vecchia origine tolta da CORS»).
- Non ho provato `fetch` con `credentials: 'include'` verso il sottodominio.

### La vecchia origine tolta da CORS (31 dicembre 2026)

Issue #232. Il frontend sta su `https://orarium.francescocassese.dev/` e il vecchio indirizzo rimanda lì, quindi ho tolto la vecchia origine dall'API. I passi:
1. In `production` ho cambiato `CORS_ALLOWED_ORIGINS` da `https://francesco-cassese.github.io,https://orarium.francescocassese.dev` a `https://orarium.francescocassese.dev`. Cloud ha mostrato la modifica come «pending».
2. Ho lanciato `deploy.yml` da `main`, che era a `8c406a5`, e l'ho approvato: corsa riuscita in 1 minuto e 26 secondi (`gh run list`).

**Cosa ho controllato.** Con `curl.exe` dal mio computer, dopo il rilascio:

| Richiesta | Risultato |
|---|---|
| `GET /api/v1/health` con `Origin: https://orarium.francescocassese.dev` | 200, `access-control-allow-origin` con quell'origine |
| `GET /api/v1/health` con `Origin: https://francesco-cassese.github.io` | 200, `access-control-allow-origin` con `https://orarium.francescocassese.dev` |

Nel browser, su `https://orarium.francescocassese.dev/` con Ctrl+F5, compaiono l'elenco, il paginatore e la ricerca.

**Limiti.**
- Con la vecchia origine l'API risponde lo stesso con un `access-control-allow-origin`, ma con il valore della nuova origine, non della vecchia. Credo che un browser su una pagina `github.io` blocchi quella richiesta, perché i due valori sono diversi. Non l'ho provato da una pagina su `github.io` e non ho letto il codice del pacchetto di CORS, quindi è una deduzione dall'output.
- Non ho misurato quanto tempo passa tra il rilascio e il valore nuovo visibile.

## Avvio a freddo

Con lo scale to zero, la prima richiesta dopo una pausa sveglia l'app. In due osservazioni l'attesa dell'app dopo la connessione sicura è stata di 485 e 665 ms, contro circa 61 ms a caldo. Metodo, condizioni e limiti sono in [PERFORMANCE.md](PERFORMANCE.md). L'app è rimasta sveglia più dei 5 minuti impostati più di una volta, e non ho capito perché.

## Cosa non ho verificato

- Se Cloud applica un limite di richieste per IP sul piano Starter: non l'ho provato.
- Quale indirizzo vede Laravel dietro il bordo di Cloud, quello del visitatore o quello del proxy: la prova con il telefono è compatibile con il visitatore, ma non lo dimostra.
- `PATCH` e `DELETE` con la sola lettura attiva: non li ho provati su Cloud.
- Se i 5 $ fissi del piano contano nel limite di spesa di 10 $, e quanto consumo reale produce il progetto.
- Se OPcache è attiva nel server web di Cloud: risulta caricata nella riga di comando.
- Perché l'app resta sveglia oltre il timeout.
- Perché `/up` risponde più in fretta di `/api/v1/health` dall'esterno, mentre dall'interno dell'istanza le due rotte costano uguale.
- La build fallita, il caso di `main` che avanza durante l'attesa e la risposta `202` del workflow di rilascio: non li ho provati.
- Il rifiuto del seeder della demo su una tabella piena, su Cloud: l'ho visto solo sul database locale.
- Il rifiuto della build di Pages con il segreto vuoto o con la base sbagliata: non l'ho provato.
- La prima visita al sito pubblicato dopo che l'app di Cloud è andata a riposo: non l'ho misurata.
- Se le regole del bordo di Cloud (limite di richieste, firewall) valgono sul sottodominio proprio: la pagina «Domains» dice che valgono solo per i domini propri, ma non le ho provate.
