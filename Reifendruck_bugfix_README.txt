Fix gegen das Hängenbleiben bei "Reifendruck aktualisiert" / "Aktualisiere..."

1. Sensor-IDs in get_data_fixed.php eintragen:
   HIER_ID_VL, HIER_ID_VR, HIER_ID_HL, HIER_ID_HR ersetzen.

2. Dateien nach /var/www/html kopieren:
   sudo cp get_data_fixed.php /var/www/html/
   sudo cp Reifendruck_fixed.php /var/www/html/

3. Testen:
   http://IP-DEINES-RASPI/Reifendruck_fixed.php

Ursache vom Bug:
- Alte Webseite fragt alle 10 Sekunden get_data.php ab.
- get_data.php startet aber rtl_433 mit -T 30, der Prozess läuft also bis zu 30 Sekunden.
- Dadurch entstehen überlappende Requests / rtl_433-Prozesse.
- Apache/PHP bleibt dann teilweise hängen, während im Browser "Aktualisiert" oder "Aktualisiere" stehen bleibt.

Was geändert wurde:
- Browser startet keine zweite Aktualisierung, solange die erste noch läuft.
- Intervall wurde auf 35 Sekunden gesetzt.
- PHP nutzt eine Lock-Datei, damit nur ein rtl_433 Prozess gleichzeitig läuft.
- Wenn gerade eine Messung läuft, wird der letzte Cache zurückgegeben.
- Unbekannte Sensoren werden ignoriert, statt kaputte Array-Keys zu erzeugen.
- Die Werte bleiben sichtbar, statt dauerhaft von "Reifendruck aktualisiert" überschrieben zu werden.
