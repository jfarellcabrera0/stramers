// El tutorial en el servidor (CAP22-F01-AC02): solo se acepta la acción del paso actual. El paso vive en `state.tutorialStep`
// (cuántos pasos de acción lleva hechos), así que lo impone el servidor y no depende del navegador. Los pasos son datos de
// `Game/tutorial/steps.js`, los mismos que lee la pantalla.
import { ACTION_STEPS, allows } from '../tutorial/steps.js';

/** ¿Es una partida de tutorial? El paso solo existe en ellas. */
export const isTutorial = (state) => Number.isInteger(state.tutorialStep);

/** ¿Permite el paso actual esta acción? Con todos los pasos hechos no permite ninguna. */
export const stepAllows = (state, action) => allows(ACTION_STEPS[state.tutorialStep]?.allow, action);

/** Las acciones legales que deja pasar el paso actual: el resto no se ofrece al navegador. */
export const gateActions = (state, actions) => actions.filter((action) => stepAllows(state, action));

/** El mismo estado con el paso siguiente (tras aplicar la acción permitida). */
export const advance = (state) => ({ ...state, tutorialStep: state.tutorialStep + 1 });

/** Lo que recibe el navegador: cuántos pasos de acción lleva hechos, cuántos hay y si ha terminado. */
export const tutorialInfo = (state) => ({ step: state.tutorialStep, total: ACTION_STEPS.length, done: state.tutorialStep >= ACTION_STEPS.length });
