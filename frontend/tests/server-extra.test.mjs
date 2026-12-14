import test from "node:test";
import assert from "node:assert/strict";
import { groupPacks, localMonthBounds } from "../assets/js/server.mjs";

test("mês padrão respeita a virada local em GMT−3", () => {
  assert.deepEqual(localMonthBounds(new Date("2027-01-01T01:00:00Z")), {
    inicio: "2026-12-01", fim: "2026-12-31",
  });
  assert.deepEqual(localMonthBounds(new Date("2026-02-15T12:00:00Z")), {
    inicio: "2026-02-01", fim: "2026-02-28",
  });
});

test("matilhas repetidas aparecem uma vez com seus animais da página", () => {
  const grouped = groupPacks([
    { animal: { id: 1, codigo: "AN-1" }, matilha: [{ id: 7, nome: "Centro" }] },
    { animal: { id: 2, codigo: "AN-2" }, matilha: [{ id: 7, nome: "Centro" }, { id: 8, nome: "Norte" }] },
  ]);
  assert.deepEqual(grouped.map(({ pack, animals }) => [pack.id, animals.map((animal) => animal.id)]), [
    [7, [1, 2]], [8, [2]],
  ]);
});
