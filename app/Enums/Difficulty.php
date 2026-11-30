<?php

namespace App\Enums;

/** Dificultad de la IA (GLOSSARY, CAP12-F01): Fácil, Normal o Difícil. Solo cambia las decisiones de la IA, no las reglas (OQ-012). */
enum Difficulty: string
{
    case Easy = 'easy';
    case Normal = 'normal';
    case Hard = 'hard';
}
