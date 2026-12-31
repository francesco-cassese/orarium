# Impostazioni del repository

Configurazione del repository su GitHub. La strategia di merge è verificata il 2026-10-30 con GitHub CLI. La protezione del branch è configurata dalle impostazioni di GitHub e verificata sia dalle impostazioni sia con GitHub CLI il 2026-11-01.
Se il repository viene ricreato, queste impostazioni vanno riapplicate.

## Protezione del branch `main`

**Stato: attiva dal 2026-11-01.** La protezione è un ruleset (`protect-main`), attivo sul branch predefinito, che:
- richiede una pull request per ogni modifica a `main`;
- blocca l'eliminazione del branch e i force-push;
- richiede che passino i controlli `frontend` e `backend` (nomi dei job dei workflow GitHub Actions, vedi D-008 e D-009) prima del merge.

Non richiede che il branch sia aggiornato rispetto a `main`: il progetto è gestito da una persona sola e le PR sono piccole, quindi il rischio di regressioni da integrazione è basso.

Non richiede approvazioni, perché il progetto è gestito da una persona sola.

Il 2026-11-02 ho verificato che il blocco funziona: nella PR #48, un test fallito di proposito ha reso rosso il controllo `backend` (`frontend` è passato) e il pulsante «Squash and merge» era disabilitato. La PR è stata chiusa senza merge.

## Strategia di merge

**Stato: attiva.**
- Solo **Squash and merge** è consentito: merge commit e rebase sono disabilitati a livello di repository.
- Il titolo della PR diventa il messaggio del commit.
- I branch vengono eliminati automaticamente dopo il merge.

## Etichette e milestone

**Stato: attive.**
- Le etichette di progetto (`type:*`, `area:*`, `size:*`, `blocked`, `needs-review`) sono elencate in [WORKFLOW.md](WORKFLOW.md#etichette-labels).
- Restano le etichette predefinite di GitHub (`bug`, `enhancement`, `question`, ...). Il flusso di lavoro non le usa e possono essere eliminate.
- Milestone: `L00 Foundations`, `L01 Ingredients`, `Deploy` e `TypeScript`. `Deploy` raccoglie il lavoro di pubblicazione su Cloud (D-016, D-017), che non appartiene a un livello. `TypeScript` raccoglie la migrazione del frontend (D-020), anch'essa fuori dai livelli, ed è stato creato il 2026-12-12.

## Pagina del repository

**Stato: attiva dal 2026-11-03.**
- Descrizione: «Pianificazione di produzione e scorte per laboratori alimentari, costruita un livello alla volta con Laravel e React, con CI, controlli di qualità e misure di prestazioni.»
- Argomenti (topics): `docker`, `github-actions`, `k6`, `laravel`, `mysql`, `performance`, `php`, `react`, `redis`, `vite`.
- Immagine di anteprima: caricata il 2026-11-03 (1280×640 px, originale, solo testo e colori).
- Il campo Website contiene l'indirizzo della demo, `https://orarium.francescocassese.dev/`, dal 2026-12-31. Verificato dalla pagina del repository il 2026-12-31.

## Ambiente `production` (rilascio)

**Stato: attivo dal 2026-12-10.** Verificato dalle impostazioni di GitHub il 2026-12-10. Lo usa il workflow `deploy.yml` (D-017).
- **Revisore richiesto:** io (`francesco-cassese`). «Prevent self-review» è spento, perché il progetto è gestito da una persona sola: l'approvazione è un controllo che faccio su me stesso.
- **Bypass degli amministratori:** spento. GitHub lo lascia acceso per impostazione predefinita.
- **Rami consentiti:** solo `main`. Nessun timer di attesa.
- **Segreto:** `CLOUD_API_TOKEN`, il token dell'API di Cloud. Si chiama `github-actions-orarium-release`, ha i permessi `deployment.create` e `environment.view`, accede solo all'ambiente `production` di `orarium-api` e scade il 10 giugno 2027. L'ho copiato dal pannello di Cloud direttamente nel segreto.
- **Altri due segreti:** `CLOUD_ENVIRONMENT_ID` (l'identificatore dell'ambiente su Cloud) e `CLOUD_APP_URL` (l'indirizzo dell'app, per il controllo di `/up`). Non sono credenziali. Sono segreti di GitHub e non variabili solo perché i log di una corsa stampano i valori di `env` e solo i segreti compaiono come `***`. L'indirizzo dell'app è comunque un valore pubblico: compare nelle richieste del sito, e tenerlo fuori dai log non lo rende privato. Non è scritto in nessun file della repository.

## Pubblicazione su GitHub Pages

**Stato: attivo dal 2026-12-10.** Verificato dalle impostazioni di GitHub il 2026-12-10. Lo usa il workflow `pages.yml`.
- **Sorgente di Pages:** GitHub Actions (Impostazioni, Pages, «Build and deployment»). Dal 2026-12-31 il dominio personalizzato è `orarium.francescocassese.dev` (Impostazioni, Pages, «Custom domain»), con «DNS check successful». «Enforce HTTPS» è spuntata: l'ho spuntata io il 2026-12-31, dopo che per qualche minuto la casella era grigia. Il dominio `francescocassese.dev` è verificato nelle impostazioni del mio profilo (Pages, «Verified domains»), con un record `TXT` nel DNS di Cloud che deve restare. Il record `CNAME` `orarium` punta a `francesco-cassese.github.io`. Verificato dalle impostazioni di GitHub il 2026-12-31.
- **Ambiente `github-pages`:** l'ha creato GitHub. Rami consentiti: solo `main` (1 ramo e 0 tag). Nessun revisore richiesto e nessun timer di attesa. Il bypass degli amministratori è acceso, come lo propone GitHub. Il workflow parte comunque solo a mano.
- **Segreto:** `VITE_API_BASE_URL`, segreto del repository e non dell'ambiente, con l'indirizzo dell'API completo di `/api/v1`. Finisce nel codice pubblicato, quindi chiunque apra il sito lo può leggere: è un valore pubblico. L'ho salvato come segreto solo perché i log di una corsa non lo mostrino, e questo non lo rende privato. Dal 2026-12-31 è l'indirizzo di `orarium-api.francescocassese.dev`, che è scritto in D-021 e in `DEPLOY.md` perché è un valore pubblico: il segreto serve solo a non mostrarlo nei log.
