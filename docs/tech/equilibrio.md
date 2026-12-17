# Informe de equilibrio

Generado con `npm run sim:report -- --games 4000 --seed 1 --stage off` (sin escenarios, IA Normal contra IA Normal, catálogo de `database/data/cartas.json`).

## Quien empieza

- Partidas: 4000 (decididas: 4000, empates: 0, cortadas por límite de turnos: 0).
- Victorias de quien empieza: 52.1 %.
- Duración media: 17.0 turnos.
- Partidas con algún escenario: 0.0 %.
- Escenarios echados por partida: 0.00.

## Cómo leerlo

- **Mazos con la carta:** mazos de canal (en partidas decididas) que llevaban la carta, y la tasa de victoria de ese canal.
- **Canales que la jugaron:** canales (en partidas decididas) que llegaron a jugar la carta, y su tasa de victoria.
- Cada partida cuenta una vez por canal: una misma partida puede contar hasta dos veces para una carta, una por cada canal.
- Twitch cuenta como jugada aunque no esté en el mazo, porque se la da gratis a quien no empieza; su tasa mezcla carta y ventaja.
- Una tasa cercana al 50 % es equilibrio; con pocas partidas la tasa es poco fiable.
- La tasa de la carta jugada suele ser mayor que la de mazo: jugarla indica que la partida va bien.

## Por carta obtenible

| Carta | Rareza | Coste | Mazos con la carta | Victoria en mazo | Canales que la jugaron | Victoria jugada |
|---|---|---|---|---|---|---|
| Mr. Jagger (`jagger`) | legendaria | 10 | 1578 | 54.1 % | 348 | 79.9 % |
| Ibai (`ibai`) | legendaria | 7 | 1576 | 48.8 % | 873 | 50.9 % |
| AuronPlay (`auron`) | legendaria | 7 | 1588 | 47.9 % | 918 | 51.0 % |
| Dross (`dross`) | legendaria | 7 | 1626 | 53.9 % | 923 | 59.4 % |
| TheGrefg (`grefg`) | legendaria | 6 | 1632 | 45.4 % | 918 | 45.0 % |
| ElXokas (`xokas`) | epica | 4 | 2716 | 47.9 % | 1430 | 51.4 % |
| Chusommontero (`chusom`) | epica | 5 | 2686 | 50.3 % | 1486 | 56.7 % |
| Willyrex (`willy`) | epica | 5 | 2704 | 53.9 % | 1531 | 60.6 % |
| LMDShow (`lmd`) | epica | 5 | 4504 | 50.5 % | 2579 | 52.9 % |
| Jordi Wild (`jordi`) | epica | 6 | 2620 | 52.1 % | 1545 | 57.5 % |
| Knekro (`knekro`) | epica | 6 | 2620 | 46.9 % | 1452 | 47.9 % |
| Política (`politica`) | epica | 3 | 3974 | 49.9 % | 2026 | 49.4 % |
| Suckway (`suckway`) | epica | 6 | 4026 | 50.1 % | 2158 | 51.4 % |
| Dalas (`dalas`) | rara | 4 | 2788 | 50.6 % | 1527 | 53.8 % |
| ElMillor (`millor`) | rara | 3 | 2821 | 55.8 % | 1565 | 61.9 % |
| Andorra (`andorra`) | rara | 3 | 2863 | 44.4 % | 1622 | 41.8 % |
| Alexelcapo-san (`alexel`) | rara | 4 | 2737 | 46.7 % | 1483 | 48.6 % |
| Horcus (`horcus`) | rara | 3 | 2775 | 51.2 % | 1586 | 52.6 % |
| Mixwell (`mixwell`) | rara | 4 | 2723 | 50.3 % | 1489 | 53.4 % |
| CameraCafé (`camera`) | rara | 3 | 4504 | 50.5 % | 2390 | 56.2 % |
| Momoladinastia (`momo`) | rara | 3 | 2771 | 52.3 % | 1545 | 56.2 % |
| Tonacho terrorista (`tonachot`) | rara | 2 | 2760 | 48.6 % | 1577 | 48.8 % |
| Pionera del clan Pambisito (`pionera`) | rara | 3 | 2735 | 48.4 % | 1468 | 49.4 % |
| ASMR (`asmr`) | rara | 0 | 3687 | 48.4 % | 1374 | 68.2 % |
| Patentado (`patentado`) | rara | 1 | 3571 | 49.1 % | 2178 | 49.8 % |
| Impuestos (`impuestos`) | rara | 4 | 3623 | 48.2 % | 2086 | 48.4 % |
| Lag (`lag`) | rara | 2 | 3595 | 47.1 % | 2030 | 44.5 % |
| Raid (`raid`) | rara | 4 | 3579 | 54.4 % | 1788 | 58.1 % |
| Facturas (`facturas`) | rara | 4 | 3610 | 52.2 % | 1772 | 54.9 % |
| Twitch (`twitch`) | rara | 1 | 3638 | 52.6 % | 5045 | 49.6 % |
| Podcast (`podcast`) | rara | 6 | 3678 | 48.7 % | 1539 | 69.6 % |
| Polimoooorf (`polimorf`) | rara | 4 | 3695 | 48.6 % | 2078 | 49.0 % |
| Paracetamor (`paracetamor`) | comun | 2 | 2750 | 50.7 % | 1504 | 52.2 % |
| Tonacho (`tonacho`) | comun | 2 | 2744 | 48.7 % | 1487 | 46.2 % |
| Streamer (`streamer`) | comun | 1 | 2732 | 50.7 % | 1622 | 49.1 % |
| Hot Tub Streamer (`hottub`) | comun | 2 | 2714 | 51.2 % | 1521 | 50.6 % |
| Garmy (`garmy`) | comun | 3 | 2769 | 50.9 % | 1519 | 52.9 % |
| Andiamo (`andiamo`) | comun | 2 | 2736 | 47.9 % | 1483 | 46.7 % |
| Programador (`programador`) | comun | 0 | 2722 | 50.6 % | 1772 | 50.2 % |
| Otaku (`otaku`) | comun | 1 | 2763 | 53.1 % | 1632 | 52.0 % |
| MLDR (`mldr`) | comun | 2 | 2679 | 51.0 % | 1465 | 53.1 % |
| Barbeq (`barbeq`) | comun | 6 | 2746 | 50.4 % | 1620 | 50.7 % |
| Big Chungus (`chungus`) | comun | 7 | 2677 | 48.7 % | 1532 | 47.7 % |
| Lucille (`lucille`) | comun | 4 | 2746 | 49.2 % | 1490 | 48.0 % |
| Shylily (`shylily`) | comun | 5 | 2753 | 47.8 % | 1600 | 45.2 % |
| Esportmaniacos (`esport`) | comun | 4 | 2778 | 48.1 % | 1452 | 46.4 % |
| Cállate (`callate`) | comun | 2 | 4055 | 49.3 % | 2091 | 47.0 % |
| Piromancia (`piromancia`) | comun | 2 | 3945 | 50.7 % | 2116 | 50.9 % |

# Informe de equilibrio

Generado con `npm run sim:report -- --games 4000 --seed 1 --stage on` (con escenarios, IA Normal contra IA Normal, catálogo de `database/data/cartas.json`).

## Quien empieza

- Partidas: 4000 (decididas: 4000, empates: 0, cortadas por límite de turnos: 0).
- Victorias de quien empieza: 52.1 %.
- Duración media: 17.2 turnos.
- Partidas con algún escenario: 72.8 %.
- Escenarios echados por partida: 0.58.

## Cómo leerlo

- **Mazos con la carta:** mazos de canal (en partidas decididas) que llevaban la carta, y la tasa de victoria de ese canal.
- **Canales que la jugaron:** canales (en partidas decididas) que llegaron a jugar la carta, y su tasa de victoria.
- Cada partida cuenta una vez por canal: una misma partida puede contar hasta dos veces para una carta, una por cada canal.
- Twitch cuenta como jugada aunque no esté en el mazo, porque se la da gratis a quien no empieza; su tasa mezcla carta y ventaja.
- Una tasa cercana al 50 % es equilibrio; con pocas partidas la tasa es poco fiable.
- La tasa de la carta jugada suele ser mayor que la de mazo: jugarla indica que la partida va bien.

## Por carta obtenible

| Carta | Rareza | Coste | Mazos con la carta | Victoria en mazo | Canales que la jugaron | Victoria jugada |
|---|---|---|---|---|---|---|
| Mr. Jagger (`jagger`) | legendaria | 10 | 1578 | 52.1 % | 392 | 76.0 % |
| Ibai (`ibai`) | legendaria | 7 | 1576 | 50.1 % | 919 | 52.9 % |
| AuronPlay (`auron`) | legendaria | 7 | 1588 | 46.7 % | 903 | 48.3 % |
| Dross (`dross`) | legendaria | 7 | 1626 | 55.6 % | 934 | 62.3 % |
| TheGrefg (`grefg`) | legendaria | 6 | 1632 | 45.5 % | 917 | 46.0 % |
| ElXokas (`xokas`) | epica | 4 | 2003 | 48.6 % | 1108 | 52.3 % |
| Chusommontero (`chusom`) | epica | 5 | 2054 | 52.7 % | 1195 | 58.2 % |
| Willyrex (`willy`) | epica | 5 | 2007 | 53.5 % | 1161 | 60.8 % |
| LMDShow (`lmd`) | epica | 5 | 3752 | 52.5 % | 2246 | 55.1 % |
| Jordi Wild (`jordi`) | epica | 6 | 2052 | 50.6 % | 1166 | 55.4 % |
| Knekro (`knekro`) | epica | 6 | 1929 | 50.1 % | 1098 | 51.7 % |
| Política (`politica`) | epica | 3 | 3971 | 48.9 % | 2153 | 50.6 % |
| Suckway (`suckway`) | epica | 6 | 4029 | 51.1 % | 2217 | 51.6 % |
| Dalas (`dalas`) | rara | 4 | 2375 | 52.0 % | 1368 | 56.2 % |
| ElMillor (`millor`) | rara | 3 | 2392 | 56.1 % | 1428 | 63.2 % |
| Andorra (`andorra`) | rara | 3 | 2441 | 46.7 % | 1359 | 42.8 % |
| Alexelcapo-san (`alexel`) | rara | 4 | 2400 | 47.6 % | 1428 | 49.6 % |
| Horcus (`horcus`) | rara | 3 | 2308 | 50.6 % | 1335 | 52.1 % |
| Mixwell (`mixwell`) | rara | 4 | 2344 | 52.3 % | 1375 | 54.5 % |
| CameraCafé (`camera`) | rara | 3 | 3752 | 52.5 % | 2164 | 57.4 % |
| Momoladinastia (`momo`) | rara | 3 | 2343 | 52.5 % | 1336 | 57.3 % |
| Tonacho terrorista (`tonachot`) | rara | 2 | 2333 | 48.9 % | 1364 | 48.2 % |
| Pionera del clan Pambisito (`pionera`) | rara | 3 | 2397 | 51.3 % | 1384 | 52.5 % |
| ASMR (`asmr`) | rara | 0 | 3691 | 46.9 % | 1371 | 67.5 % |
| Patentado (`patentado`) | rara | 1 | 3573 | 47.6 % | 2213 | 47.2 % |
| Impuestos (`impuestos`) | rara | 4 | 3620 | 47.7 % | 2189 | 47.6 % |
| Lag (`lag`) | rara | 2 | 3598 | 47.7 % | 2071 | 45.0 % |
| Raid (`raid`) | rara | 4 | 3592 | 55.5 % | 1935 | 58.9 % |
| Facturas (`facturas`) | rara | 4 | 3608 | 53.7 % | 1799 | 55.3 % |
| Twitch (`twitch`) | rara | 1 | 3630 | 50.7 % | 5035 | 48.7 % |
| Podcast (`podcast`) | rara | 6 | 3663 | 50.3 % | 1586 | 73.2 % |
| Polimoooorf (`polimorf`) | rara | 4 | 3717 | 49.0 % | 2188 | 48.7 % |
| Paracetamor (`paracetamor`) | comun | 2 | 2793 | 49.7 % | 1575 | 50.5 % |
| Tonacho (`tonacho`) | comun | 2 | 2762 | 49.4 % | 1593 | 47.5 % |
| Streamer (`streamer`) | comun | 1 | 2739 | 50.9 % | 1712 | 52.1 % |
| Hot Tub Streamer (`hottub`) | comun | 2 | 2723 | 51.1 % | 1535 | 50.7 % |
| Garmy (`garmy`) | comun | 3 | 2800 | 52.4 % | 1633 | 54.5 % |
| Andiamo (`andiamo`) | comun | 2 | 2771 | 47.7 % | 1575 | 46.0 % |
| Programador (`programador`) | comun | 0 | 2735 | 49.6 % | 1821 | 47.9 % |
| Otaku (`otaku`) | comun | 1 | 2796 | 51.3 % | 1689 | 51.5 % |
| MLDR (`mldr`) | comun | 2 | 2698 | 51.0 % | 1547 | 52.2 % |
| Barbeq (`barbeq`) | comun | 6 | 2772 | 49.8 % | 1668 | 50.2 % |
| Big Chungus (`chungus`) | comun | 7 | 2735 | 49.8 % | 1633 | 48.2 % |
| Lucille (`lucille`) | comun | 4 | 2743 | 48.9 % | 1592 | 47.7 % |
| Shylily (`shylily`) | comun | 5 | 2778 | 47.5 % | 1693 | 46.1 % |
| Esportmaniacos (`esport`) | comun | 4 | 2775 | 49.4 % | 1571 | 48.7 % |
| Cállate (`callate`) | comun | 2 | 4038 | 49.5 % | 2124 | 45.7 % |
| Piromancia (`piromancia`) | comun | 2 | 3962 | 50.6 % | 2212 | 50.5 % |
| La caída de los influencers (`caida`) | rara | 2 | 2346 | 45.1 % | 766 | 39.9 % |
| Colaboración con gran marca (`colaboracion`) | epica | 3 | 1980 | 46.4 % | 1207 | 45.8 % |
| La Velada del Año (`velada`) | rara | 2 | 2312 | 45.4 % | 842 | 55.0 % |
| Reddit (`reddit`) | epica | 2 | 1946 | 46.5 % | 956 | 50.1 % |
