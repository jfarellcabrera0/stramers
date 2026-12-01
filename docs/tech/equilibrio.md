# Informe de equilibrio

Generado con `npm run sim:report -- --games 4000 --seed 1` (IA Normal contra IA Normal, catálogo de `database/data/cartas.json`).

## Quien empieza

- Partidas: 4000 (decididas: 4000, empates: 0, cortadas por límite de turnos: 0).
- Victorias de quien empieza: 52.1 %.
- Duración media: 17.0 turnos.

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
