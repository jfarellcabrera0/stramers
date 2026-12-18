// @vitest-environment happy-dom
import { readFileSync } from "node:fs";
import { resolve } from "node:path";
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { filterEvents, legalActionsFor, viewFor } from "../../../Game/engine/index.js";
import { giveTurn, newMatch } from "../../../Game/engine/__tests__/helpers.js";
import Play from "../Play.vue";

window.matchMedia ??= () => ({ matches: false, addEventListener() {}, removeEventListener() {} });
HTMLCanvasElement.prototype.getContext = () => new Proxy({}, { get: () => () => ({}), set: () => true });
globalThis.route = (name) => `/${name}`;
vi.mock("@inertiajs/vue3", () => ({
    Head: { render: () => null },
    router: { post: vi.fn(), visit: vi.fn(), reload: vi.fn(), on: vi.fn() },
    usePage: () => ({ props: { auth: { user: { id: 1 } } } }),
}));
vi.mock("@/echo", () => ({ getEcho: () => null }));
vi.mock("@/Game/ui/sound.js", () => ({ sound: { on: false, play: () => {}, toggle: () => false } }));

const css = readFileSync(resolve(process.cwd(), "resources/css/match-design.css"), "utf8");
const lg = css.slice(css.indexOf("@media (min-width: 1024px)"));

function mountPlay() {
    const state = newMatch(9);
    giveTurn(state, 0);
    return mount(Play, { attachTo: document.body, props: { matchId: 1, seq: 3, view: viewFor(state, 0), legalActions: legalActionsFor(state, 0), events: filterEvents([], 0) } });
}
const over = (el, type) => { const e = new Event(type, { bubbles: true }); e.pointerType = "mouse"; el.dispatchEvent(e); };

describe("la mesa de PC a pantalla (v0.6/62)", () => {
    it("CAP11_F01_AC15 la vista previa flota al pasar el ratón y no cambia la mesa", async () => {
        const w = mountPlay();
        const tableBefore = w.find("#table").html();
        expect(w.find('[data-testid="hover-preview"]').exists()).toBe(false);
        const card = w.find("[data-hand]");
        over(card.element, "pointerover");
        await w.vm.$nextTick();
        const prev = w.find('[data-testid="hover-preview"]');
        expect(prev.exists()).toBe(true);
        expect(w.find("#table").element.contains(prev.element)).toBe(false);
        expect(prev.attributes("style")).toMatch(/left/);
        expect(w.find("#table").html()).toBe(tableBefore);
        over(card.element, "pointerout");
        await w.vm.$nextTick();
        expect(w.find('[data-testid="hover-preview"]').exists()).toBe(false);
        w.unmount();
    });
    it("el aviso de texto de la vista previa ya no está", () => {
        const w = mountPlay();
        expect(w.text()).not.toContain("Pasa el ratón");
        w.unmount();
    });
    it("CSS: en escritorio ocupa 100dvh, fija la vista previa y pone FIN DE TURNO a la derecha entre las mesas", () => {
        expect(lg).toMatch(/\.match \{[^}]*height: 100dvh[^}]*overflow: hidden/);
        expect(css).toMatch(/\.hover-preview \{ position: fixed; z-index: 40/);
        expect(lg).toMatch(/\.match #endTurn \{ grid-column: 2; grid-row: 1 \/ span 3; align-self: center/);
        expect(lg).toMatch(/\.match \.chat \{[^}]*height: auto/);
        expect(lg).toMatch(/\.match \.dock \{ display: contents/);
    });
});
