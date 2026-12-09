import test from "node:test";
import assert from "node:assert/strict";
import { hasPermission, navigationItems } from "../assets/js/server-ui.mjs";

test("capacidades exigem uma lista válida e o nome exato", () => {
  assert.equal(hasPermission({ permissoes: ["status_gerenciar"] }, "status_gerenciar"), true);
  assert.equal(hasPermission({ permissoes: ["dados_pessoais"] }, "dados_pessoais_exportar"), false);
  assert.equal(hasPermission({ permissoes: "status_gerenciar" }, "status_gerenciar"), false);
  assert.equal(hasPermission(null, "status_gerenciar"), false);
});

test("navegação mantém recursos comuns e limita catálogo a gestores", () => {
  const agent = navigationItems({ permissoes: ["atendimento"] });
  assert.deepEqual(agent.map(([key]) => key), [
    "painel",
    "ocorrencias",
    "alertas",
    "animais",
    "mapas",
    "relatorios",
    "conta",
  ]);
  assert.equal(agent.some(([key]) => key === "usuarios"), false);
  const manager = navigationItems({ permissoes: ["atendimento", "status_gerenciar"] });
  assert.equal(manager.some(([key]) => key === "status"), true);
  assert.equal(manager.at(-1)[0], "conta");
  const admin = navigationItems({ permissoes: ["atendimento", "usuarios_administrar"] });
  assert.equal(admin.some(([key]) => key === "usuarios"), true);
});
