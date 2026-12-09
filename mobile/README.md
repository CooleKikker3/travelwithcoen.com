# Android-app voor onderweg

Een kleine app om reisdagen te starten/eindigen, rustdagen te noteren, foto's toe te voegen en verhalen te
schrijven en aan te passen, ook zonder signaal. De telefoon is leidend: alles wordt eerst op de telefoon bewaard
(foto's in IndexedDB, verkleind tot max 2400 px zonder locatiegegevens) en gaat naar de server zodra er bereik is:
eerst de foto's (`POST /api/app/photos`), dan dagen en verhalen (`POST /api/app/sync`), zie
`app/Http/Controllers/Api/AppController.php`. Verhalen worden als blokken bewerkt (tekst, kopje, foto; collages
en andere opmaak blijven ongemoeid), zie `app/Support/StoryBlocks.php`.

- `www/`: de app zelf (gewone HTML/CSS/JS, geen bundler). `www/app.js` bevat alle logica, `www/fonts/` de lettertypes van de website (offline).
- `android/`: het Android-project van Capacitor 8 (Node 22 is genoeg; Capacitor 9 wil Node 24).
- Inloggen: e-mailadres en wachtwoord van het beheer (alleen admins). De app bewaart een token; uitloggen
  per telefoon kan in het beheer onder **Website → Android-app**.

## Een nieuwe versie maken

1. Pas `www/` aan.
2. Verhoog in `android/app/build.gradle` zowel `versionCode` (1 → 2 → 3 …) als `versionName` (0.1.0 → 0.1.1).
3. Bouwen (Java van Android Studio):
   ```bash
   cd mobile
   npx cap sync android
   cd android
   JAVA_HOME="C:/Program Files/Android/Android Studio/jbr" ./gradlew.bat assembleRelease
   ```
   Resultaat: `android/app/build/outputs/apk/release/app-release.apk`.
4. Publiceren: in het beheer **Website → Android-app → Nieuwe versie uploaden** (APK, versie, versionCode),
   of op de server `php artisan app:release <apk> <versie> <versionCode> --notes="..."`.
   De app ziet de nieuwe versie bij de eerstvolgende keer signaal en toont **Bijwerken**; de nieuwe APK
   installeert over de oude heen en de gegevens op de telefoon blijven staan.

## De ondertekeningssleutel (belangrijk)

`travelwithcoen-release.jks` + `keystore.properties` (wachtwoorden) staan in deze map, **niet in git**.
Elke update moet met dezelfde sleutel ondertekend zijn; zonder die sleutel kan een update alleen nog door de
app te verwijderen en opnieuw te installeren (en dan is wat nog niet gesynct was weg).
Bewaar beide bestanden dus ook op een veilige plek buiten deze computer.

## Testen in de emulator

Screenshots van een emulator zonder venster zijn wit; bekijk de app via Chrome DevTools: zet tijdelijk
`"android": {"webContentsDebuggingEnabled": true}` in `capacitor.config.json`, en voor een lokale server
(`http://10.0.2.2:8123`) tijdelijk `android:usesCleartextTraffic="true"` in de manifest. Zet beide terug
voor een echte versie.
