# ADISE26_185250 — Onitama

Ατομική εργασία για το μάθημα iee-1941 (2026).
Αριθμός μητρώου: 185250.
GitHub: https://github.com/nikospantazos/ADISE26_185250

Θέμα: [Onitama](https://en.wikipedia.org/wiki/Onitama#Gameplay).
Για ένα άτομο το μάθημα ζητά μόνο Web API: δύο παίκτες, χωρίς GUI, με χρήση από curl ή Postman.

Τοπικά: http://localhost/ADISE26_185250/
Στο users, μετά το deploy: `https://users.iee.ihu.gr/~USERNAME/ADISE26_185250/`

## Τι κάνει

Δύο παίκτες παίζουν Onitama. Ο πρώτος ανοίγει ταμπλό και περιμένει αντίπαλο. Οι κανόνες, η σειρά και το τέλος ελέγχονται στον server. Η κατάσταση μένει ολόκληρη στη MySQL. Οι απαντήσεις είναι JSON.

Κάθε παίκτης έχει δύο κάρτες κίνησης και υπάρχει μία κάρτα στην άκρη. Παίζεις μία κάρτα, μετακινείς ένα πιόνι, και η κάρτα που έπαιξες αλλάζει θέση με την κάρτα της άκρης. Ο μπλε κοιτάζει προς τα πάνω (μικρότερο y) και ο κόκκινος προς τα κάτω. Οι κινήσεις του κόκκινου είναι καθρέφτης.

Νίκη:

- `way_of_the_stone`: αιχμαλωτίζεις τον master του αντιπάλου.
- `way_of_the_stream`: ο master σου μπαίνει στον ναό του αντιπάλου, το τετράγωνο `(2,0)` για τον μπλε και `(2,4)` για τον κόκκινο.
- `deadlock`: ο παίκτης που έχει σειρά δεν έχει καμία νόμιμη κίνηση και χάνει.

Το ταμπλό είναι 5x5. `y = 0` είναι η γραμμή του κόκκινου και `y = 4` η γραμμή του μπλε. `BM`/`BS` είναι master/student του μπλε, `RM`/`RS` του κόκκινου.

Μπορούν να τρέχουν πολλά παιχνίδια ταυτόχρονα. Το `api/scoreboard.php` μετράει νίκες και ήττες.

## Σύνδεση

Δεν υπάρχει κωδικός. Το username είναι το όνομα του παίκτη μέσα στο παιχνίδι.

```bash
curl -s -X POST http://localhost/ADISE26_185250/api/login.php \
  -H "Content-Type: application/json" \
  -d "{\"username\":\"nikos\"}"
```

Η απάντηση έχει `token`. Στις επόμενες κλήσεις στέλνεις `Authorization: Bearer ΤΟ_TOKEN` ή το πεδίο `token` στο JSON.

## Παιχνίδι

Δημιουργία (γίνεσαι μπλε):

```bash
curl -s -X POST http://localhost/ADISE26_185250/api/game_create.php \
  -H "Authorization: Bearer ΤΟ_TOKEN"
```

Συμμετοχή δεύτερου παίκτη (γίνεται κόκκινος):

```bash
curl -s -X POST http://localhost/ADISE26_185250/api/game_join.php \
  -H "Authorization: Bearer ΤΟ_TOKEN" \
  -H "Content-Type: application/json" \
  -d "{\"game_id\":1}"
```

Κατάσταση:

```bash
curl -s "http://localhost/ADISE26_185250/api/game.php?id=1" \
  -H "Authorization: Bearer ΤΟ_TOKEN"
```

Ανοιχτά παιχνίδια και όσα σε αφορούν:

```bash
curl -s http://localhost/ADISE26_185250/api/games.php \
  -H "Authorization: Bearer ΤΟ_TOKEN"
```

Κίνηση. Οι νόμιμες κινήσεις έρχονται μέσα στο `legal_moves` της κατάστασης.

```bash
curl -s -X POST http://localhost/ADISE26_185250/api/move.php \
  -H "Authorization: Bearer ΤΟ_TOKEN" \
  -H "Content-Type: application/json" \
  -d "{\"game_id\":1,\"card\":\"tiger\",\"from_x\":2,\"from_y\":4,\"to_x\":2,\"to_y\":2}"
```

Βαθμολογία:

```bash
curl -s http://localhost/ADISE26_185250/api/scoreboard.php
```

## Βάση

Το σχήμα είναι το `myschema.sql`, με `utf8` / `utf8_bin`.

Τοπικά, με XAMPP και κενό κωδικό του `root`:

```bash
mysql -u root -e "CREATE DATABASE IF NOT EXISTS adise26_185250 CHARACTER SET utf8 COLLATE utf8_bin"
mysql -u root adise26_185250 < myschema.sql
```

Στο users:

```bash
mysql -u $USER -p -e "create database adise26_185250 CHARACTER SET utf8 COLLATE utf8_bin"
mysql adise26_185250 -u $USER -p < ~/public_html/ADISE26_185250/myschema.sql
```

Οι κωδικοί μπαίνουν στο `lib/db_upass.php`, που δεν ανεβαίνει στο git. Στο users η σύνδεση γίνεται από socket. Στο `lib/dbconnect2.php` αντικαθιστάς το `/home/staff/asidirop` με τον δικό σου home φάκελο.

## Apache στο PC

Στο τέλος του `C:\xampp\apache\conf\extra\httpd-xampp.conf`:

```
Alias /ADISE26_185250 "C:/MyWork/ADISE26_185250"

<Directory "C:/MyWork/ADISE26_185250">
AllowOverride All
Require all granted
</Directory>
```

Μετά κάνεις restart τον Apache και ανοίγεις το http://localhost/ADISE26_185250/
