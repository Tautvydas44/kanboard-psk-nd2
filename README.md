# „Kanboard“ datos ir laiko metodų kokybės vertinimas

Šioje saugykloje galima atkurti „Kanboard“ v1.2.54 matavimus ir patikrinti keturių PHP metodų pertvarkymą. Pradinis katalogas `kanboard/` sutampa su [originalios versijos](https://github.com/kanboard/kanboard/tree/9ce6a5edc5b646ef15780cb445bc6d2c39d9898f) failų medžiu. Išlaikyta [MIT licencija](kanboard/LICENSE).

## Versijos ir pakeitimai

| Būsena | Git žyma arba pakeitimas | Ką atverti |
|---|---|---|
| Originalus kodas ir testai | [kanboard-v1.2.54](https://github.com/Tautvydas44/kanboard-psk-nd2/tree/kanboard-v1.2.54) | [24 testų rezultatai](matavimai/originalas/run.txt) |
| Pradinė ND2 versija su papildytais testais | [nd2-pries](https://github.com/Tautvydas44/kanboard-psk-nd2/commit/2168cc2f4b96a0aec120feac534adf646c16240d) | [Penki papildomi testai](kanboard/tests/units/Core/DateBoundaryTest.php) ir [pradiniai matavimai](matavimai/pries/santrauka.txt) |
| Datos tikrinimas ir formos laukai | [0cc3ef5](https://github.com/Tautvydas44/kanboard-psk-nd2/commit/0cc3ef5f53d99824a6b45cb715332634cd195891) | Ankstyvas grąžinimas, perspėjimų patikra, mažiau įdėtų sąlygų |
| Galutinė programos versija | [nd2-po](https://github.com/Tautvydas44/kanboard-psk-nd2/commit/a4bc21abfec0aa8556d136c333551003c5c6b383) | Bendras datos formatas, laiko ribų konstantos, [galutiniai matavimai](matavimai/po/santrauka.txt) |

**[Abiejų klasių kodo skirtumai](https://github.com/Tautvydas44/kanboard-psk-nd2/compare/nd2-pries...nd2-po)** apima tik DateParser.php ir DateHelper.php. Vėlesni main šakos įrašai skirti matavimo rezultatams ir dokumentacijai.

## Kaip pakartoti matavimus

Reikia „Git“, „Bash“, „Python 3“, „curl“ ir veikiančios „Docker“ aplinkos. Klonuokite saugyklą su istorija ir žymomis. „Windows“ tinka WSL. Pirmam atvaizdo kūrimui reikia interneto.

```bash
git clone https://github.com/Tautvydas44/kanboard-psk-nd2.git
cd kanboard-psk-nd2
bash parengti.sh
```

Iš main šakos vykdykite šias komandas. Programa išskleidžiama laikiname aplanke, darbiniai failai nekeičiami. Kiekvienas vykdymas naudoja naują konteinerį be tinklo ir laikiną „SQLite“ duomenų bazę.

```bash
bash matuoti.sh originalas
bash matuoti.sh pries
bash matuoti.sh po
python3 palyginti.py
```

Komanda `bash matuoti.sh dabar` įvertina dabartinį vietinį kodą. Naujausios išvestys įrašomos į `rezultatai/<versija>/`. Komanda `python3 palyginti.py matavimai` lygina išsaugotus matavimus be „Docker“. Ji patikrina trijų testų failų SHA-256 ir skaito įrankių failus. [Matavimo komandos](tools/measure.sh), [metrikų apdorojimas](tools/results.py) ir [kognityvinio sudėtingumo bibliotekos iškvietimas](tools/cognitive.php) pateikti saugykloje.

## Rezultatai

| Metodas | Ciklomatinis prieš ir po | Išplėstinis prieš ir po | Kognityvinis prieš ir po |
|---|---:|---:|---:|
| DateParser.getValidDate | 4 → 3 | 6 → 5 | 8 → 4 |
| DateParser.format | 4 → 4 | 4 → 4 | 7 → 4 |
| DateHelper.age | 6 → 5 | 6 → 5 | 5 → 4 |
| DateHelper.date | 3 → 3 | 3 → 3 | 2 → 2 |

Abiem atvejais praėjo 29 pasirinkti testai ir 125 patikros. Visų keturių metodų eilučių aprėptis išliko 100 % (31/31 ir 29/29). Prieš ir po pakeitimų dviejose klasėse iš viso liko septynios nepasiektos eilutės. Visos jos yra klasėje DateHelper. „PHPMD“ pastabų sumažėjo nuo 10 iki 9, PSR-12 klaidų nuo 22 iki 18. „DateParser“ prižiūrimumo indeksas pakilo nuo 73,85 iki 74,30, „DateHelper“ sumažėjo nuo 80,51 iki 80,09. Visas programos testų rinkinys į šį matavimą neįtrauktas.

„PDepend“ skaičiuoja metodų CCN ir CCN2. „PhpMetrics“ į klasės svorį įskaičiuoja ir operatorių `??`, todėl pakeitus numatytojo laiko parinkimą klasės DateHelper svoris liko 20. Matavimams naudotas tas pats atvaizdas, įrankių versijos nurodytos [žurnale](matavimai/po/run.txt). Pakeitimai, testai, automatizavimas ir analizės tekstas parengti su „OpenAI Codex“ pagalba.
