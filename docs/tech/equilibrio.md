# Informe de equilibrio

Generado con `npm run sim:report -- --games 4000 --seed 1` (IA Normal contra IA Normal, catálogo de `database/data/cartas.json`).

## Quien empieza

- Partidas: 4000 (decididas: 4000, empates: 0, cortadas por límite de turnos: 0).
- Victorias de quien empieza: 52.5 %.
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
| Mr. Jagger (`jagger`) | legendaria | 10 | 1545 | 52.8 % | 321 | 76.3 % |
| Ibai (`ibai`) | legendaria | 7 | 1627 | 48.5 % | 865 | 49.8 % |
| AuronPlay (`auron`) | legendaria | 7 | 1589 | 47.2 % | 907 | 47.3 % |
| Dross (`dross`) | legendaria | 7 | 1625 | 54.7 % | 875 | 60.2 % |
| TheGrefg (`grefg`) | legendaria | 6 | 1614 | 46.8 % | 933 | 46.1 % |
| ElXokas (`xokas`) | epica | 4 | 2617 | 50.2 % | 1403 | 53.5 % |
| Chusommontero (`chusom`) | epica | 5 | 2749 | 51.3 % | 1558 | 55.9 % |
| Willyrex (`willy`) | epica | 5 | 2661 | 52.6 % | 1469 | 61.3 % |
| LMDShow (`lmd`) | epica | 5 | 4530 | 51.4 % | 2579 | 54.1 % |
| Jordi Wild (`jordi`) | epica | 6 | 2590 | 50.7 % | 1472 | 56.3 % |
| Knekro (`knekro`) | epica | 6 | 2748 | 45.7 % | 1542 | 47.3 % |
| Política (`politica`) | epica | 3 | 4032 | 50.1 % | 2074 | 49.4 % |
| Suckway (`suckway`) | epica | 6 | 3968 | 49.9 % | 2133 | 50.5 % |
| Dalas (`dalas`) | rara | 4 | 2757 | 50.8 % | 1540 | 52.3 % |
| ElMillor (`millor`) | rara | 3 | 2761 | 53.0 % | 1482 | 58.6 % |
| Andorra (`andorra`) | rara | 3 | 2830 | 46.5 % | 1517 | 43.0 % |
| Alexelcapo-san (`alexel`) | rara | 4 | 2774 | 46.9 % | 1501 | 48.2 % |
| Horcus (`horcus`) | rara | 3 | 2753 | 49.7 % | 1513 | 52.7 % |
| Mixwell (`mixwell`) | rara | 4 | 2792 | 51.1 % | 1512 | 54.5 % |
| CameraCafé (`camera`) | rara | 3 | 4530 | 51.4 % | 2446 | 57.3 % |
| Momoladinastia (`momo`) | rara | 3 | 2783 | 52.1 % | 1564 | 55.4 % |
| Tonacho terrorista (`tonachot`) | rara | 2 | 2775 | 49.2 % | 1540 | 49.0 % |
| Pionera del clan Pambisito (`pionera`) | rara | 3 | 2772 | 50.1 % | 1489 | 49.8 % |
| ASMR (`asmr`) | rara | 0 | 3632 | 49.0 % | 1370 | 69.3 % |
| Patentado (`patentado`) | rara | 1 | 3682 | 48.7 % | 2268 | 48.5 % |
| Impuestos (`impuestos`) | rara | 4 | 3629 | 46.3 % | 2104 | 46.6 % |
| Lag (`lag`) | rara | 2 | 3685 | 47.9 % | 2029 | 46.2 % |
| Raid (`raid`) | rara | 4 | 3662 | 54.5 % | 1877 | 58.1 % |
| Facturas (`facturas`) | rara | 4 | 3617 | 53.2 % | 1782 | 55.6 % |
| Twitch (`twitch`) | rara | 1 | 3648 | 53.5 % | 5062 | 49.4 % |
| Podcast (`podcast`) | rara | 6 | 3586 | 49.6 % | 1477 | 71.1 % |
| Polimoooorf (`polimorf`) | rara | 4 | 3648 | 48.6 % | 2014 | 49.5 % |
| Paracetamor (`paracetamor`) | comun | 2 | 2672 | 50.7 % | 1463 | 51.0 % |
| Tonacho (`tonacho`) | comun | 2 | 2771 | 49.0 % | 1499 | 47.2 % |
| Streamer (`streamer`) | comun | 1 | 2714 | 52.0 % | 1579 | 51.0 % |
| Hot Tub Streamer (`hottub`) | comun | 2 | 2741 | 50.0 % | 1475 | 50.2 % |
| Garmy (`garmy`) | comun | 3 | 2755 | 51.7 % | 1507 | 54.3 % |
| Andiamo (`andiamo`) | comun | 2 | 2695 | 48.8 % | 1462 | 46.8 % |
| Programador (`programador`) | comun | 0 | 2843 | 49.8 % | 1833 | 48.2 % |
| Otaku (`otaku`) | comun | 1 | 2719 | 51.7 % | 1587 | 50.7 % |
| MLDR (`mldr`) | comun | 2 | 2710 | 51.7 % | 1437 | 53.1 % |
| Barbeq (`barbeq`) | comun | 6 | 2731 | 51.1 % | 1666 | 52.2 % |
| Big Chungus (`chungus`) | comun | 7 | 2748 | 49.3 % | 1588 | 48.9 % |
| Lucille (`lucille`) | comun | 4 | 2773 | 48.7 % | 1504 | 47.6 % |
| Shylily (`shylily`) | comun | 5 | 2765 | 46.7 % | 1644 | 44.9 % |
| Esportmaniacos (`esport`) | comun | 4 | 2730 | 50.0 % | 1492 | 51.1 % |
| Cállate (`callate`) | comun | 2 | 3970 | 48.2 % | 2086 | 46.5 % |
| Piromancia (`piromancia`) | comun | 2 | 4030 | 51.8 % | 2209 | 53.2 % |
