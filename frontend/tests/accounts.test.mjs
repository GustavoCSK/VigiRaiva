import test from "node:test";
import assert from "node:assert/strict";
import { isPasswordFormValid, passwordByteError, passwordHint, profileOptions, perfilLabel } from "../assets/js/accounts.mjs";

test("legacy account keeps an unset profile until an explicit choice", () => {
  const unset = profileOptions(null);
  assert.match(unset, /<option value="" selected disabled>Perfil não definido \(legado\) — selecione um perfil<\/option>/);
  assert.doesNotMatch(unset, /value="agente" selected/);
  assert.match(profileOptions("gestor"), /value="gestor" selected/);
});

test("username pattern accepts the backend contract and rejects invalid characters", () => {
  const pattern = new RegExp("^[A-Za-z0-9._-]{3,64}$");
  assert.equal(pattern.test("joao.silva"), true);
  assert.equal(pattern.test("admin_01"), true);
  assert.equal(pattern.test("a-b.c_d"), true);
  assert.equal(pattern.test("a"), false);       // below minlength
  assert.equal(pattern.test("a".repeat(65)), false); // above maxlength
  assert.equal(pattern.test("a b"), false);    // space not allowed
  assert.equal(pattern.test("a@b"), false);    // @ not allowed
  assert.equal(pattern.test("a+b"), false);    // + not allowed
  assert.equal(pattern.test("a<b"), false);    // < not allowed
});

test("new user form leaves the profile unset until an explicit choice", () => {
  const unset = profileOptions("");
  assert.match(unset, /<option value="" selected disabled>Perfil não definido \(legado\) — selecione um perfil<\/option>/);
  assert.doesNotMatch(unset, /value="agente" selected/);
});

test("perfilLabel mostra estado legado claramente", () => {
  assert.equal(perfilLabel(null), "Não definido");
  assert.equal(perfilLabel(undefined), "Não definido");
  assert.equal(perfilLabel(""), "Não definido");
  assert.equal(perfilLabel("agente"), "agente");
  assert.equal(perfilLabel("gestor"), "gestor");
  assert.equal(perfilLabel("administrador"), "administrador");
});

test("new passwords use UTF-8 byte boundaries", () => {
  assert.match(passwordByteError("a".repeat(11)), /12 bytes/);
  assert.equal(passwordByteError("a".repeat(12)), "");
  assert.equal(passwordByteError("a".repeat(72)), "");
  assert.match(passwordByteError("a".repeat(73)), /72 bytes/);
  assert.equal(passwordByteError("é".repeat(6)), "");
  assert.equal(passwordByteError("é".repeat(36)), "");
  assert.match(passwordByteError("é".repeat(37)), /72 bytes/);
  assert.equal(passwordByteError("😀".repeat(3)), "");
  assert.match(passwordByteError("😀".repeat(2)), /12 bytes/);
  assert.equal(passwordByteError("😀".repeat(18)), "");
  assert.match(passwordByteError("😀".repeat(19)), /72 bytes/);
  assert.match(passwordByteError("valid-password-\u0000"), /caractere nulo/);
});

test("password forms explain the UTF-8 byte range and validate it before sending", () => {
  assert.match(passwordHint, /12 a 72 bytes em UTF-8/);
  let validityMessage = "";
  const password = {
    value: "😀".repeat(19),
    setCustomValidity(message) { validityMessage = message; },
    reportValidity() { return validityMessage === ""; },
    focus() {},
  };
  assert.equal(isPasswordFormValid({ querySelector: () => password }), false);
  assert.match(validityMessage, /72 bytes/);
  assert.equal(isPasswordFormValid({ querySelector: () => null }), true);
});
