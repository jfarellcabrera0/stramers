// @vitest-environment happy-dom
import { readFileSync } from "node:fs";
import { resolve } from "node:path";
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import {
    filterEvents,
    legalActionsFor,
    viewFor,
} from "../../../Game/engine/index.js";
import { giveTurn, newMatch } from "../../../Game/engine/__tests__/helpers.js";
import { playVisuals } from "../../../Game/ui/effects.js";
import ChannelSide from "@/Components/Match/ChannelSide.vue";
import Play from "../Play.vue";

window.matchMedia ??= () => ({
    matches: false,
    addEventListener() {},
    removeEventListener() {},
});
HTMLCanvasElement.prototype.getContext = () =>
    new Proxy({}, { get: () => () => ({}), set: () => true });
globalThis.route = (name) => `/${name}`;
vi.mock("@inertiajs/vue3", () => ({
    Head: { render: () => null },
    router: { post: vi.fn(), visit: vi.fn(), reload: vi.fn(), on: vi.fn() },
    usePage: () => ({ props: { auth: { user: { id: 1 } } } }),
}));
vi.mock("@/echo", () => ({ getEcho: () => null }));
vi.mock("@/Game/ui/sound.js", () => {
    const sound = {
        on: false,
        play: () => {},
        toggle: () => (sound.on = !sound.on),
    };

    return { sound };
});

const css = readFileSync(
    resolve(process.cwd(), "resources/css/match-design.css"),
    "utf8",
);

function mountPlay(units = 0) {
    const state = newMatch(9);
    giveTurn(state, 0);
    const props = {
        matchId: 1,
        seq: 3,
        view: viewFor(state, 0),
        legalActions: legalActionsFor(state, 0),
        events: filterEvents([], 0),
    };

    return mount(Play, { props });
}

describe("la mesa se parece a la imagen (v0.6/36)", () => {
    it("CAP23_F01_AC03 Mesa: cartas con arte, del mismo tamaño que los huecos y sin estirarse", () => {
        expect(css).toMatch(
            /\.match \.board \.card, \.match \.slot, \.match \.drop-ghost \{[^}]*aspect-ratio: 4 \/ 5/,
        );
        expect(css).toMatch(
            /\.match \.board \.card, \.match \.slot, \.match \.drop-ghost \{[^}]*width: min\(80px, calc\(\(100% - 16px\) \/ 5\)\)/,
        );
        expect(css).toMatch(
            /\.match \.board \.card, \.match \.slot, \.match \.drop-ghost \{[^}]*min-width: 0/,
        );
        expect(css).toMatch(/\.match \.board \{[^}]*overflow: hidden/);
    });

    it("CAP23_F01_AC03 Mesa: sin carta elegida no hay huecos vacíos y la unidad muestra arte, nombre, ataque y vida", () => {
        const wrapper = mountPlay();
        const own = wrapper.get("[data-drop=board]");
        expect(own.findAll(".slot")).toHaveLength(0);
        expect(wrapper.find("[data-testid=slot-hint]").exists()).toBe(false);
        for (const card of own.findAll(".card")) {
            expect(card.find(".art").exists()).toBe(true);
            expect(card.find(".name").exists()).toBe(true);
            expect(card.find(".stat.atk").exists()).toBe(true);
            expect(card.find(".stat.hp").exists()).toBe(true);
        }
    });

    it("CAP23_F01_AC04 Mano: las 7 cartas caben en el ancho sin cortes (encogen y se solapan)", () => {
        expect(css).toMatch(/\.match \.hand \{[^}]*width: 100%/);
        expect(css).toMatch(/\.match \.hand \.card \{[^}]*flex: 0 1/);
        expect(css).toMatch(/\.match \.hand \.card \{[^}]*min-width: 0/);
        expect(css).toMatch(/\.match \.hand \.card \{[^}]*margin-inline: -/);
        expect(css).toMatch(/\.match \.hand-wrap \{[^}]*overflow: visible/);
    });

    it("CAP23_F01_AC04 Pulgar: en móvil la mesa ocupa la pantalla y mano, bits y FIN DE TURNO quedan abajo", () => {
        expect(css).toMatch(
            /@media \(max-width: 600px\)[\s\S]*\.match \.table \{[^}]*min-height: calc\(100dvh/,
        );
        expect(css).toMatch(/\.match \.hand-wrap \{[^}]*margin-top: auto/);
        expect(css).toMatch(/\.match \.dock \{[^}]*flex-wrap: nowrap/);
    });

    it("CAP23_F01_AC04 Sin desplazamiento horizontal ni cortes a 360, 390 y 1280 px", () => {
        expect(css).toMatch(/\.match \{[^}]*overflow-x: clip/);
        expect(css).toMatch(
            /\.match \.wrap, \.match \.table, \.match \.stage \{[^}]*min-width: 0/,
        );
    });

    it("CAP23_F01_AC04 Cinta «TU TURNO» entre las dos mesas y etiqueta BITS en tamaño normal", () => {
        const wrapper = mountPlay();
        expect(wrapper.get(".mid [data-testid=turn]").text()).toMatch(
            /Tu turno/,
        );
        expect(css).toMatch(
            /\.match \.status \.turn \{[^}]*text-transform: uppercase/,
        );
        expect(css).toMatch(/\.match \.bits-label \{[^}]*font-size: 1em/);
    });

    it("CAP23_F01_AC03 Mesa: con una carta elegida se marcan los huecos libres y se dice «Toca el hueco para jugarla»", () => {
        const wrapper = mountPlay();
        const own = wrapper
            .findAllComponents(ChannelSide)
            .find((c) => c.props("mine"));
        const props = { ...own.props(), drop: false };
        const free = 5 - props.channel.board.length;
        expect(mount(ChannelSide, { props }).findAll(".slot")).toHaveLength(0);
        const marked = mount(ChannelSide, { props: { ...props, drop: true } });
        expect(marked.findAll(".slot")).toHaveLength(free);
        expect(marked.get("[data-testid=slot-hint]").text()).toBe(
            "Toca el hueco para jugarla",
        );
    });

    it("CAP23_F01_AC01 Retratos pequeños con ♥ viewers y mazo/mano como reversos", () => {
        const wrapper = mountPlay();
        for (const side of wrapper.findAll(".side")) {
            expect(side.find(".portrait .heart").exists()).toBe(true);
            expect(side.find(".backs .back").exists()).toBe(true);
        }
        expect(wrapper.findAll("[data-testid=hand-backs] .back").length).toBe(
            wrapper.vm.rival.handCount,
        );
        expect(css).toMatch(/\.match \.back \{/);
    });

    it("CAP23_F01_AC04 FIN DE TURNO oscuro de 160×64 que late solo sin jugadas; no queda «Pasar turno»", () => {
        const wrapper = mountPlay();
        const btn = wrapper.get("[data-testid=end-turn]");
        expect(btn.text().toUpperCase()).toBe("FIN DE TURNO");
        expect(wrapper.text()).not.toContain("Pasar turno");
        expect(btn.classes()).not.toContain("pulse"); // con jugadas posibles no late
        expect(css).toMatch(
            /\.match #endTurn \{[^}]*width: 160px[^}]*height: 64px/,
        );
        expect(css).toMatch(/\.match #endTurn\.pulse \{[^}]*animation/);
        expect(css).toMatch(
            /prefers-reduced-motion[\s\S]*#endTurn\.pulse \{[^}]*animation: none/,
        );
    });

    it("CAP23_F01_AC03 Rastro punteado de ataque de la criatura al objetivo, apagado con movimiento reducido", () => {
        expect(css).toMatch(
            /\.match \.attack-trail line \{[^}]*stroke-dasharray/,
        );
        expect(css).toMatch(
            /prefers-reduced-motion[\s\S]*\.attack-trail line \{[^}]*animation: none/,
        );
    });

    it("CAP23_F01_AC04 Fondo con la retícula del diseño; el ticker y el escenario no restan sitio a la mesa", () => {
        const wrapper = mountPlay();
        expect(css).toMatch(
            /\.match \{[^}]*background-image:[^;]*linear-gradient/,
        );
        expect(wrapper.find(".stage-strip").exists()).toBe(false); // sin escenario no se pinta
        expect(wrapper.get("header.top .ticker").exists()).toBe(true);
        expect(wrapper.find(".table .ticker").exists()).toBe(false);
    });

    it("CAP23_F01_AC04 El flotante «+1 bit» sale por debajo del retrato, no sobre el nombre del canal", () => {
        document.body.innerHTML =
            '<div id="root"><section class="table"><div data-key="face0"></div></section></div><div id="fxLayer"></div>';
        const root = document.getElementById("root");
        root.querySelector("[data-key=face0]").getBoundingClientRect = () => ({
            left: 100,
            top: 200,
            width: 200,
            height: 60,
            right: 300,
            bottom: 260,
        });
        Element.prototype.animate = () => ({ onfinish: null });
        playVisuals(
            root,
            document.getElementById("fxLayer"),
            {
                floats: [{ key: "face0", text: "+1 bit", kind: "bit" }],
                dying: [],
                shake: false,
            },
            {},
        );
        const el = document.querySelector(".float.bit");
        expect(parseFloat(el.style.top)).toBeGreaterThanOrEqual(260 - 10);
        expect(parseFloat(el.style.left)).toBeGreaterThan(200);
    });
});
