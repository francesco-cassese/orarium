# Registro delle decisioni di progetto

Qui scrivo le scelte tecniche che ho fatto e che hanno dei pro e dei contro. Le scrivo nel momento in cui le prendo. Per ognuna annoto perché ho dovuto scegliere, cosa ho valutato, cosa ho deciso, cosa cambia e quando potrei cambiare idea.

## D-001 — Repository monorepo (livello 0)

**Contesto.** Backend e frontend cambiano quasi sempre insieme: quando aggiungo una funzione devo toccare tutti e due. Con due repository dovrei aprire due issue e due PR e decidere in che ordine unirle. Anche la documentazione su prestazioni, decisioni e benchmark dovrei tenerla in doppia copia.

**Opzioni valutate.**
- Monorepo con `backend/`, `frontend/`, `benchmarks/` e `docs/`: **scelta**.
- Due repository separati, uno per l'API e uno per l'interfaccia: scartata.

**Decisione.** Un solo repository. Ogni funzione è una sola PR e l'API resta allineata al frontend.

**Conseguenze.** La CI ha due job, uno per cartella (D-008, D-009). Per ora non uso strumenti per gestire i monorepo (Nx, Turborepo).

**Rivalutare se.** Frontend e backend hanno bisogno di rilasci separati o di persone diverse.

## D-002 — Stile dell'interfaccia (livello 0, frontend)

**Contesto.** Lo stile influisce su tre cose: quanto CSS scarica il browser, quanto l'interfaccia resta coerente e quanto CSS devo scrivere e tenere in ordine io.

**Opzioni valutate.**
- CSS scritto a mano: scartata.
- Bootstrap 5 personalizzato con SCSS: **scelta**.
- Libreria di componenti già stilizzati (ad esempio Material UI): scartata.
- Approccio utility-first (ad esempio Tailwind): scartata.

**Decisione.** Uso Bootstrap 5 e lo personalizzo con SCSS (un modo di scrivere il CSS con variabili e moduli):
- cambio le variabili Sass di Bootstrap per avere uno stile mio;
- importo solo i pezzi che uso (griglia, bottoni, form, tabelle);
- gli stili dei miei componenti stanno in file `*.module.scss`, e lì uso `@use` al posto di `@import`;
- uso direttamente le classi di Bootstrap. Uso `react-bootstrap` solo dove un componente deve comportarsi in un certo modo (modali, menu a tendina);
- niente jQuery.

**Conseguenze.** Devo misurare quanto pesa il CSS con Bootstrap intero e con i soli pezzi che uso. Poi scrivo il risultato nella documentazione sulle prestazioni del frontend.

**Rivalutare se.** Il CSS diventa troppo pesante, oppure personalizzare Bootstrap mi costa più fatica che scrivere gli stili da solo.

**Aggiornamento (4 novembre 2026).** Bootstrap 5.3.8 si importa ancora con `@import` e usa funzioni vecchie di Sass. Quindi la regola «`@use` al posto di `@import`» vale solo per i miei file, non per Bootstrap. In `frontend/src/styles/main.scss` importo solo le parti che uso. In `vite.config.js` ho spento gli avvisi `import`, `global-builtin`, `color-functions` e `if-function`. Sono avvisi di deprecazione, cioè dicono che una funzione sparirà. Arrivano dal codice di Bootstrap, non dal mio, e erano oltre 270: l'output della build era illeggibile. Dart Sass 3.0 toglierà `@import`. Il pacchetto `sass` è con `^1.x`, quindi non passa da solo alla 3.0. **Rivalutare se** esce una versione di Bootstrap che usa `@use`, oppure se devo portare `sass` alla 3.0.

## D-003 — Gestore di pacchetti del frontend (livello 0)

**Contesto.** La CI è il controllo automatico che parte a ogni pull request, e ogni volta reinstalla le dipendenze. Mi importano tre cose: che l'installazione sia veloce, che occupi poco spazio sul disco e che dia sempre lo stesso risultato.

**Opzioni valutate.**
- npm: scartata.
- pnpm: **scelta**.
- yarn: scartata.

**Decisione.** pnpm. Il file `pnpm-lock.yaml` (che elenca le versioni esatte) sta nel repository. La CI esegue `pnpm install --frozen-lockfile`, cioè installa senza cambiare il lockfile. Il campo `packageManager` in `package.json` fissa la versione di pnpm.

**Conseguenze.** Sul mio computer e in CI uso la stessa versione di pnpm, che gestisco con Corepack. Il lockfile cambia solo quando cambio io le dipendenze.

**Rivalutare se.** Il lockfile mi dà conflitti di continuo, oppure mi serve un gestore che funzioni meglio con i monorepo.

## D-004 — Ambiente di sviluppo: servizi in Docker (livello 0)

**Contesto.** Il progetto usa MySQL per i dati e Redis per la cache e le code (la cache tiene pronti dei dati per non ricalcolarli, le code servono a fare i lavori lenti più tardi). Voglio che l'ambiente sia sempre uguale sul mio computer e, più avanti, nella CI. Le versioni "fluttuanti" (`latest`) cambiano senza avvisare, quindi non mi fido.

**Opzioni valutate.**
- Database e Redis installati direttamente nel mio sistema operativo: scartata, dipende dalla macchina.
- Anche Laravel dentro Docker: scartata per ora, perché aggiunge un passaggio tra l'editor e il codice. Potrei rivederla.
- Immagine con tag generico (`redis:8`, `redis:latest`): scartata, la versione cambia con il tempo.
- Immagine con la versione precisa (all'inizio `redis:8.2.6`): **scelta**, come avevo già fatto per MySQL.
- Client PHP `phpredis` (un'estensione scritta in C): scartata per ora, perché va installata e sul mio ambiente non c'è.
- Client PHP `predis` (una libreria scritta in PHP): **scelta**, perché funziona senza installare altro.

**Decisione.** Redis gira in Docker con l'immagine `redis:8.2.10`, scritta in `compose.yaml`. La porta `6379` è legata a `127.0.0.1`: si raggiunge solo dal mio computer, non dalla rete. C'è un volume `redis_data` (dove restano i dati) e un healthcheck con `redis-cli ping` (un controllo che dice se Redis risponde).

Laravel parla con Redis usando **predis** (`predis/predis` in `composer.json`, `REDIS_CLIENT=predis` nel `.env`). Il template di Laravel usa invece **phpredis** (`REDIS_CLIENT=phpredis`), ma sul mio ambiente l'estensione non c'è. Predis è una libreria PHP che si aggiunge con `composer require predis/predis`: il template non la include.

MySQL gira in Docker con l'immagine `mysql:8.4.13`. La porta `3307` è legata a `127.0.0.1`, quindi anche questa si raggiunge solo dal mio computer. Ho scelto `3307` per non andare in conflitto con un MySQL già installato. Ci sono un volume `mysql_data` e un healthcheck con `mysqladmin ping`. Laravel gira in locale, fuori da Docker, e si collega ai servizi su `127.0.0.1`.

Le credenziali di sviluppo stanno nei file `.env` (nella radice e in `backend/`). Git non li salva. I file `.env.example` elencano le variabili, ma con le password vuote.

**Conseguenze.** Per aggiornare Redis o MySQL devo cambiare il tag io e controllare che i test passino. Redis non ha password: in locale va bene, ma non va mai aperto sulla rete. Dal 25 novembre 2026 le patch le propone Dependabot, con le regole di D-014.

**Rivalutare se.** Esce una patch di sicurezza per le versioni che uso, il progetto passa a un ambiente non locale, oppure far partire Laravel in locale diventa troppo scomodo.

**Nota per il futuro.** phpredis è scritto in C e di solito è più veloce di predis. Potrebbe servire in un livello dedicato alle ottimizzazioni. In quel caso misuro prima con predis e poi con phpredis, con lo stesso carico e gli stessi dati, e scrivo i risultati nella documentazione sulle prestazioni.

## D-005 — Strumenti di qualità del backend (livello 0)

**Contesto.** Il backend deve avere fin dall'inizio tre cose: test automatici, un formato del codice uguale dappertutto e un'analisi statica (un programma che legge il codice e trova errori senza eseguirlo). Le funzioni arriveranno su questa base. Il template di Laravel porta PHPUnit e Pint, ma non un analizzatore statico.

**Opzioni valutate.**
- Test con PHPUnit diretto: scartata, è più lungo da scrivere e da leggere. Pest 5 esegue comunque i test PHPUnit che esistono già.
- Test con Pest 5: **scelta**.
- Formattazione con Pint, preset `laravel`: **scelta**, con in più la regola `declare_strict_types`.
- Analisi statica con Larastan al livello 5: scartata. Ora ho poco codice, quindi anche il livello più alto passa senza fatica. Alzare il livello più tardi costa di più, perché il codice nel frattempo è cresciuto.
- Analisi statica con Larastan al livello 10: **scelta**.

**Decisione.**
- Pest 5 (`pestphp/pest` e `pestphp/pest-plugin-laravel`, versione `^5.0`), con `"php": "^8.4"` in `composer.json`. Pest 5 richiede PHP 8.4, quindi anche il backend richiede PHP 8.4-8.5.
- Pint con preset `laravel` e regola `declare_strict_types`, in `backend/pint.json`.
- Larastan al livello 10 in `backend/phpstan.neon`. Regola mia: se c'è un errore, correggo il codice e non abbasso il livello.
- Script Composer `test`, `format`, `format:check`, `analyse` e `check`. L'ultimo li fa partire in ordine: formattazione, analisi e test.

**Conseguenze.** La CI (issue #8) userà PHP 8.4. `declare_strict_types` aggiunge `declare(strict_types=1)` a ogni file PHP. Il livello 10 va tenuto anche quando il codice cresce: un errore si corregge nel codice. Lo script `test` prima pulisce la cache della configurazione e poi fa partire Pest. Così i test non girano per sbaglio sul database di sviluppo. Oggi Larastan controlla solo `app/` (`paths` in `phpstan.neon`). Le cartelle `routes/`, `config/` e `database/` non sono ancora controllate.

**Punto aperto (chiuso da D-010).** Il database dei test lo dovevo decidere al Livello 1. D-010 sceglie MySQL dedicato.

**Rivalutare se.** Pest o Larastan escono con una versione incompatibile con la mia, oppure il progetto deve funzionare con PHP 8.3. In quel caso Pest tornerebbe alla versione 4.

## D-006 — Linguaggio del frontend (livello 0, frontend)

**Contesto.** Ho creato il frontend con la variante JavaScript del template React di Vite. Lo scopo del progetto è capire meglio React: come disegna la pagina, come resta veloce, come gestisce lo stato. Se imparassi TypeScript nello stesso momento, penserei al linguaggio e non a React.

**Opzioni valutate.**
- TypeScript subito: scartata per ora, perché aggiunge configurazione e tipi quando non ho ancora funzioni da descrivere con i tipi.
- JavaScript fino alla fine del Livello 1, poi passo a TypeScript: **scelta**.
- JavaScript senza passare a TypeScript: scartata, perderei i controlli sui tipi quando il progetto cresce.

**Decisione.** Il frontend è in JavaScript. Passo a TypeScript quando le funzioni di base del Livello 1 sono finite e prima di iniziare il Livello 2. Lo faccio come lavoro a parte, con una sua issue.

**Conseguenze.** Fino ad allora nessuno controlla i tipi. Per non perdere la descrizione dei dati, scrivo la forma delle risposte dell'API in commenti JSDoc vicino al codice che le usa. Quando passo a TypeScript, quei commenti diventano tipi. Tengo semplici i componenti nuovi, così il passaggio costa meno lavoro.

**Rivalutare se.** Il frontend cresce più in fretta del previsto, oppure saltano fuori errori di tipo che TypeScript avrebbe evitato.

**Aggiornamento del 12 dicembre 2026.** La strategia per il passaggio (versione di TypeScript, ordine delle issue, strumenti) è scritta in D-020 (issue #188).

**Aggiornamento del 20 dicembre 2026 (issue #210).** I file di `frontend/src` sono tutti `.ts` e `.tsx`, e ho tolto `allowJs`. Cosa ho fatto è scritto in D-020.

## D-007 — Strumenti di qualità e test del frontend (livello 0, frontend)

**Contesto.** Il frontend ha bisogno di tre cose: codice formattato sempre allo stesso modo, test automatici e fini di riga uguali sul mio computer e in CI (il fine riga è il carattere che chiude ogni riga: Windows e Linux lo scrivono in modo diverso). Il template di Vite non porta nessuna delle tre.

**Opzioni valutate.**
- Vitest per i test: **scelta**. Jest scartata: con Jest devo configurare due strumenti separati, uno per Vite e uno per i test, e molte cose sono doppie. Vitest usa la stessa configurazione di `vite.config.js` e lo stesso modo di trasformare i file ([documentazione](https://vitest.dev/guide/why)).
- Testing Library con jsdom per i componenti: **scelta**.

**Decisione.**
- **Prettier** alla versione esatta `3.9.10`, senza `^`. La [guida di installazione](https://prettier.io/docs/install) consiglia la versione esatta, perché anche una patch di Prettier può cambiare la formattazione. È l'unica dipendenza con la versione esatta. Le altre usano `^`, perché il lockfile fa comunque in modo che l'installazione sia sempre la stessa.
- **Regole di `frontend/.prettierrc`**, confrontate con i [valori di default](https://prettier.io/docs/options):
  - `semi: false` (default `true`) e `singleQuote: true` (default `false`) sono diverse dal default.
  - `trailingComma: "all"`, `printWidth: 80` ed `endOfLine: "lf"` sono uguali al default.
  - `endOfLine: "lf"` va d'accordo con i fini di riga che `.gitattributes` impone nel repository.
- **Vitest** con `vitest run` per il comando `test` (parte una volta sola) e `vitest watch` per `test:watch`. Configurazione in `frontend/vite.config.js`: `environment: 'jsdom'` e `setupFiles` per `src/test/setup.js`.
- **Testing Library**: nei test cerco gli elementi per ruolo con `getByRole`. La [documentazione](https://testing-library.com/docs/queries/byrole) la indica come query preferita, perché è vicina a come usa la pagina una persona. Controllo quello che vede l'utente, non come sono fatti dentro i componenti. Il `cleanup` dopo ogni test sta in `frontend/src/test/setup.js`.
- **Fini di riga LF**: `.gitattributes` nella radice con `* text=auto eol=lf` e `.editorconfig` con `end_of_line = lf`. La regola era in `backend/.gitattributes` e l'ho spostata nella radice, così vale per tutto il monorepo. Con `text=auto` Git salva i file di testo con LF ([manuale gitattributes](https://git-scm.com/docs/gitattributes)). Con `eol=lf` anche la cartella di lavoro li riceve con LF.

**Conseguenze.** Per aggiornare Prettier devo cambiare io la versione e riformattare i file. Per i file che hanno già CRLF uso `git add --renormalize .`, come dice il manuale di Git. `pnpm check` esegue in ordine lint (il controllo delle regole del codice), controllo della formattazione e test.

**Rivalutare se.** Aggiornare a mano la versione esatta di Prettier diventa un peso, oppure Vitest smette di usare la configurazione di Vite e conviene tornare a Jest.

## D-008 — Workflow di CI del frontend (livello 0, frontend)

**Decisione.**
- Le azioni sono bloccate con lo SHA del commit (un codice che indica una versione precisa), e il tag sta come commento (`actions/checkout` v7.0.1, `pnpm/setup` v3.1.2).
- Nessun filtro `paths`: il workflow parte su ogni PR. Quando il controllo diventerà obbligatorio nel ruleset (le regole del repository su GitHub), una PR che non tocca `frontend/` non produrrebbe quel controllo e non potrei fare il merge. Costo: un run in più sulle PR di sola documentazione.
- Node 22, una major LTS (cioè con supporto lungo) (`runtime: node@22`). Nel log, `node --version` mostra la patch installata.
- Job `frontend`: è il nome del controllo da richiedere nel ruleset quando diventerà obbligatorio. Un nome diverso da quello del backend evita confusione in quel momento.

## D-009 — Workflow di CI del backend (livello 0, backend)

**Decisione.**
- Le azioni sono bloccate con lo SHA del commit, come in D-008.
- Nessun filtro `paths`, per lo stesso motivo di D-008: il workflow parte su ogni PR.
- PHP 8.4, perché lo richiedono `composer.json` e Pest 5 (D-005). Ho messo `coverage: none`: la CI non crea il report di copertura dei test.
- I test giravano su SQLite in memoria, ma ora non è più così (superata da D-010: i test usano MySQL e l'estensione `pdo_mysql`).
- La APP_KEY di test sta in `phpunit.xml`, quindi i test non la leggono dal `.env`. Però il file `.env` deve esistere anche in CI: senza, phpdotenv (la libreria che legge il `.env`) dà un avviso e Pest lo mostra come warning. Per questo lo step `cp .env.example .env` crea il file prima di `composer check`.
- La cache di Composer usa come chiave l'hash di `composer.lock` (un codice che cambia quando cambia il file).
- Come primo controllo c'è `composer validate --strict`: guarda che `composer.json` sia valido e che il lockfile sia aggiornato rispetto a `composer.json`. È come `--frozen-lockfile` nel frontend.
- Il job si chiama `backend`, diverso da quello del frontend (D-008). Nomi diversi evitano confusione quando i controlli diventeranno obbligatori nel ruleset.

## D-010 — Database dei test: MySQL (livello 1)

**Contesto.** Il template di Laravel fa girare i test su SQLite in memoria (D-009). Il progetto però usa MySQL 8.4 in sviluppo (D-004), ed è anche il database previsto in produzione. I due database non si comportano allo stesso modo: i tipi di dati, la collation (le regole con cui si confrontano e si ordinano i testi), i vincoli e le funzioni SQL possono essere diversi. Quindi un test che passa su SQLite può fallire su MySQL. La scelta del database dei test l'avevo rimandata al Livello 1 (D-005).

**Opzioni valutate.**
- SQLite in memoria, come in `phpunit.xml` del template: scartata, perché è un database diverso da quello che uso davvero.
- MySQL 8.4 dedicato ai test (un database separato, ma lo stesso motore dello sviluppo): **scelta**.
- SQLite nei test in locale e MySQL solo in CI: scartata. Avrei di nuovo due motori, e un test verde in locale potrebbe diventare rosso in CI.
- Lo stesso database di sviluppo: scartata, perché i test ricreano le tabelle e cancellerebbero i miei dati locali.

**Decisione.** I test usano MySQL 8.4 con un database separato da quello di sviluppo (ad esempio `orarium_test`). In locale sta sullo stesso servizio Docker, in CI su un servizio MySQL equivalente.

**Conseguenze.**
- `phpunit.xml` punta a MySQL, e ho aggiornato D-009 di conseguenza.
- La CI avvia un servizio MySQL 8.4 con healthcheck (un controllo che dice se il database risponde).
- Il container deve creare `orarium_test` e dare i permessi all'utente dell'applicazione. In `compose.yaml`, `MYSQL_USER` ha permessi solo su `MYSQL_DATABASE`, quindi senza questo passo i test falliscono con "Access denied".
- I test sono più lenti di quelli su SQLite in memoria. Lo devo misurare con i primi test di integrazione.

**Rivalutare se.** Il tempo dei test in CI su MySQL rallenta in modo evidente il ciclo delle PR, oppure saltano fuori test che richiedono proprio SQLite.

## D-011 — Denaro in centesimi interi (livello 1)

**Contesto.** Il progetto salva dei prezzi: prima quelli degli ingredienti, poi quelli di ricette e ordini. Un errore di arrotondamento nei soldi si somma a ogni calcolo.

**Opzioni valutate.**
- Numero con la virgola (`float`, `double`): scartata, non è esatto (`0,1 + 0,2` non dà `0,3`).
- Colonna `DECIMAL(10,2)`: l'alternativa seria, perché è esatta e si legge bene in SQL. Scartata: il valore arriva a PHP come stringa e lo devo convertire a ogni lettura, mentre un intero si usa così com'è.
- Intero in centesimi (`price_cents`): **scelta**. È esatto e resta uguale nel database, in PHP e nel JSON. Svantaggio: devo convertirlo ai bordi (vedi Conseguenze).
- Una libreria per il denaro: scartata per ora, perché con una sola valuta non serve.

**Decisione.** Il prezzo è un numero intero non negativo, in centesimi, nella colonna `price_cents`. La colonna è un intero senza segno a 32 bit (arriva a circa 42,9 milioni di euro). Il valore è il prezzo di una unità (`unit`) dell'ingrediente: per la farina venduta al chilo, `120` vale 1,20 € al chilo. C'è una sola valuta: l'euro.

**Conseguenze.**
- Converto solo ai bordi: quando entra un prezzo (euro inseriti → centesimi) e quando lo mostro (centesimi → euro). Nel database il valore non si legge a occhio, e ogni punto di ingresso e di uscita deve convertire: se dimentico la conversione, il prezzo è sbagliato di cento volte.
- Controllo che sia un intero non negativo nelle Form Request (#40), cioè le classi di Laravel che controllano i dati in arrivo.
- Nel frontend mostro la virgola come separatore dei decimali e due cifre dopo la virgola.
- **Limite**: un prezzo più piccolo di un centesimo non si può salvare. La farina a 120 centesimi al chilo costa circa 0,12 centesimi al grammo, quindi non posso salvare un prezzo al grammo. Il prezzo resta per unità di `unit`. Il costo di una ricetta, che calcola la quantità usata, dovrà avere una regola di arrotondamento. La scrivo quando arriverà la tabella delle ricette, non adesso.

**Rivalutare se.** Mi servono più valute, oppure prezzi più piccoli di un centesimo per unità. In quel caso valuto una precisione più fine, per esempio millesimi di centesimo in una colonna `price_milli_cents`: è più scomoda, ma non perde niente.

## D-012 — Paginazione dell'elenco degli ingredienti (livello 1)

Registrata il 26 novembre 2026, dopo la PR #84 (6 novembre, issue #83).

**Contesto.** L'elenco restituiva tutte le righe. Con 20.000 righe la richiesta costava 574,3 ms e 1.325,1 KB (`docs/PERFORMANCE.md`), e il frontend le mostrava tutte. La guida [Eloquent API Resources](https://laravel.com/docs/13.x/eloquent-resources#pagination) di Laravel suggerisce `paginate()`, che aggiunge `meta` e `links` alla risposta.

**Opzioni valutate.**
- Nessuna paginazione: scartata, è il caso misurato sopra.
- `simplePaginate()`: scartata. Non conta le righe e non dà `last_page`, quindi la pagina non potrebbe scrivere «Pagina N di M».
- `paginate()`: **scelta**. Costo: una query di conteggio a ogni richiesta.

**Decisione.** L'API accetta `page` e `per_page`. `per_page` vale 50 se non lo indico e può andare da 1 a 100, altrimenti la risposta è 422 (errore di validazione). L'ordine è per `id`. La risposta ha `data`, `links` e `meta`, e `withQueryString()` tiene `search` e `per_page` nei link (test: `IngredientPaginationTest`, «it keeps the search text and per_page in the pagination links»). Il massimo di 100 impedisce che una sola richiesta scarichi l'intera tabella. Il motivo non l'avevo scritto allora e l'ho ricordato dopo (25 novembre 2026).

**Conseguenze.**
- Una query di conteggio a ogni richiesta: 2,12 ms sull'elenco e 4,74 ms sulla ricerca, contro 1,99 e 2,78 ms per le prime 50 righe. Nella ricerca il conteggio costa più delle righe.
- L'indirizzo senza parametri passa da 20.000 righe a 50: le misure di prima e di dopo non si possono confrontare alla pari.
- Il frontend usa solo `meta.current_page` e `meta.last_page`, non `meta.total`.
- Tra la PR #84 e la PR #86, che aggiunge il paginatore, l'elenco mostra solo le prime 50 righe e non c'è modo di vedere le altre. L'ho accettato: non c'è ancora un deploy.
- Non misurato: `per_page=100`, e il costo del conteggio su tabelle più grandi di 20.000 righe.

**Rivalutare se.** La pagina smette di mostrare il numero di pagine (allora `simplePaginate()` evita il conteggio), il conteggio pesa troppo su tabelle più grandi, oppure serve una pagina con più di 100 righe.

## D-013 — Attesa di 300 ms prima della ricerca (livello 1)

Registrata il 26 novembre 2026, dopo la PR #93 (24 novembre, issue #92).

**Contesto.** Ogni tasto nel campo di ricerca faceva partire una richiesta all'API: scrivendo «farina» ne partivano 6 (`docs/FRONTEND-PERF.md`). Le risposte in ritardo le scartavo già, ma le richieste partivano lo stesso.

**Opzioni valutate.**
- Nessuna attesa: scartata. È il caso misurato sopra: 6 richieste per «farina».
- Attesa di 300 ms dall'ultimo tasto: **scelta**. Costo: la lista arriva circa 314 ms dopo l'ultimo tasto.
- Altri valori di attesa: non li ho confrontati. La misura scrive senza pause e non può dire quale ritardo sia migliore.

**Decisione.** Il campo di ricerca cambia subito il testo che si vede (`search`). La richiesta usa un secondo valore (`debouncedSearch`), che si aggiorna solo dopo 300 ms senza tasti, con `clearTimeout` nella pulizia dell'effetto (il codice che React esegue per togliere il timer vecchio). Il ritorno alla pagina 1 sta dentro il timer e non in `onChange`: nell'altro modo la pagina cambiava a ogni tasto e partiva una richiesta prima dell'attesa. Il controllo `if (search !== debouncedSearch)` evita il ritorno a pagina 1 quando il timer del montaggio scatta senza che il testo sia cambiato: senza, il test D è rosso con 3 chiamate invece di 2. I 300 ms sono più lunghi della pausa di 100 ms tra due modifiche e più corti di un'attesa che sembri lenta (commento del test B). È una scelta mia, non un risultato misurato.

**Conseguenze.**
- Richieste scrivendo «farina»: da 6 a 1, in tutte le corse (`docs/FRONTEND-PERF.md`).
- Tempo dal tasto `f` alla lista: da 78,8 a 392,9 ms, cioè circa 314 ms in più, coerenti con i 300 ms.
- Il test B controlla il valore esatto: nessuna richiesta a 299 ms, una a 300 ms. Se cambio l'attesa devo cambiare anche il test.
- Non misurato: il risparmio sul server, e l'effetto con una digitazione reale, con pause diverse.
- Test non scritti: lo smontaggio del componente con un timer ancora in corso, e il testo riportato uguale entro l'attesa.

**Rivalutare se.** La ricerca sembra lenta a chi la usa, una misura con una digitazione reale mostra un valore migliore, oppure il costo della richiesta sul server diventa evidente e giustifica un'attesa più lunga.

## D-014 — Dependabot e politica delle versioni (livello 1)

Registrata il 26 novembre 2026, dopo la PR #126 (25 novembre, issue #125). Il file `dependabot.yml` è nato con la PR #98.

**Contesto.** Dependabot è il bot di GitHub che controlla le dipendenze. Fa due cose diverse: gli avvisi di sicurezza e le proposte di aggiornamento di versione. Il 4 novembre le proposte di versione erano spente di proposito. Quando le ho accese senza regole, il bot ha aperto una PR per ogni pacchetto: dieci unite in una notte, con un massimo predefinito di 5 PR aperte per ecosistema ([riferimento delle opzioni](https://docs.github.com/en/code-security/reference/supply-chain-security/dependabot-options-reference)). Due proposte non andavano bene: MySQL 26.7.0 (#99) e Redis 8.10.2 (#102).

**Opzioni valutate.**
- Solo avvisi di sicurezza, con gli aggiornamenti di versione spenti (la scelta del 4 novembre): scartata il 25 novembre. Voglio avvicinarmi a un progetto aziendale e vedere tutto il flusso.
- Settimanale, una PR per pacchetto (la configurazione della PR #98): scartata, fa troppo rumore.
- Mensile, con un gruppo per le minor e le patch: **scelta**.
- MySQL e Redis lasciati liberi: scartata. I salti di versione non sono innocui, come mostrano i due punti sotto.

**Decisione.** Intervallo mensile per tutti gli ecosistemi (frontend, benchmark, backend, GitHub Actions, Docker Compose). Gruppo `minor-and-patch` per npm in `/frontend` e per Composer in `/backend`: gli aggiornamenti piccoli (minor e patch) stanno in una PR sola, mentre le major, cioè quelli grandi, restano PR singole. Per `docker-compose` uso `ignore` su MySQL (major) e su Redis (minor e major).
- **MySQL resta su 8.4.x.** La pagina «Upgrade Paths» di MySQL 26.7 dice che una versione sequenziale può entrare nel primo ramo a calendario solo dalla 9.7.x LTS: il passo previsto è da 8.4.11 LTS a 9.7.2 LTS.
- **Redis resta su patch 8.2.x.** Le note della 8.10 si confrontano con la 8.8 e non dicono niente sulla compatibilità dei dati con versioni più vecchie (nuova codifica «compact hashes»). La CI del backend non avvia Redis, quindi una PR verde non prova niente su Redis. Le note della 8.2 segnano 8.2.8 e 8.2.9 come SECURITY: le patch vanno seguite.
- **Revisione di una PR di Dependabot.** La unisco solo se la CI è verde sul commit attuale e il diff riguarda solo il pacchetto e le sue dipendenze dirette. Se si muovono altri pacchetti (Composer lo fa a cascata), li scrivo nel corpo del messaggio di squash, cioè il commit unico che nasce dal merge. Se due PR toccano lo stesso lockfile, aspetto il rebase automatico (il bot rifà la PR sopra la versione più recente del ramo principale), oppure scrivo `@dependabot rebase`.

**Conseguenze.**
- Il contenitore Redis in esecuzione non cambia finché non lo ricreo: l'immagine nuova arriva alla prossima ricreazione.
- Playwright (PR #103) è rimasto fermo fino alla release `v0.1.0` e l'ho unito il 26 novembre 2026, da 1.64.1 a 1.65.1, perché cambia il Chromium con cui faccio le misure. Le misure del Livello 1 restano quelle fatte con Chromium 156.0.8078.4. Il 26 novembre 2026 ho rifatto la misura finale del Livello 1 con il Chromium nuovo, che da `page.json` risulta 159.0.8154.6, come nelle note del rilascio 1.65.1. Rispetto alla serie con Chromium 156 le mediane (il valore che sta in mezzo a una serie di misure) non cambiano in modo interpretabile (vedi `FRONTEND-PERF.md`, sezione dell'issue #138). Le misure del Livello 2 le confronto con questa serie.
- Gli avvisi di sicurezza restano come prima.

**Non verificato.** Se esiste l'immagine `mysql:9.7` e quali sono le date di supporto di 8.4 e 9.7. Le note di Redis 8.2.10: non erano sulla pagina che ho letto.

**Rivalutare se.** Esce una MySQL 9.7 LTS con immagine e date di supporto verificate (il passaggio sarà un lavoro a parte, con il backup del volume e un ramo di prova), la serie 8.2 di Redis finisce il supporto o le note dicono qualcosa sulla compatibilità dei dati, oppure il rumore delle PR resta alto anche con i gruppi.

## D-015 — Il paginatore dentro un `<nav>` con etichetta (livello 1)

Registrata il 26 novembre 2026, con l'issue #142.

**Contesto.** Il paginatore (il testo «Pagina N di M» e i pulsanti Indietro e Avanti) non era un punto di riferimento (*landmark*) della pagina: cioè una zona che uno screen reader, il programma che legge la pagina ad alta voce, può far raggiungere direttamente. Nell'esercizio 01 del laboratorio (`accessibilita/01-punti-di-riferimento`, in orarium-lab) ho letto la guida del W3C sui landmark, la pagina MDN su `<nav>` e la pagina Pagination di Bootstrap. Il W3C porta come esempio due gruppi identici di controlli di paginazione, sopra e sotto una tabella, ognuno in una regione di navigazione con la stessa etichetta. Bootstrap consiglia un `<nav>` che avvolge la paginazione, con un `aria-label` descrittivo. Le tre pagine parlano di collegamenti; il paginatore di Orarium ha due pulsanti.

**Opzioni valutate.**
- `<nav aria-label="Paginazione">` intorno al testo e ai due pulsanti: **scelta**.
- Nessun `<nav>`, il paginatore resta com'è: scartata.
- Collegamenti con indirizzi veri (per esempio `?page=2`) dentro il `<nav>`, con `aria-current="page"` sulla pagina corrente: scartata per ora. Cambia il comportamento della pagina e i test, e prima mi serve un esercizio nel laboratorio su `aria-current`.

**Decisione.** `Pagination` restituisce un `<nav aria-label="Paginazione">` che contiene il testo e i due pulsanti. L'etichetta non ripete la parola «navigazione», come chiede il W3C: lo screen reader aggiunge il ruolo da solo. Il motivo è mio: «come dice la documentazione».

**Conseguenze.**
- `Pagination.test.jsx` ha un test che cerca la navigazione per ruolo e nome e controlla che i due pulsanti ci siano dentro. L'ho visto fallire prima della modifica. I test che c'erano già cercano i pulsanti per ruolo e nome e non sono cambiati.
- Nella pagina c'è un solo `<nav>`: secondo il W3C l'etichetta non sarebbe obbligatoria. C'è comunque, perché Bootstrap la consiglia per ogni paginazione.

**Non verificato.** Come lo legge uno screen reader: non l'ho provato con uno screen reader vero. Se l'aspetto della pagina cambia: non l'ho guardato nel browser. Le pagine che ho letto descrivono collegamenti, non pulsanti.

**Rivalutare se.** Il paginatore diventa una lista di collegamenti con indirizzi (allora serve `aria-current="page"`), oppure una prova con uno screen reader mostra che questa struttura non aiuta.

## D-016 — Dove pubblicare: Laravel Cloud, piano Starter (deploy)

Decisa il 1 dicembre 2026, registrata il 10 dicembre 2026 (issue #152), dopo il primo deploy (2 dicembre, commit `679e3e7`).

**Contesto.** Faccio il primo deploy (cioè metto online l'applicazione) prima di passare a TypeScript (D-006) e prima del Livello 2. Orarium usa PHP, Laravel e MySQL ed è un progetto da mostrare: mi serve un link che funzioni, con dati finti. Il mio vincolo è non spendere tanto.

**Opzioni valutate.** Ho letto le pagine dei fornitori tra il 3 novembre e il 1 dicembre 2026. I prezzi possono essere cambiati.
- Render, piano gratuito ([articolo](https://render.com/articles/platforms-with-a-real-free-tier-for-developers-in-2026)): scartato. Il servizio si spegne dopo 15 minuti senza visite, e il database gratuito è solo PostgreSQL e scade dopo 30 giorni. A pagamento parte da 7 $/mese.
- Forge: scartato. Costa da 12 $/mese più il server, e i backup ci sono solo nel piano Business (39 $/mese).
- Fly.io: scartato. PostgreSQL gestito da 38 $/mese (pagina scritta dal fornitore, prezzi del 28 settembre 2026).
- Vercel: scartato. PHP non è un runtime ufficiale (il runtime è l'ambiente in cui gira il codice).
- Il computer di casa: scartato. Dovrebbe restare sempre acceso e metterebbe a rischio la mia rete di casa.
- Laravel Cloud, piano Starter ([prezzi](https://laravel.com/cloud/docs/pricing)): **scelto**.

**Decisione.** Pubblico su Laravel Cloud, piano Starter: 5 $/mese più il consumo, con 5 $ di crediti d'uso inclusi e il primo mese gratuito (fino al 31 dicembre). Cloud chiede i dati di pagamento anche per il mese gratuito.
- **Limite di spesa:** 10 $, con «Stop compute at the limit». Se lascio tutto sempre acceso il tetto teorico è più alto (app fino a 7 $/mese, database fino a 8,30 $/mese, backup 0,12 $ per GiB al mese): arrivato al limite, il calcolo si ferma.
- **Applicazione** `orarium-api`, cartella `/backend`, EU Central (Francoforte), Flex 512 MiB e 1 vCPU, scale to zero dopo 5 minuti (cioè l'app si spegne se per 5 minuti nessuno la visita). Ho scelto PHP 8.4, la stessa versione della CI.
- **Database:** Laravel MySQL 8.4 ([documentazione](https://laravel.com/cloud/docs/resources/databases/laravel-mysql)), Flex 512 MiB, 5 GiB, scale to zero dopo 5 minuti, backup giornalieri tenuti per 7 giorni, ridimensionamento automatico spento, endpoint pubblico spento (non si raggiunge da internet). Le credenziali le mette Cloud. La `APP_KEY` l'ho generata in locale e non è mai nel repository.
- **Deploy:** push to deploy spento (cioè il deploy non parte da solo a ogni push), accesso al repository in sola lettura, controlli di salute su `/up` per l'avvio e la disponibilità ([documentazione](https://laravel.com/cloud/docs/health-checks.md)). Ho lasciato i comandi di build e di deploy ai valori predefiniti: `php artisan optimize` non l'ho aggiunto di proposito, e la baseline su Cloud è misurata con i comandi predefiniti, senza `optimize` (vedi `PERFORMANCE.md`).
- **Frontend:** non su Cloud, che non ha un tipo di applicazione per siti statici. La scelta è GitHub Pages.

**Conseguenze.**
- Il primo deploy è riuscito in 1 minuto e 6 secondi. `/up`, `/api/v1/health` e `/api/v1/ingredients` rispondono 200. `X-Powered-By` non compare nelle intestazioni, e l'intestazione CORS (quella che dice quali siti possono chiamare l'API) contiene solo l'origine del frontend (PR #149).
- Il traffico passa da Cloudflare, e il cookie `__cf_bm` è di Cloudflare, non della mia applicazione.
- Con lo scale to zero il primo visitatore dopo una pausa aspetta di più: in due osservazioni a freddo l'app ha impiegato 485 e 665 ms a rispondere dopo la connessione sicura, contro circa 61 ms a caldo (vedi `PERFORMANCE.md`).
- Le misure su Cloud e quelle locali non si possono confrontare tra loro.

**Non verificato.** Se i 5 $ fissi del piano contano nel limite di 10 $: vedi l'aggiornamento del 31 dicembre 2026 più sotto. Il consumo reale: vedi l'aggiornamento del 31 dicembre 2026 più sotto. Il limite di richieste per IP e l'intestazione HSTS (quella che dice al browser di usare sempre HTTPS): la documentazione che ho letto il 1 dicembre dice che il limite c'è dal piano Growth, un articolo dell'8 luglio 2026 dice che è attivo di default, e le intestazioni che ho visto non mostrano né HSTS né limiti. Se OPcache (la cache che tiene pronto il codice PHP già compilato) è attiva nel server web. Perché l'app resta sveglia oltre i 5 minuti impostati: non l'ho capito.

**Rivalutare se.** Il consumo reale supera il limite di 10 $ o i crediti inclusi. La protezione dagli abusi del piano Starter non basta per un link pubblico. Il Livello 2 richiede un dominio proprio (i cookie di sessione dell'autenticazione chiedono lo stesso dominio principale per frontend e backend). Il risveglio dopo una pausa è troppo lento per chi apre il link.

**Aggiornamento del 31 dicembre 2026.** Ho guardato le pagine Usage e Billing di Cloud.

**Provato il 31 dicembre 2026.** Il periodo è dal 1 al 31 dicembre, piano Starter, e la pagina Usage si aggiorna ogni ora. La spesa corrente è 0,76 $. Il database costa 0,72 $: 0,58 $ per lo spazio (4,8 GB), 0,08 $ per il calcolo (7,3 ore) e 0,06 $ per i backup (0,5 GB). L'applicazione costa 0,04 $ (4 ore di CPU, Flex 1 vCPU e 512 MiB). Nella pagina Billing il limite di spesa è 10 $: la spesa è 0,76 $ (8%), restano 9,24 $ e il limite si azzera il 31 dicembre. Il portafoglio «Usage credits» mostra 5,00 $ su 5,00 $, con la scritta «Usage, not the plan fee», e si azzera tra 3 giorni.

**Non verificato.** Perché i crediti si azzerano tra 3 giorni, mentre il periodo e il limite finiscono il 31 dicembre. Perché i crediti sono ancora interi con 0,76 $ di spesa. Quando finisce il primo mese gratuito e quanto mi verrà addebitato a gennaio: non l'ho trovato. Se i 5 $ fissi del piano entreranno nella spesa del limite: a dicembre non ci sono. Se lo spazio del database si paga per quello che uso o per quello che ho riservato (5 GiB).

## D-017 — Rilascio: avvio manuale, approvazione e API di Cloud (deploy)

Decisa il 10 dicembre 2026 (issue #160).

**Contesto.** Su Cloud il deploy parte dal pulsante Deploy del pannello (D-016): nessuna approvazione e nessun controllo dopo. Voglio un rilascio che controlli la CI, mi chieda di approvare e verifichi `/up`.

**Opzioni valutate.** Ho letto la documentazione di Cloud e di GitHub il 9 e il 10 dicembre 2026.
- Push to deploy di Cloud: scartato. Pubblica a ogni merge su `main`, senza approvazione e senza controlli miei. In D-016 l'ho lasciato spento.
- Deploy hook di Cloud (un indirizzo web che, se lo chiamo, avvia il deploy): scartato. Accetta `commit_hash`, quindi potrebbe pubblicare proprio il commit del run, ma la richiesta non restituisce lo stato e per aspettare l'esito dovrei cercare il deploy nell'elenco. Il suo indirizzo è una credenziale che avvia deploy, e la documentazione dice solo che si può rigenerare: non ha permessi né scadenza che io possa impostare, mentre il token dell'API sì.
- Avvio a ogni merge su `main`, con approvazione: scartato. Anche un merge di sola documentazione mi chiederebbe un'approvazione.
- API di Cloud, avviata da un workflow manuale: **scelto**.

**Decisione.** Il workflow `deploy.yml` parte a mano (`workflow_dispatch`) da `main`.
- Il primo job, senza segreti, controlla che i job `backend` e `frontend` siano riusciti su quel commit.
- Il job di rilascio usa l'ambiente GitHub `production`: il revisore sono io, il bypass degli amministratori è spento, e può partire solo da `main`. «Prevent self-review» è spento, perché il progetto lo gestisco da solo.
- Il job controlla che `main` non sia avanzato dopo l'avvio, avvia il deploy con `POST /environments/{environment}/deployments` e un `Idempotency-Key` (una chiave che evita di avviare due volte la stessa richiesta), e confronta il `commit_hash` della risposta con il commit del run. Poi legge lo stato con `GET /deployments/{deployment}` ogni 10 secondi, per al massimo 10 minuti, e controlla che `/up` risponda 200.
- Il token di Cloud è un segreto dell'ambiente: permessi `deployment.create` e `environment.view`, accesso solo all'ambiente `production` di `orarium-api`, scadenza il 10 giugno 2027. L'identificatore dell'ambiente e l'indirizzo dell'app sono segreti dell'ambiente, non variabili: il passaggio di controllo stampa nel log i valori di `env` (l'ho visto con `REPO` e `SHA`), e il repository è pubblico. L'indirizzo dell'app resta un valore pubblico: il segreto lo tiene solo fuori dai log.
- Il workflow non stampa mai una risposta dell'API: la risposta dell'ambiente include le variabili d'ambiente con i loro valori.

**Conseguenze.**
- L'API di avvio non ha parametri per scegliere il commit, e la pagina non dice quale prenda. Per questo il job controlla che `main` non sia cambiato e confronta il `commit_hash`.
- Con «Prevent self-review» spento, l'approvazione è un controllo che faccio io su me stesso, non la revisione di un'altra persona.
- Il token scade il 10 giugno 2027.

**Provato il 10 dicembre 2026.** Il rifiuto dell'approvazione ferma il job. L'API risponde 201 e non 200: l'ho scoperto nella corsa 3, che ha pubblicato il deploy ma è finita in errore, e l'ho corretto (#165). La corsa 4 ha completato avvio, attesa fino a `deployment.succeeded`, confronto del `commit_hash` e `/up` a 200. Il permesso `contents: read` basta per leggere i controlli, l'identificatore copiato con «Copy ID» era quello dell'ambiente, e l'API ha pubblicato il commit attuale di `main`. Nel log i valori di `env` dell'indirizzo e dell'identificatore sono `***`.

**Non verificato.** Se `environment.view` permette di leggere i valori delle variabili d'ambiente: l'attesa usa quel permesso e funziona, ma non ho mai letto la risposta dell'ambiente. Cosa pubblicherebbe l'API se `main` avanzasse tra il controllo e la chiamata. Come risponde l'API con `202`. Una build fallita e un'attesa oltre i 10 minuti.

**Rivalutare se.** Il deploy fallisce per un motivo che i controlli del workflow non vedono. Lavoro con altre persone: in quel caso accendo «Prevent self-review». Il token viene compromesso: lo revoco e ne creo un altro.

## D-018 — Dati della demo: un elenco scritto a mano (deploy)

Decisa il 10 dicembre 2026 (issue #172).

**Contesto.** Il database di produzione su Cloud è vuoto: il 2 dicembre `GET /api/v1/ingredients` ha risposto con `data` vuoto. Per una demo che si possa guardare servono ingredienti con nomi leggibili e prezzi credibili. L'unico seeder che c'è, `IngredientSeeder` (un programma che riempie il database di dati), inserisce 20.000 righe casuali con nomi ripetuti e si rifiuta di girare in produzione.

**Opzioni valutate.**
- Usare `IngredientSeeder` in produzione: scartato. Si rifiuta di girare in produzione, e anche togliendo il blocco una pagina della demo mostrerebbe lo stesso nome molte volte con prezzi casuali.
- Cambiare `IngredientSeeder` per produrre poche righe: scartato. I numeri del Livello 1 li ho misurati su quelle 20.000 righe con un seme fisso: cambiarlo renderebbe quelle misure non ripetibili.
- Leggere i prezzi da una fonte esterna con il codice del seeder: scartato. Open Prices ha pochi prezzi italiani per queste voci (vedi sotto), i dati cambiano da un giorno all'altro e il seeder non darebbe più gli stessi risultati. In più la licenza ODbL darebbe obblighi sui dati copiati.
- Un seeder nuovo con un elenco scritto a mano: **scelto**.

**Decisione.** `DemoIngredientSeeder` ha un elenco fisso di 80 ingredienti: tutte le combinazioni di nome base e variante di `IngredientSeeder`, ognuna con un nome diverso. Ogni riga ha nome, unità e prezzo in centesimi per unità (D-011).
- Le unità sono quelle di `IngredientSeeder`, tranne dove il prezzo al grammo sarebbe sotto il centesimo: lì ho messo il chilo. Solo la vaniglia resta al grammo.
- Il seeder inserisce le righe con `Ingredient::create`, una per volta. Se la tabella `ingredients` non è vuota si ferma con un errore e non inserisce niente, quindi se lo lancio due volte non crea doppioni.
- Gira anche in produzione, con `php artisan db:seed --class=DemoIngredientSeeder --force`.
- Con 80 righe e 50 ingredienti per pagina (D-012) la demo ha due pagine: 50 e 30.

**Da dove vengono i prezzi.** Sono indicativi e non sono un listino. Un elenco ufficiale completo non l'ho trovato: la rilevazione del Comune di Vicenza elenca i prodotti senza prezzi, il report dei mercati rionali di Potenza copre ortofrutta, carne e formaggi, e i listini all'ingrosso delle Camere di Commercio non hanno burro, latte, zucchero, miele o cacao. Il 10 dicembre 2026 ho controllato quello che potevo.
- **Open Prices** (licenza ODbL), interrogata con l'API per i negozi italiani: farina, 8 prezzi, mediana 1,00 €/kg; burro, 1 prezzo, 12,95 €/kg; latte, 55 prezzi, mediana 1,45 €/l; cioccolato fondente, 11 prezzi, mediana 18,76 €/kg; miele, 1 prezzo, 12,38 €/kg; olio extra vergine, 9 prezzi, mediana 9,69 €/l. Per lo zucchero i 3 prezzi trovati vanno da 0,99 a 73,75 €/kg e non li ho usati. Non copio i dati: li ho solo guardati per scegliere i numeri, e la fonte è citata qui.
- **Classifica dei burri del supermercato**, 30 ottobre 2026: 12 burri da 10,32 a 27,92 €/kg, mediana 15,50 (calcolata da me).
- **Listino n. 15 della Camera di Commercio di Firenze**, 13-26 luglio 2026, prezzi all'ingrosso: farina «00» per pasticceria 0,55 €/kg, semola 0,50 €/kg, mandorle sgusciate della California 9,00-9,50 €/kg, pistacchi della California 12-14 €/kg.

Ho messo: farina «00» 1,00 €/kg, burro 14,00 €/kg, cioccolato fondente 19,00 €/kg, miele millefiori 12,00 €/kg, olio extra vergine 9,00 €/l. Il latte è a 1,60 e 1,50 €/l. Il cioccolato al latte e bianco, il miele di acacia e i pistacchi sono stime che ho tenuto vicine a questi valori. Tutti gli altri prezzi sono stime mie.

**Conseguenze.**
- I prezzi della demo sono verosimili, non esatti, e il commento nel seeder lo dice.
- L'elenco ripete i nomi di `IngredientSeeder`, ma non li legge: se cambio uno dei due, l'altro non si aggiorna.
- Il seeder non si può rilanciare su una tabella piena. Per rifare i dati devo prima svuotarla.

**Provato il 10 dicembre 2026.** `composer check` passa: stile e analisi statica senza errori, 58 test e 722 asserzioni, di cui 5 nuovi per questo seeder (tutte le righe inserite, nomi diversi, unità e prezzi validi, rifiuto con la tabella piena, esecuzione in produzione).

**Non verificato.** Che il seeder giri sulla console dei comandi di Cloud: finora l'ho provato solo nei test. La data dei prezzi di Open Prices: il comando non la stampava. Se la categoria `en:milks` contiene solo latte vaccino. I prezzi di cioccolato al latte, cioccolato bianco, miele di acacia, pistacchi, vaniglia, cacao, gelatina e spezie: sono stime e non ho una fonte. Quanti prezzi italiani ha Open Prices oltre a questi, perché ho guardato solo sette categorie.

**Rivalutare se.** Trovo un listino completo per quelle voci. La demo mostra un prezzo che a un lettore del settore sembra sbagliato. Cambia il modello degli ingredienti o l'unità di misura.

## D-019 — Protezione dagli abusi dell'API pubblica (deploy)

Decisa il 10 dicembre 2026 (issue #176) e messa in produzione lo stesso giorno.

**Contesto.** Prima di dare a qualcuno l'indirizzo della demo ho riletto il codice. `Route::apiResource('ingredients', ...)` espone anche creazione, modifica e cancellazione, senza autenticazione (che arriva con il Livello 2) e senza nessun limite di richieste: chi conosce l'indirizzo può aggiungere, cambiare o cancellare gli ingredienti, anche gli 80 della demo (D-018). Nel codice del frontend non c'è nessuna chiamata di scrittura: usa solo `GET`. In D-016 avevo già scritto che la protezione dagli abusi del piano Starter non basta per un link pubblico.

**Cosa fa già Cloud.** Ho letto la documentazione di Cloud il 10 dicembre 2026.
- DDoS (tante richieste insieme per mettere giù il sito) e WAF (un filtro che blocca le richieste pericolose, con le regole OWASP) sono attivi su ogni piano.
- Il blocco dei percorsi (`/.env`, `/.git`, `/phpinfo.php` e simili) risponde 404 al bordo, cioè prima che la richiesta arrivi alla mia app, ed è sempre attivo sul dominio `laravel.cloud`: gli scanner non possono svegliare un ambiente a riposo.
- Il limite di richieste al bordo (100 al minuto per IP) è indicato per i piani Growth e Business. Un articolo di Cloud dell'8 luglio 2026 dice invece che il limite predefinito è attivo su ogni piano: le due fonti non concordano e non l'ho provato.
- HSTS è spento di default e si accende nel pannello. La documentazione dice che `X-Frame-Options` e `X-Content-Type-Options` sono impostati di default, ma nelle risposte che ho guardato il 2 dicembre non c'erano.
- Under Attack Mode è un interruttore manuale che dura 24 ore.

**Opzioni valutate.**
- Aggiungere l'autenticazione ora: scartato. È il Livello 2, e una demo di sola lettura non ne ha bisogno.
- Togliere le rotte di scrittura: scartato. L'API di scrittura è lavoro del Livello 1 e ha i suoi test.
- Contare sul limite di richieste di Cloud: scartato. Non so se sul piano Starter sia attivo.
- Passare a un piano più caro per avere il limite di Cloud: scartato, per il costo.
- Un'impostazione che rende l'API di sola lettura e un limite di richieste dentro Laravel: **scelto**.

**Decisione.**
- L'impostazione `API_READ_ONLY` (spenta di default) è letta da `config/api.php`. Un middleware (un pezzo di codice che controlla ogni richiesta prima del resto) sul gruppo `v1` risponde 405, con l'intestazione `Allow: GET, HEAD`, a ogni richiesta che non sia `GET` o `HEAD`. Con l'impostazione spenta l'API si comporta come prima.
- Un limitatore chiamato `api` consente 60 richieste al minuto per ogni indirizzo IP, ed è applicato con `throttle:api` al gruppo `v1`. Oltre il limite la risposta è 429. Il controllo `/up` è fuori dal gruppo e non è limitato.
- Il limite di 60 l'ho scelto guardando il frontend: ogni ricerca parte dopo 300 ms di pausa (D-013), quindi un uso normale resta molto sotto.

**Conseguenze.**
- `API_READ_ONLY=true` è impostata nell'ambiente `production` di Cloud dalla corsa 9 del workflow di rilascio, e le scritture ricevono 405. Se la variabile viene tolta, le scritture tornano aperte al rilascio successivo.
- In produzione la cache è `database` (`CACHE_STORE=database`): il conteggio delle richieste usa quel database, con una scrittura per richiesta.
- Con la sola lettura attiva, creare e modificare ingredienti dall'API non è possibile: finché non c'è l'autenticazione, questo vale anche per me.

**Provato il 10 dicembre 2026.** `composer check` passa: stile e analisi statica senza errori, 64 test e 866 asserzioni, di cui 6 nuovi. Tre sulla sola lettura: le letture funzionano, le scritture ricevono 405 e non toccano il database, e senza l'impostazione le scritture funzionano. Tre sul limite: la sessantunesima richiesta dello stesso indirizzo riceve 429, un altro indirizzo ha il suo conteggio, e `/up` non è limitato.

**Provato su Cloud il 10 dicembre 2026.** Dopo il deploy di `7038215`, 65 richieste di fila a `/api/v1/health` dal mio computer hanno ricevuto 60 risposte 200 e 5 risposte 429, in due prove. Con `API_READ_ONLY=true` salvata e un nuovo rilascio, `POST` e `PUT` con corpo vuoto ricevono 405 con `Allow: GET, HEAD` e `GET` riceve 200. Prima di salvare la variabile ricevevano 422. I dettagli sono in [DEPLOY.md](DEPLOY.md).

**Non verificato.** Se dietro il bordo di Cloud `$request->ip()` restituisce l'indirizzo del visitatore o quello del proxy: se fosse quello del proxy, il limite sarebbe condiviso da tutti i visitatori. Il telefono con i dati mobili non era bloccato mentre il mio computer lo era, ma può aver raggiunto un altro nodo di Cloud, quindi la prova non lo dimostra, e la documentazione di Cloud che ho letto non dice cosa restituisce `$request->ip()`. Se Cloud applica un limite di richieste sul piano Starter. Quanto pesa sul database il conteggio delle richieste. Come si comporta il frontend con le risposte 405 e 429. Se 60 richieste al minuto bastano a chi usa la demo: è una stima dal frontend, non una misura. `PATCH` e `DELETE` con la sola lettura attiva: su Cloud non li ho provati.

**Rivalutare se.** Un visitatore normale riceve 429. Arriva l'autenticazione del Livello 2: allora la sola lettura lascia il posto ai permessi. Il conteggio rallenta il database. Cambio piano di Cloud.

## D-020 — Migrazione del frontend a TypeScript: la strategia (typescript)

Decisa il 12 dicembre 2026 (issue #188). Questa decisione non cambia il codice: elenca le issue della migrazione, che vengono dopo.

**Contesto.** D-006 prevede la migrazione dopo il Livello 1 e prima del Livello 2. Il Livello 1 è chiuso (tag `level-01-optimized`, rilascio `v0.1.0`) e il primo deploy è fatto (D-016). Il frontend ha 7 file di codice in `frontend/src` (226 righe: `main.jsx`, `App.jsx`, `IngredientList.jsx`, `Pagination.jsx`, `api/ingredients.js`, `utils/formatPrice.js`, `utils/formatUnit.js`), 4 file di test (479 righe) e `test/setup.js`. I tipi dei dati li ho già scritti come commenti JSDoc, come prevedeva D-006: `Ingredient` e `IngredientPage` in `api/ingredients.js`. I pacchetti `@types/react` e `@types/react-dom` sono già tra le dipendenze di sviluppo. `pnpm check` esegue lint, controllo della formattazione e test, e la CI esegue `pnpm check` e `pnpm build` (D-008). Nel laboratorio ho studiato TypeScript in 18 lezioni, fino al tipo `unknown`, e ho migrato di prova `formatUnit.js` in una cartella fuori dai repository.

**Cosa ho verificato il 12 dicembre 2026.**
- Su npm `typescript@latest` è la 7.0.2. Le versioni 6.x sono la 6.0.2 e la 6.0.3.
- `typescript-eslint` 8.75.0 dichiara `typescript >=4.8.4 <6.1.0` e `eslint` `^8.57.0 || ^9.0.0 || ^10.0.0`: l'ESLint del progetto (10.x) è dentro questi limiti. La pagina «Dependency Versions» di `typescript-eslint` dà lo stesso intervallo per TypeScript e non nomina la versione 7.
- La configurazione di ESLint di oggi legge solo i file `**/*.{js,jsx}`.
- La pagina di TSConfig su `allowJs` dice che l'opzione «can be used as a way to incrementally add TypeScript files into JS projects by allowing the `.ts` and `.tsx` files to live along-side existing JavaScript files».
- La guida di Vite («env and mode», sezione «IntelliSense for TypeScript») descrive un file `vite-env.d.ts` in `src` che estende `ImportMetaEnv`, e avverte che un `import` in quel file rompe l'estensione dei tipi.

**Opzioni valutate.**

Versione di TypeScript:
- 7.0.2 (l'ultima): scartata per ora, perché `typescript-eslint` non la dichiara supportata.
- 7.0.2 senza `typescript-eslint`: scartata. Con la configurazione di oggi i file `.ts` e `.tsx` restano fuori dal lint, e con loro la regola `react-hooks` sui componenti migrati.
- 6.0.x con `typescript-eslint`: **scelta**.

Modo di migrare:
- Tutto in una pull request: scartata. I file da migrare hanno circa 700 righe in tutto, oltre le 400 che il [flusso di lavoro](WORKFLOW.md) indica per una PR, e rinomina e tipi starebbero nello stesso diff (l'elenco delle righe cambiate).
- Un file alla volta, subito: scartata. I file dipendono l'uno dall'altro, e senza gli strumenti pronti il primo `.ts` non verrebbe controllato.
- Prima gli strumenti, poi i file, da quelli senza dipendenze a quelli che ne hanno, con `.js` e `.ts` insieme grazie a `allowJs`: **scelta**.

**Decisione.**
- TypeScript 6.0.x, con la versione fissata. In `dependabot.yml` un `ignore` sulla major di `typescript`, come D-014 fa per MySQL e Redis. Passo alla 7 in un'issue a parte, quando `typescript-eslint` la dichiara supportata.
- `strict` (il controllo più severo dei tipi) acceso fin dal primo `tsconfig`: il codice è poco e non ho codice da proteggere con un'attivazione graduale.
- `allowJs` acceso durante la migrazione e tolto nell'ultima issue.
- Il controllo dei tipi è un passo di `pnpm check`, quindi della CI, separato dalla build: non so se `vite build` controlla i tipi.
- `typescript-eslint` per i file `.ts` e `.tsx`, con la configurazione della sua guida «Getting Started».
- Un file `vite-env.d.ts` per `import.meta.env.VITE_API_BASE_URL`.
- Il lavoro sta nel milestone `TypeScript`, in sei issue, una pull request ciascuna, in questo ordine:
  1. questa decisione (#188);
  2. gli strumenti: TypeScript, `tsconfig`, `vite-env.d.ts`, controllo dei tipi in `pnpm check` e nella CI, `typescript-eslint`;
  3. `utils/` e `api/`, con i tipi al posto del JSDoc;
  4. i componenti: `Pagination`, `IngredientList`, `App`, `main`;
  5. i test e `test/setup.js`;
  6. la pulizia: `allowJs` tolto e documentazione aggiornata (`CONVENTIONS.md`, `frontend/README.md`, il documento del Livello 1, D-006).
- Come si tipizza il corpo di `response.json()`, che è `any`, non è deciso: lo decido nell'issue 3 (asserzione `as`, oppure controllo a runtime partendo da `unknown`).

**Conseguenze.**
- Finché le issue non sono chiuse il frontend è in parte JavaScript e in parte TypeScript, e i file `.js` non vengono controllati.
- Con l'`ignore` attivo Dependabot non propone la 7: se mi dimentico di toglierlo, resto sulla 6 senza accorgermene.

**Non verificato.**
- Se le prove del laboratorio, fatte con TypeScript 7.0.2 e con il Playground, danno gli stessi risultati con la 6.0.3.
- Se `vite build` controlla i tipi.
- Se `typescript-eslint` funziona con la 7.0.2, anche fuori dall'intervallo dichiarato: non l'ho provato.
- I valori del `tsconfig`: li leggo dalla documentazione nell'issue 2.
- Quanto lavoro richiede la migrazione.

**Rivalutare se.** `typescript-eslint` dichiara il supporto a TypeScript 7 (e si passa alla 7), oppure tenere insieme `.js` e `.ts` crea più problemi di quelli che risolve.

**Aggiornamento del 12 dicembre 2026 (issue #192).** Ho installato gli strumenti.

**Decisione.**
- **Vite non controlla i tipi.** La guida di Vite (sezione «TypeScript» di «Features») dice: «Vite only performs transpilation on `.ts` files and does **NOT** perform type checking». Quindi il controllo è `tsc --noEmit`, nello script `typecheck`, e `pnpm check` lo esegue prima dei test.
- **Versioni.** TypeScript 6.0.3, esatta (`-E`), e `typescript-eslint` `^8.75.0`.
- **`tsconfig.json`.** `strict`, `allowJs`, `noEmit` e `include: ["src"]` vengono da questa decisione. `isolatedModules: true` e `skipLibCheck: true` vengono dalla guida di Vite, e `types: ["vite/client"]` dalla sezione «Client Types» della stessa guida. `target` (`ES2023`), `lib` (`["ES2023", "DOM"]`), `module` (`ESNext`), `moduleResolution` (`bundler`) e `jsx` (`react-jsx`) vengono dal template `template-react-ts` di Vite (la copia che ho letto il 1 dicembre 2026).
- **Il template di Vite non ha `strict`**, e in TypeScript 6.0 `strict` è acceso di default e `types` parte vuoto (annuncio di TypeScript 6.0: «`strict` is now `true` by default», «the default `types` value will be `[]`»). Scrivo `strict` lo stesso, così il file lo dice senza che serva conoscere i default, e `types` serve per `import.meta.env`.
- **`src/vite-env.d.ts`** dichiara `VITE_API_BASE_URL` come `string`.
- **`typescript-eslint`.** Un blocco `**/*.{ts,tsx}` in `eslint.config.js` con le regole `recommended` di ESLint e di `typescript-eslint`, più `react-hooks` e `react-refresh` come per i `.js` e i `.jsx`. La guida non dice come affiancarlo a un blocco già esistente: la scelta è mia.
- **Dependabot.** Un `ignore` sulla major di `typescript` per `/frontend`.

**Conseguenze.**
- `checkJs` resta spento: i file `.js` e `.jsx` si possono importare ma non vengono controllati.
- Il blocco di ESLint per i `.js` e i `.jsx` non è cambiato.

**Provato il 12 dicembre 2026.**
- `src/vite-env.d.ts`: con un file `.ts` che assegnava `VITE_API_BASE_URL` a un `number`, TypeScript ha dato errore. Poi ho cancellato il file.
- `typescript-eslint`: con un file `.tsx` con due errori voluti (un Hook di React chiamato dentro una condizione e un `any`), ESLint li ha segnalati tutti e due.

**Non verificato dopo l'issue 2.**
- Se `vite build` fallisce con un errore di tipo: la guida dice di no, non l'ho provato.
- Se Dependabot lascia davvero fuori la 7: lo vedrò al primo giro mensile.
- Cosa succede quando esce una TypeScript 6.1: l'`ignore` toglie solo la major, quindi Dependabot la proporrebbe nel gruppo `minor-and-patch`, mentre `typescript-eslint` 8.75.0 dichiara `typescript` `<6.1.0`. L'intervallo si può escludere anche con `versions`, che la pagina delle opzioni di Dependabot descrive.

**Aggiornamento del 13 dicembre 2026 (issue #199).** `formatUnit`, `formatPrice` e `fetchIngredients` sono diventati file `.ts`, uno per commit, con i tipi scritti nel codice al posto dei `@param {…}`, `@returns {…}` e `@typedef` del JSDoc. Le descrizioni in italiano sono rimaste come commento.

**Decisione.**
- **`response.json()` è `any`.** Passando il mouse su `json` in VS Code il tooltip dice `(method) Body.json(): Promise<any>`. Ho scelto l'asserzione `as IngredientPage`, in un solo punto e con un commento. Un controllo a runtime partendo da `unknown` cambierebbe il comportamento, perché oggi `body.data` e `body.meta` non vengono controllati, e l'issue non vuole cambi di comportamento. Non l'ho fatto.
- **`interface` per `Ingredient` e `IngredientPage`,** con `unit` limitato a `g`, `kg`, `ml`, `l` e `pc`. Nel progetto non c'è una regola su `type` e `interface`: ho seguito l'euristica del Handbook («usa `interface` finché non hai bisogno di funzionalità di `type`»). `formatUnit` accetta `string`, come diceva il JSDoc.

**Conseguenze.**
- Il corpo della risposta non è controllato a runtime.

**Provato il 13 dicembre 2026.**
- **Gli import con `.js` reggono.** `IngredientList.jsx` importa i tre file con l'estensione `.js` (`./api/ingredients.js`, `./utils/formatPrice.js`, `./utils/formatUnit.js`) e il test `ingredients.test.js` importa `./ingredients.js`. Dopo il rinomino in `.ts`, `vite build` e Vitest li trovano lo stesso. Per TypeScript, la pagina «Modules - Reference» (sezione «File extension substitution») dice: «TypeScript can resolve to a `.ts` or `.d.ts` file even if the module specifier explicitly uses a `.js` file extension». È una regola su come TypeScript trova i tipi. Da me i file che importano sono `.js` e `.jsx` e non vengono controllati (`checkJs` è spento), e Vite non controlla i tipi: quindi la regola non basta a spiegare perché build e test funzionano. Per Vite e Vitest non ho trovato niente nella guida «Features»: ho solo osservato che funziona.
- **Un errore che il JSDoc non vedeva.** `params.append('page', page)` passava un numero a un parametro che vuole una stringa, e TypeScript ha dato `TS2345`. Ora è `String(page)`. I test controllano l'URL (`page=2` e `page=1`) e passano senza modifiche.
- **I punti rimasti aperti dopo l'issue 2.** (1) Un errore di tipo voluto (`export const numero: number = 'testo'`, commit `f5e8681`, su una pull request in bozza chiusa senza unirla) ha fatto fallire la Frontend CI nel passo `pnpm check`, con `TS2322` ed exit 2 (run 49040352565). (2) Dopo l'unione del `dependabot.yml`, Dependabot ha aperto le pull request #194, #195, #196 e #197 e nessuna riguardava `typescript`. La #197 ha invece aggiornato `prettier`, che è fissato in modo esatto, quindi le versioni esatte vengono aggiornate. Non ho provato a togliere l'`ignore` per vedere se la 7 sarebbe comparsa.

**Non verificato dopo l'issue 3.**
- Se `vite build` fallisce con un errore di tipo: la CI si ferma prima, a `tsc`.
- Cosa succede quando esce TypeScript 6.1.

**Aggiornamento del 13 dicembre 2026 (issue #201).** `Pagination`, `IngredientList`, `App` e `main` sono diventati file `.tsx`, uno per commit.

**Decisione.**
- `Pagination`: le props (i dati che il componente riceve) sono descritte da un'`interface` (`PaginationProps`) con i commenti `/** … */` sopra i campi, come nell'esempio di «Using TypeScript» di React. Le descrizioni in italiano del JSDoc sono rimaste.
- `IngredientList`: `useState<Ingredient[]>([])`, con il tipo importato da `api/ingredients.ts` (`import … { type Ingredient }`), e `type Status = 'loading' | 'ready' | 'error'` per lo stato della richiesta, come fa la pagina di React per le unioni di stringhe.
- `App`: solo il rinomino.
- `main`: asserzione non-null (`!`) su `document.getElementById('root')`, perché il `div#root` è in `index.html` e perché la pagina di `createRoot` dice che con `null` React dà già l'errore «Target container is not a DOM element». `index.html` ora carica `/src/main.tsx`.

**Conseguenze.**
- L'asserzione non-null non cambia il codice che gira. Se qualcuno cambiasse l'id in `index.html`, TypeScript non se ne accorgerebbe e l'errore verrebbe da React all'avvio.
- Con `status` come unione, un errore di battitura in un confronto è un errore di `tsc`.

**Provato il 13 dicembre 2026.** Dopo ogni file `pnpm check` è passato (25 test). Dopo il rinomino di `IngredientList`, `useState([])` dava cinque errori (`TS2345` e quattro `TS2339`) con una sola causa: da `[]` TypeScript ricava `never[]` (una lista che non può contenere niente). Gli altri `useState` non davano errore, perché il tipo si ricava dal valore iniziale. Con un errore di battitura voluto (`'redy'`) `tsc` ha dato `TS2367`. In `main`, `document.getElementById('root')` è `HTMLElement | null` e `createRoot` non accetta `null` (`TS2345`). Dopo il rinomino in `.tsx`, build e Vitest trovano `./Pagination.jsx` e `./App.jsx`, e la build è passata anche con `index.html` che puntava ancora a `/src/main.jsx`, un file che non c'era più. Le build dopo `Pagination`, `App` e `main` hanno dato lo stesso nome di file JavaScript, con lo stesso hash, della build dopo l'issue 3: un indizio che il risultato non cambia, non una prova. `tsc` accetta l'import di `./styles/main.scss`. Ho avviato Docker, il backend e `pnpm dev`: l'elenco (400 pagine: 20.000 righe del seeder, 50 per pagina) e il paginatore funzionano, senza errori.

**Non verificato dopo l'issue 4.** Cosa vedrebbe `tsc` se `status` fosse una `string`. Perché `tsc` accetta l'import dello SCSS e perché Vite risolve `.jsx` verso `.tsx`. Il server di sviluppo con i file `.tsx` l'ho provato a mano una volta, non in CI.

**Aggiornamento del 13 dicembre 2026 (issue #203).** I file di test e `setup` sono diventati TypeScript, uno per commit: `setup.ts`, `Pagination.test.tsx`, `App.test.tsx`, `ingredients.test.ts` e `IngredientList.test.tsx`.

**Decisione.**

- `setup.js` diventa `setup.ts` e in `vite.config.js` ho cambiato `setupFiles`.
- `Pagination.test` e `App.test`: ho solo rinominato i file in `.tsx`.
- In `ingredients.test` e `IngredientList.test` ho scritto il tipo di `data` in `respondWith` (`Ingredient[]`) e ho importato `Ingredient` con `{ type Ingredient }`. In `IngredientList.test` ho scritto anche il tipo dei dati d'esempio (`ingredients: Ingredient[]`).
- Per `fetch` ho scritto una funzione `mockedFetch()` che restituisce `vi.mocked(fetch, { partial: true })`, e l'ho usata al posto di `fetch.mockReturnValue(…)` e delle altre chiamate simili.

**Conseguenze.**

- Con `partial: true` `tsc` non mi avvisa se il codice usa una parte della risposta che la finta non ha. La finta ha solo `ok` e `json` (e nel caso d'errore `ok` e `status`).
- `respondWith` e `mockedFetch` sono scritte due volte, in `ingredients.test.ts` e in `IngredientList.test.tsx`. Metterle in un file solo è un'altra modifica e per ora non l'ho decisa.
- `vi.mocked` non cambia il codice che gira: la pagina di Vitest dice «Just returns the object that was passed».

**Provato il 13 dicembre 2026.** Rinominando `Pagination.test` e `App.test` `tsc` non ha dato errori. In `ingredients.test` ne ha dati 6: un `TS7006` su `data`, che non aveva un tipo, e 5 `TS2339` su `fetch.mockReturnValue`. Per `tsc` `fetch` è quella del browser e non un mock: nella pagina di Vitest `vi.stubGlobal` accetta come valore `unknown`. Quando ho scritto `data: Ingredient` (un solo ingrediente) sono usciti 3 errori `TS2345`, spariti con `Ingredient[]`. Con `vi.mocked(fetch)` è uscito un `TS2345` perché la mia risposta finta non ha le altre proprietà di `Response`; con `{ partial: true }` è sparito. In `IngredientList.test` gli errori erano 20, dello stesso tipo, più uno su `([url])` (`TS7031`) che è sparito da solo quando ho tipizzato `fetch`: la pagina di Vitest dice che `mock.calls` ha i tipi dei parametri della funzione. Dopo ogni file `pnpm check` è passato (25 test), e anche `pnpm build`. I test sono passati anche con `setupFiles` che puntava ancora a `setup.js` quando il file era già `setup.ts`: i test con `toBeInTheDocument` funzionavano, quindi il setup è stato eseguito.

**Non verificato dopo l'issue 5.**

- Perché Vitest trova `setup.ts` quando `setupFiles` dice `setup.js`: la pagina di `setupFiles` dice solo che i percorsi sono relativi a `root`.
- Perché `tsc` accetta `vi.fn()` come `onPageChange`, che è una funzione `(page: number) => void`: la pagina dei mock non dice che tipo ha `vi.fn()` senza argomenti.
- Perché `{ partial: true }` funziona con una promise.
- Perché `mockedFetch` deve essere una funzione e non una costante in cima al file: è un mio ragionamento e non l'ho provato.
- Cosa dice `tsc` se non scrivo il tipo di `ingredients`.
- Perché `pnpm format` ha riscritto `IngredientList.test.jsx` senza che Git vedesse una modifica: penso ai fine riga, ma non l'ho verificato.

**Aggiornamento del 20 dicembre 2026 (issue #210).** Ultima issue della migrazione: ho tolto `allowJs` e ho aggiornato la documentazione.

**Decisione.**
- Ho tolto la riga `"allowJs": true` da `tsconfig.json`, e non ho scritto `"allowJs": false`. La pagina di TSConfig dice che `allowJs` è `false` di default, a meno che `checkJs` sia acceso, e `checkJs` è spento. `include: ["src"]` non cambia: in `src` ci sono solo file `.ts` e `.tsx`.
- `vite.config.js` e `eslint.config.js` restano JavaScript. Stanno fuori da `include`, quindi `tsc` non li guarda.
- Ho aggiornato `docs/CONVENTIONS.md`, `frontend/README.md` e la riga sul linguaggio in `docs/levels/01-ingredienti.md`. Nel README mancavano `pnpm typecheck` e `tsconfig.json` dall'issue 2, e li ho aggiunti. D-006 ha una riga di aggiornamento.
- Non ho cambiato i nomi dei test nella tabella «Test» del documento del Livello 1, né le decisioni vecchie, per esempio D-007 (`src/test/setup.js`) e D-015 (`Pagination.test.jsx`): nominano i file com'erano quando le ho scritte.

**Conseguenze.**
- Se metto un file `.js` o `.jsx` in `src`, importarlo da un file TypeScript dà un errore di `tsc`.
- Il codice dell'applicazione è tutto TypeScript. I due file di configurazione restano JavaScript.

**Provato il 20 dicembre 2026.** Dopo aver tolto `allowJs`, `pnpm check` è passato (lint, formattazione, `tsc` e 25 test), e anche `pnpm build`. Poi ho fatto una prova: un file `src/prova.js` con `export const a = 1;` e un file `src/uso.ts` che lo importa con `./prova.js`. `tsc` ha dato `TS7016` («Could not find a declaration file for module './prova.js'») ed exit 2. Il primo tentativo l'avevo fatto con `prova.ts` al posto di `uso.ts`: `tsc` ha dato `TS2459` («declares 'a' locally, but it is not exported»), che non riguarda `allowJs`. Ho cancellato i file e `pnpm typecheck` è tornato a exit 0.

**Non verificato dopo l'issue 6.**
- Perché con `prova.ts` è uscito `TS2459`: penso che `./prova.js` abbia trovato `prova.ts`, cioè il file stesso, ma non l'ho verificato.
- Se la prova con `prova.js` e `uso.ts` avrebbe dato un errore diverso con `allowJs` acceso: non l'ho provata prima di toglierlo.
- Se nel repo restano altri riferimenti a JavaScript o a JSDoc: ho cercato nei file `.md` e `.json`, non in tutti i file.

## D-021 — Login e dominio per il Livello 2 (livello 2)

Decisa il 31 dicembre 2026 (issue #222). Questa decisione non cambia il codice: dice come faccio il login e quale dominio uso. Il codice viene dopo, in altre issue.

**Contesto.** Il Livello 2 è il login. Oggi il frontend sta su `github.io` e l'API su `laravel.cloud` (D-016). Ho letto la pagina di Sanctum della versione 13.x. Per una SPA (l'applicazione React che gira nel browser) Sanctum non usa token: usa i cookie di sessione di Laravel. La pagina dice che SPA e API devono avere lo stesso dominio principale, ma possono stare su sottodomini diversi. Dice anche di non usare i token API per la propria SPA. Nella pagina «Authentication» della stessa versione ho letto che guard e provider non sono ruoli e permessi, e che per una SPA è meglio Sanctum, mentre Passport serve a chi ha bisogno di tutte le funzioni di OAuth2. Ho letto la pagina «Using the Fetch API» di MDN: `fetch` non manda i cookie verso un'altra origine, a meno che metta `credentials: 'include'`. Anche così un cookie con `SameSite` a `Strict` o `Lax` non parte tra siti diversi. Il server deve rispondere con `Access-Control-Allow-Credentials` e con l'origine esatta, non con `*`.

Ho letto tre pagine di Laravel Cloud. Nella pagina «Domains»: sul piano Starter i domini propri sono 10 per organizzazione, e quelli in più costano 0,25 $ al mese. Le regole del bordo (risposte, limiti di richieste, firewall) valgono solo per i domini propri, non per quelli `laravel.cloud`. Nella pagina «Domain registration»: il dominio si compra da Network > Domains, acquisto e rinnovo si pagano a parte, i crediti del piano non valgono per i domini, e `.it`, `.fr` e `.us` non si possono comprare in Cloud. Nella pagina «DNS Management»: un dominio comprato in Cloud usa il DNS di Cloud. Quando lo collego a un ambiente, Cloud scrive i record e fa il certificato SSL. Dalla pagina del dominio posso anche creare i miei record, per esempio un `CNAME`, ma non sulla radice del dominio.

Ho letto la pagina di GitHub «Managing a custom domain for your GitHub Pages site». Per un sottodominio si imposta il dominio nelle impostazioni del repository e si crea un record CNAME che punta a `<utente>.github.io`, senza il nome del repository. Quando si pubblica con un workflow (il mio caso), GitHub non crea il file `CNAME`. La pagina consiglia di aggiungere il dominio in GitHub prima di scrivere il record DNS, e sconsiglia i record con jolly (`*.example.com`), perché qualcuno potrebbe prendersi un sottodominio.

**Opzioni valutate.** Ho letto le pagine il 31 dicembre 2026. I prezzi possono essere cambiati.

Come faccio il login:
- Sanctum con i cookie di sessione, con le rotte di login scritte da me: **scelta**.
- Sanctum con i cookie di sessione e Laravel Fortify (un pacchetto che dà rotte e controller per registrazione, reset della password e verifica dell'email): scartata per ora. La pagina di Fortify non l'ho letta.
- Token API di Sanctum per la SPA: scartata, la pagina dice di non usarli per la propria SPA.
- Passport (OAuth2): scartata, la pagina «Authentication» lo indica per chi ha bisogno di tutte le funzioni di OAuth2.

Dove sta il dominio:
- Nessun dominio proprio: scartata. La sessione non funzionerebbe, perché frontend e API non avrebbero lo stesso dominio principale.
- Il frontend servito dallo stesso server dell'API, senza un dominio nuovo: scartata. Cambierebbe D-016, e non ho letto come si fa su Cloud.
- Passare al piano Growth (20 $/mese più il consumo) per avere un dominio gratis per il primo anno: scartata, per il costo.
- Un dominio comprato altrove, con il DNS altrove o con i nameserver delegati a Cloud: scartata. Non mi serve, perché il suffisso che voglio si compra in Cloud.
- Un dominio comprato in Laravel Cloud: **scelta**.

Quale nome:
- `orarium.com` nella ricerca di Cloud risulta occupato. Non ho cercato `orarium.dev` né `orarium.app`.
- `francescocassese.com` costa 13,99 $ e `francescocassese.dev` 9,99 $, nella ricerca di Cloud.
- Scelgo `francescocassese.dev`: mi serve per farmi trovare, e un dominio con il mio nome lo posso usare anche per altre app, con un sottodominio ciascuna.

**Decisione.**
- **Login:** Sanctum con i cookie di sessione (guard `web`), con le rotte di login scritte da me. Niente token per la SPA e niente Passport. Fortify lo valuto dopo, se mi servono il reset della password e la verifica dell'email.
- **Dominio:** `francescocassese.dev`, comprato in Laravel Cloud, che ospita il DNS. Registrazione per 1 anno, con il rinnovo automatico acceso.
- **Sottodomini:** `orarium.francescocassese.dev` per il frontend, su GitHub Pages (un `CNAME` verso `francesco-cassese.github.io`), e `orarium-api.francescocassese.dev` per l'API, collegato all'ambiente `production` di Cloud. Niente record con jolly, né in Cloud né in GitHub.
- **`API_READ_ONLY` (D-019):** per ora resta com'è. Quando le scritture passano dietro il login lo tolgo, e il login decide chi scrive. Il limite di 60 richieste al minuto resta.
- **Regola CORS (D-016):** l'API continua ad accettare una sola origine, quella esatta del frontend, che diventa `https://orarium.francescocassese.dev`. Non uso `*`. Quando scrivo il codice del login aggiungo `supports_credentials`.
- **Ruoli e permessi:** per ora nessuno. Chi ha fatto il login può scrivere. Li decido quando ci saranno più persone con compiti diversi.
- La configurazione del dominio (record DNS, GitHub Pages, collegamento all'ambiente) e il codice del login li faccio in altre issue, ciascuna con la sua pull request.

**Conseguenze.**
- Il dominio costa 9,99 $ l'anno più le tasse, a parte dal piano. Il rinnovo automatico è acceso: Cloud lo addebita 30 giorni prima della scadenza, quindi verso il 1 dicembre 2027. Se lo spengo e mi dimentico, il frontend e il login smettono di funzionare.
- Finché non faccio la configurazione, il frontend e l'API restano sugli indirizzi `github.io` e `laravel.cloud` di D-016.
- Con le regole del bordo sul dominio proprio potrò provare il limite di richieste di Cloud (D-019).
- Lo stesso dominio può servire altre app, con altri sottodomini.

**Provato il 31 dicembre 2026.** Ho comprato `francescocassese.dev` in Laravel Cloud. Nella pagina di acquisto il prezzo è 9,99 $ per 1 anno. In fattura le tasse (voce «taxes») sono 2,20 $, e il totale è 12,19 $. Nella scheda del dominio (Network > Domains) il registrar e i nameserver sono Laravel Cloud, il rinnovo è il 31 dicembre 2027, il rinnovo automatico è acceso a 9,99 $ l'anno e la privacy WHOIS è inclusa. L'ambiente è «Not connected».

**Non verificato.**
- Se un sottodominio conta come dominio proprio nel limite di 10 dello Starter. Un estratto di ricerca parlava anche di 1 dominio per ambiente, ma la pagina intera di «Domains» non lo dice.
- Quanto costerà il rinnovo con le tasse.
- Cosa succede dopo la scadenza del dominio, e dove si spegne il rinnovo automatico: non l'ho letto.
- Se funziona il `CNAME` verso `github.io` scritto nel DNS di Cloud, e se GitHub Pages dà il certificato HTTPS al sottodominio (la pagina di GitHub dice che può servire fino a 24 ore).
- Se `fetch` con `credentials: 'include'` manda il cookie tra i due sottodomini: non l'ho provato.
- Il cookie di sessione con il punto davanti vale per tutti i sottodomini di `francescocassese.dev`, anche per altre app. Non ho letto come si limita.
- Se il limite di richieste di Cloud (D-019) funziona sul dominio proprio: la pagina dice che le regole del bordo valgono solo lì, ma non l'ho provato.
- La pagina di Laravel Fortify: non l'ho letta.

**Rivalutare se.** Il rinnovo del dominio costa molto più di 9,99 $. Il cookie non passa tra i due sottodomini. Metto altre app sullo stesso dominio e il cookie condiviso diventa un problema. Mi servono il reset della password o la verifica dell'email (allora guardo Fortify). Serve più di un tipo di utente.

**Aggiornamento del 31 dicembre 2026 (issue #234).** Ho fatto la configurazione del dominio (issue #226, #229 e #232, i passi sono in [DEPLOY.md](DEPLOY.md)). Le prime due voci qui sotto rispondono a due cose di «Non verificato». Le altre tre sono cose nuove che ho visto.
- Un sottodominio conta come dominio proprio. Il contatore di Cloud diceva «0 out of 10» e, dopo aver collegato `orarium-api.francescocassese.dev` all'ambiente `production`, ha detto «1 out of 10». Un estratto di ricerca parlava anche di 1 dominio per ambiente: io ho collegato un solo sottodominio, non ne ho provato un secondo.
- Il `CNAME` `orarium` verso `francesco-cassese.github.io`, scritto nel DNS di Cloud, funziona. GitHub ha risposto «DNS check successful», e `curl.exe` su `https://orarium.francescocassese.dev/` dà 200 con `ssl_verify_result` 0.
- Per il frontend ho verificato `francescocassese.dev` anche nelle impostazioni del mio profilo GitHub, con un record `TXT` nel DNS di Cloud, seguendo la pagina di GitHub «Verifying your custom domain for GitHub Pages». Qui sopra non l'avevo previsto. Non so se senza la verifica sarebbe andata lo stesso.
- Dopo il salvataggio del dominio, HTTPS rispondeva con un certificato valido, ma la casella «Enforce HTTPS» è rimasta grigia per qualche minuto. Poi l'ho spuntata io. Non so perché fosse grigia.
- L'API accetta una sola origine, `https://orarium.francescocassese.dev`, come dice la decisione. Con `Origin: https://francesco-cassese.github.io` risponde 200 e mette nell'header `access-control-allow-origin` l'origine nuova, non quella vecchia.

Resta non verificato: quanto costerà il rinnovo del dominio con le tasse; cosa succede dopo la scadenza e dove si spegne il rinnovo automatico; se `fetch` con `credentials: 'include'` manda il cookie tra i due sottodomini; come si limita il cookie con il punto davanti; se il limite di richieste di Cloud funziona sul dominio proprio; la pagina di Laravel Fortify.

## Registro

| ID    | Data       | Decisione                               | Livello |
|-------|------------|-----------------------------------------|---------|
| D-001 | 2026-10-30 | Monorepo                                 | 0       |
| D-002 | 2026-10-30 | Stile: Bootstrap 5 + SCSS                | 0       |
| D-003 | 2026-10-30 | Gestore pacchetti: pnpm                  | 0       |
| D-004 | 2026-10-31 | Ambiente di sviluppo: servizi in Docker  | 0       |
| D-005 | 2026-10-31 | Strumenti di qualità del backend         | 0       |
| D-006 | 2026-11-01 | Linguaggio frontend: JavaScript ora      | 0       |
| D-007 | 2026-11-01 | Strumenti di qualità e test del frontend | 0       |
| D-008 | 2026-11-01 | Workflow di CI del frontend              | 0       |
| D-009 | 2026-11-01 | Workflow di CI del backend               | 0       |
| D-010 | 2026-11-02 | Database dei test: MySQL                 | 1       |
| D-011 | 2026-11-02 | Denaro in centesimi interi               | 1       |
| D-012 | 2026-11-06 | Paginazione dell'elenco ingredienti      | 1       |
| D-013 | 2026-11-24 | Attesa di 300 ms prima della ricerca     | 1       |
| D-014 | 2026-11-25 | Dependabot e politica delle versioni     | 1       |
| D-015 | 2026-11-26 | Paginatore dentro un nav con etichetta   | 1       |
| D-016 | 2026-12-01 | Dove pubblicare: Laravel Cloud (Starter) | Deploy  |
| D-017 | 2026-12-10 | Rilascio manuale con approvazione e API  | Deploy  |
| D-018 | 2026-12-10 | Dati della demo: elenco scritto a mano   | Deploy  |
| D-019 | 2026-12-10 | Protezione dagli abusi dell'API pubblica | Deploy  |
| D-020 | 2026-12-12 | Migrazione a TypeScript: la strategia    | TypeScript |
| D-021 | 2026-12-31 | Login e dominio per il Livello 2         | 2       |
