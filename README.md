# RTL_433-Reifendruck

Reifendrucksensoren über RTL_433 auslesen und Druck/Temperatur auf einer Webseite darstellen.
Getestete historische Hardware: Raspberry Pi 3B+, RTL_433 USB-Empfänger, optional Waveshare-Display.

## Empfohlener Stand

Seit dem Bugfix vom 08.07.2026 sollen `get_data_fixed.php` und `Reifendruck_fixed.php`
verwendet werden. Die drei bekannten Einstiegsseiten (`Reifendruck.html`,
`Reifendruck.php`, `ReidendruckDSP.html`) sind seit 26.12.2026 auf diesen
robusten Abruf umgestellt. Die ungewöhnliche Schreibweise des Display-Dateinamens
bleibt für bestehende Links erhalten. Die ursprüngliche `get_data.php` ist
nur eine Altversion; nicht mehr für neue Installationen verwenden.

## Installation

1. RTL_433 ([offizielles Projekt](https://github.com/merbanan/rtl_433)), Apache2 und PHP einrichten.
2. In `get_data_fixed.php` die vier Platzhalter HIER_ID_VL/VR/HL/HR durch die eigenen Sensor-IDs ersetzen.
3. `Auto.jpg`, `get_data_fixed.php`, `Reifendruck_fixed.php` und die gewünschte Einstiegsseite nach /var/www/html kopieren.
4. Rechte für den SDR-Empfänger und ggf. eine eng begrenzte sudo-Freigabe für den konkreten Messbefehl prüfen. Keine pauschale sudo-Freigabe für den Webserver einrichten.
5. Die Seite über den Raspberry Pi öffnen; die Webdateien müssen im gleichen Verzeichnis liegen.

Die Messung verwendet eine Lock-Datei und einen Cache. Der Browser startet keine zweite
Messung während einer laufenden Anfrage; die Anzeige wird etwa alle 35 Sekunden aktualisiert.
Bei Fehlern können alte Messwerte stehen bleiben. Status und Messzeit beachten, Reifendruck
nicht ausschließlich anhand dieser Anzeige beurteilen. Sie ersetzt kein Fahrzeug-TPMS.

## Prüfung und Grenzen

Die JavaScript-Syntax der drei Einstiege wurde am 26.12.2026 geprüft. Die vorhandene
PHP-Messlogik wurde nicht verändert; PHP-Laufzeit und SDR-Hardware waren nicht verfügbar.
Vor Einsatz die Sensorwerte und Fehler-/Cache-Anzeige am Raspberry Pi testen.
