import assert from "node:assert/strict";
import test from "node:test";
import { searchAddresses } from "../assets/js/address.mjs";

test("address lookup scopes the request and filters out irrelevant results", async (t) => {
  const point = (coordinates, city) => ({
    geometry: { type: "Point", coordinates },
    properties: { name: "Rua A", street: "Rua A", housenumber: "12", city },
  });
  t.mock.method(globalThis, "fetch", async (url, options) => {
    assert.equal(url.searchParams.get("q"), "Rua A, Canoinhas");
    assert.ok(url.searchParams.has("bbox"));
    assert.equal(options.credentials, "omit");
    return {
      ok: true, json: async () => ({ features: [
        point([-50.395, -26.177], "Canoinhas"),
        point([-50.395, -26.177], "Três Barras"),
        point([0, 0], "Canoinhas"),
      ] }),
    };
  });
  assert.deepEqual(await searchAddresses("Rua A"), [
    { longitude: -50.395, latitude: -26.177, label: "Rua A, 12, Canoinhas" },
  ]);
});
