// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import { defineComponent, h } from "vue";

import Settings from "../Index.vue";

const Shell = defineComponent({
    setup:
        (_, { slots }) =>
        () =>
            h("div", slots.default?.()),
});
const mountSettings = () =>
    mount(Settings, { global: { stubs: { AppShell: Shell } } });

describe("Ajustes: interruptores (v0.6/29)", () => {
    it("cada ajuste es un role=switch con aria-checked y toda la fila es tocable", async () => {
        const w = mountSettings();
        const sw = w.find('[data-testid="setting-reduceMotion"]');
        expect(sw.attributes("role")).toBe("switch");
        const before = sw.attributes("aria-checked");
        expect(["true", "false"]).toContain(before);
        // La fila entera es el interruptor: el título está dentro.
        expect(sw.text()).toContain("Reducir movimiento");
        await sw.trigger("click");
        expect(sw.attributes("aria-checked")).not.toBe(before);
        expect(w.findAll('[role="switch"]').length).toBe(6);
    });

    it("PROBAR VIBRACIÓN tiene borde discontinuo", () => {
        expect(
            mountSettings().find('[data-testid="test-vibration"]').classes(),
        ).toContain("border-dashed");
    });
});
