# Modulo Ricette per HumHub 1.17.x

Ricette di cucina per spazi e profili utente.

## Funzioni
- Più **foto**, ognuna con il proprio **commento/didascalia**; galleria nella scheda.
- **Video**: link YouTube/Vimeo/.mp4 oppure file MP4/WebM/OGG caricati.
- **Dosi per persone**: pulsanti − / + o campo numerico; le quantità degli ingredienti si ricalcolano
  al volo (con conversione g→kg, ml→l). Accetta `250`, `1,5`, `1/2`, `½`, `q.b.`.
- **Elenco ingredienti** (quantità, unità, nome, nota).
- **Icone allergeni** (14 allergeni UE, emoji) – personalizzabili in `models/Allergens.php`.
- **Impostazioni di cottura** (metodo, temperatura °C, tempo, note) e **consigli dello chef**.
- **Download PDF** (generatore interno senza librerie; usa le dosi selezionate; include foto con
  didascalia se l'estensione PHP GD è attiva).
- Commenti e "Mi piace" di HumHub sulla ricetta, ricette nello stream, ricerca per titolo/categoria/ingrediente.

## Installazione
1. Copia la cartella `recipes` in `protected/modules/` (deve diventare `protected/modules/recipes`).
2. Amministrazione → Moduli → abilita **Ricette** (le migrazioni creano le tabelle `recipes_recipe` e `recipes_media`).
3. Abilita il modulo nello spazio (Spazio → Moduli) o nel profilo utente. Compare la voce **Ricette** nel menu.
4. Permesso "Creare ricette": Spazio → Impostazioni → Permessi.

## Aggiornamento da una versione precedente
Disinstalla il modulo (Amministrazione → Moduli → Disinstalla), sostituisci la cartella e reinstalla.
In alternativa disabilita e riabilita il modulo, oppure esegui
`php yii migrate/up --includeModuleMigrations=1` per applicare la migrazione `m260102_000000_media_storage`.

## Note
- Foto e video sono salvati dal modulo in `protected/runtime/recipes/` (fuori dalla webroot): la cartella deve essere scrivibile dal web server
  e va inclusa nei backup. Vengono serviti solo a chi può leggere la ricetta.
- In caso di errore al salvataggio il form mostra il messaggio tecnico tra parentesi quadre; i dettagli sono anche in `protected/runtime/logs/app.log` (categoria `recipes`).
- Upload: i limiti sono quelli di HumHub (Amministrazione → Impostazioni → File) e di PHP
  (`upload_max_filesize`, `post_max_size`). Per i video grandi usa i link YouTube/Vimeo.
- Se gli iframe YouTube/Vimeo risultano bloccati, aggiungi i domini a `frame-src` nella CSP
  (Amministrazione → Impostazioni → Sicurezza).
- Le stringhe sono in italiano (`Yii::t('RecipesModule.base', ...)`) e traducibili in `messages/`.
- Disinstallando il modulo vengono eliminate ricette e tabelle.
