# Informe de equilibrio

Generado con `npm run sim:report -- --games 4000 --seed 1` (IA Normal contra IA Normal, catálogo de `database/data/cartas.json`).

## Quien empieza

- Partidas: 4000 (decididas: 4000, empates: 0, cortadas por límite de turnos: 0).
- Victorias de quien empieza: 52.3 %.
- Duración media: 17.1 turnos.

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
| Mr. Jagger (`jagger`) | legendaria | 10 | 1591 | 53.7 % | 345 | 76.5 % |
| Ibai (`ibai`) | legendaria | 7 | 1615 | 48.7 % | 934 | 52.5 % |
| AuronPlay (`auron`) | legendaria | 7 | 1613 | 47.1 % | 931 | 47.2 % |
| Dross (`dross`) | legendaria | 7 | 1574 | 55.5 % | 915 | 58.7 % |
| TheGrefg (`grefg`) | legendaria | 6 | 1607 | 45.2 % | 930 | 44.2 % |
| ElXokas (`xokas`) | epica | 4 | 2610 | 48.5 % | 1402 | 53.1 % |
| Chusommontero (`chusom`) | epica | 5 | 2697 | 50.9 % | 1564 | 54.3 % |
| Willyrex (`willy`) | epica | 5 | 2633 | 53.2 % | 1539 | 61.1 % |
| LMDShow (`lmd`) | epica | 5 | 4552 | 50.9 % | 2634 | 53.7 % |
| Jordi Wild (`jordi`) | epica | 6 | 2740 | 50.7 % | 1565 | 55.1 % |
| Knekro (`knekro`) | epica | 6 | 2587 | 46.9 % | 1426 | 46.8 % |
| Política (`politica`) | epica | 3 | 4044 | 48.5 % | 2095 | 47.3 % |
| Suckway (`suckway`) | epica | 6 | 3956 | 51.5 % | 2114 | 52.8 % |
| Dalas (`dalas`) | rara | 4 | 2783 | 50.1 % | 1519 | 52.8 % |
| ElMillor (`millor`) | rara | 3 | 2819 | 53.6 % | 1562 | 59.1 % |
| Andorra (`andorra`) | rara | 3 | 2816 | 46.3 % | 1559 | 40.4 % |
| Alexelcapo-san (`alexel`) | rara | 4 | 2720 | 48.7 % | 1466 | 50.2 % |
| Horcus (`horcus`) | rara | 3 | 2767 | 50.5 % | 1567 | 51.1 % |
| Mixwell (`mixwell`) | rara | 4 | 2779 | 50.5 % | 1507 | 53.6 % |
| CameraCafé (`camera`) | rara | 3 | 4552 | 50.9 % | 2431 | 56.5 % |
| Momoladinastia (`momo`) | rara | 3 | 2726 | 51.4 % | 1500 | 53.3 % |
| Tonacho terrorista (`tonachot`) | rara | 2 | 2806 | 49.9 % | 1548 | 49.5 % |
| Pionera del clan Pambisito (`pionera`) | rara | 3 | 2767 | 50.0 % | 1526 | 52.2 % |
| ASMR (`asmr`) | rara | 0 | 3660 | 48.6 % | 1337 | 69.6 % |
| Patentado (`patentado`) | rara | 1 | 3582 | 48.1 % | 2203 | 48.1 % |
| Impuestos (`impuestos`) | rara | 4 | 3643 | 47.2 % | 2046 | 46.4 % |
| Lag (`lag`) | rara | 2 | 3587 | 47.8 % | 2017 | 46.6 % |
| Raid (`raid`) | rara | 4 | 3663 | 53.6 % | 1778 | 58.1 % |
| Facturas (`facturas`) | rara | 4 | 3643 | 52.6 % | 1833 | 55.8 % |
| Twitch (`twitch`) | rara | 1 | 3661 | 52.1 % | 5096 | 49.3 % |
| Podcast (`podcast`) | rara | 6 | 3687 | 50.4 % | 1567 | 70.6 % |
| Polimoooorf (`polimorf`) | rara | 4 | 3681 | 49.0 % | 2050 | 49.2 % |
| Paracetamor (`paracetamor`) | comun | 2 | 2710 | 50.6 % | 1525 | 52.7 % |
| Tonacho (`tonacho`) | comun | 2 | 2706 | 48.8 % | 1495 | 47.2 % |
| Streamer (`streamer`) | comun | 1 | 2730 | 50.0 % | 1633 | 48.9 % |
| Hot Tub Streamer (`hottub`) | comun | 2 | 2706 | 50.2 % | 1479 | 49.0 % |
| Garmy (`garmy`) | comun | 3 | 2686 | 51.7 % | 1431 | 54.2 % |
| Andiamo (`andiamo`) | comun | 2 | 2676 | 49.4 % | 1440 | 47.2 % |
| Programador (`programador`) | comun | 0 | 2760 | 49.5 % | 1790 | 48.9 % |
| Otaku (`otaku`) | comun | 1 | 2770 | 52.1 % | 1597 | 52.5 % |
| MLDR (`mldr`) | comun | 2 | 2783 | 52.0 % | 1550 | 54.1 % |
| Barbeq (`barbeq`) | comun | 6 | 2778 | 48.6 % | 1658 | 48.9 % |
| Big Chungus (`chungus`) | comun | 7 | 2718 | 50.8 % | 1621 | 49.7 % |
| Lucille (`lucille`) | comun | 4 | 2715 | 48.5 % | 1504 | 48.3 % |
| Shylily (`shylily`) | comun | 5 | 2802 | 47.3 % | 1670 | 45.7 % |
| Esportmaniacos (`esport`) | comun | 4 | 2760 | 49.3 % | 1494 | 50.4 % |
| Cállate (`callate`) | comun | 2 | 4044 | 49.1 % | 2144 | 46.5 % |
| Piromancia (`piromancia`) | comun | 2 | 3956 | 50.9 % | 2105 | 51.5 % |
