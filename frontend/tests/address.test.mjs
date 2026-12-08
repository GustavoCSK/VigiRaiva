import assert from 'node:assert/strict';
import test from 'node:test';
import { searchAddresses } from '../assets/js/address.mjs';
test('OSM suggestions find a real Canoinhas street and locate it', async () => {
 const rows=await searchAddresses('Vidal Ramos');
 assert.ok(rows.length>0);assert.ok(rows.every(r=>r.label.includes('Canoinhas')&&Number.isFinite(r.latitude)&&Number.isFinite(r.longitude)));
});
test('unknown house numbers only return explicitly approximate street positions', async () => {
 const rows=await searchAddresses('Vidal Ramos 999999');
 assert.ok(rows.length>0); assert.ok(rows.every(r=>r.approximate));
});
test('empty, unmatched and cancelled searches return no suggestions', async()=>{
 assert.deepEqual(await searchAddresses(''),[]);assert.deepEqual(await searchAddresses('zzzzzzzz'),[]);
 const c=new AbortController();c.abort();assert.deepEqual(await searchAddresses('Vidal',c.signal),[]);
});
