// Reglas numéricas del combate, idénticas a las del prototipo v0.10.
export const MAX_VIEWERS = 20; // viewers con los que empieza cada canal
export const MAX_BOARD = 5; // creadores y construcciones en la mesa
export const MAX_HAND = 8; // cartas en la mano
export const MAX_BITS = 10; // los bits crecen 1 por turno hasta 10
export const COMEBACK_GAP = 5; // remontada: 5 o más viewers por detrás
export const LOW_VIEWERS = 6; // aviso cuando un canal baja de 7 viewers
export const GREFG_TURNS = 3; // turnos que TheGrefg debe sobrevivir para ganar
export const FIRST_HAND = 3; // quien empieza roba 3; el otro, 4 y un Twitch
export const SECOND_HAND = 4;
export const MAX_SIM_TURNS = 80;
