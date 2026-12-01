<script setup>
// Cuenta atrás de los últimos segundos del turno (CAP18-F02-AC04): la ven los dos jugadores. Solo muestra lo que calcula
// el servidor; si se agota, es el servidor quien pasa el turno.
defineProps({
    seconds: { type: Number, required: true },
    mine: { type: Boolean, default: false }, // el turno que se agota es el mío
});
</script>

<template>
    <div class="countdown" role="timer" data-testid="countdown">
        <span class="countdown-num" aria-hidden="true">{{ seconds }}</span>
        <span class="countdown-text">{{ mine ? 'Se acaba tu tiempo: pasa el turno o lo pasará el servidor' : 'Al rival se le acaba el tiempo' }}</span>
    </div>
</template>
