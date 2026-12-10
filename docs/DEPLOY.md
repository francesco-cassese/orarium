# Pubblicazione su Laravel Cloud

Come è pubblicato il backend di Orarium, cosa ho provato e cosa no. Lo stato è quello del 10 dicembre 2026, con `main` a `6a281ee`. La scelta di Cloud e le alternative sono in [DECISIONS.md](DECISIONS.md) (D-016); le misure di tempo sono in [PERFORMANCE.md](PERFORMANCE.md).

Il backend è online e non ha un link pubblico. Il dominio dell'app non è scritto in questo repository.

## Come è configurato

Nessun segreto in questo file. Dove un valore è un segreto scrivo solo il nome.

- **Applicazione** `orarium-api`, cartella `/backend`, ambiente `production`, EU Central (Francoforte), Flex 512 MiB e 1 vCPU. Dopo 5 minuti senza richieste l'app si spegne (scale to zero).
- **Versioni:** PHP 8.4.28 e Laravel 13.44.1. Ho scelto PHP 8.4 perché è la versione su cui gira la CI.
- **Database:** Laravel MySQL 8.4, Flex 512 MiB, 5 GiB, backup giornalieri con retention di 7 giorni. Il ridimensionamento automatico e l'endpoint pubblico sono spenti. Le credenziali le inietta Cloud: non le ho mai copiate.
- **Variabili d'ambiente personalizzate:** `APP_KEY` (generata in locale, mai nel repository), `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_DRIVER=database`, `QUEUE_CONNECTION=database`, `CACHE_STORE=database`, `CORS_ALLOWED_ORIGINS` (solo l'origine del frontend).
- **Deploy:** push to deploy spento, deploy hook spento, accesso al repository in sola lettura. Il deploy parte dal pulsante **Deploy** della dashboard e pubblica l'ultimo commit di `main`.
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
- La pagina della documentazione che ho letto (una copia del 26 ottobre) non descrive la funzione «Roll back». L'ho trovata nell'interfaccia, quindi il comportamento che scrivo qui è quello che ho osservato e che dice la finestra di conferma.

## Avvio a freddo

Con lo scale to zero, la prima richiesta dopo una pausa sveglia l'app. In due osservazioni l'attesa dell'app dopo la connessione sicura è stata di 485 e 665 ms, contro circa 61 ms a caldo. Metodo, condizioni e limiti sono in [PERFORMANCE.md](PERFORMANCE.md). L'app è rimasta sveglia più dei 5 minuti impostati più di una volta, e non ho capito perché.

## Cosa non ho verificato

- Se Cloud applica un limite di richieste per IP sul piano Starter: non l'ho provato.
- Se i 5 $ fissi del piano contano nel limite di spesa di 10 $, e quanto consumo reale produce il progetto.
- Se OPcache è attiva nel server web di Cloud: risulta caricata nella riga di comando.
- Perché l'app resta sveglia oltre il timeout.
- Perché `/up` risponde più in fretta di `/api/v1/health` dall'esterno, mentre dall'interno dell'istanza le due rotte costano uguale.
