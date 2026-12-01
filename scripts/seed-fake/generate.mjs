/**
 * Generator data demo (Node → JSON).
 *
 * Tidak menyentuh database. Laravel `FakeDemoSeeder` membaca JSON ini dan
 * memutar ulang lewat service domain (PO → penerimaan → distribusi → BAST →
 * pemakaian) sehingga saldo, ledger, dan audit tetap konsisten.
 *
 * Jalankan: npm run seed:fake:generate
 */
import { mkdirSync, writeFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

import {
  CYCLE_MONTHS,
  DRUGS,
  EDGE_DRUGS,
  FUND,
  IFK,
  PUSTU,
  SUPPLIER,
  SUPPLIER_2,
  USAGE_FACILITIES,
  WINDOW_MONTHS,
} from './config.mjs';
import { createRng } from './rng.mjs';

const __dirname = dirname(fileURLToPath(import.meta.url));
const outputPath = resolve(__dirname, '..', '..', 'docs', 'fake-data', 'transactions.json');

const rng = createRng(20261130);

const pad = (value) => String(value).padStart(2, '0');
const iso = (date) => `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
const ym = (date) => `${date.getFullYear()}${pad(date.getMonth() + 1)}`;
const addMonths = (date, amount) => new Date(date.getFullYear(), date.getMonth() + amount, 1);
const addDays = (date, amount) => new Date(date.getFullYear(), date.getMonth(), date.getDate() + amount);
const lastDayOfMonth = (date) => new Date(date.getFullYear(), date.getMonth() + 1, 0);
const roundUp = (value, step) => Math.ceil(value / step) * step;

// ---------------------------------------------------------------------------
// Window: 24 bulan terakhir, berakhir di bulan lalu (bulan berjalan belum utuh).
// ---------------------------------------------------------------------------
const today = new Date();
const currentMonthStart = new Date(today.getFullYear(), today.getMonth(), 1);
const lastCompletedMonth = addMonths(currentMonthStart, -1);
const months = [];
for (let i = WINDOW_MONTHS - 1; i >= 0; i--) {
  months.push(addMonths(lastCompletedMonth, -i));
}

// ---------------------------------------------------------------------------
// Deret pemakaian bulanan (dasar perencanaan pengadaan).
// ---------------------------------------------------------------------------
const usage = new Map();

for (const facility of USAGE_FACILITIES) {
  for (const drug of DRUGS) {
    const series = [];
    for (let m = 0; m < WINDOW_MONTHS; m++) {
      const seasonal = 1 + 0.1 * Math.sin(((m + 2) / 12) * Math.PI * 2);
      const trend = 1 + 0.15 * (m / (WINDOW_MONTHS - 1));
      const noise = rng.float(0.94, 1.06);
      series.push(Math.max(1, Math.round(drug.monthlyPerPkm * facility.factor * seasonal * trend * noise)));
    }
    usage.set(`${facility.code}|${drug.key}`, series);
  }
}

const quarterUsage = (facilityCode, drugKey, quarter) => {
  const series = usage.get(`${facilityCode}|${drugKey}`) ?? [];

  let total = 0;
  for (let m = quarter * CYCLE_MONTHS; m < quarter * CYCLE_MONTHS + CYCLE_MONTHS; m++) {
    total += series[m] ?? 0;
  }

  return total;
};

// ---------------------------------------------------------------------------
// Event timeline.
// ---------------------------------------------------------------------------
const events = [];
let seq = 0;

const push = (date, event) => {
  events.push({ seq: seq++, date: iso(date), ...event });
};

const quarterCount = Math.floor(WINDOW_MONTHS / CYCLE_MONTHS);

for (let q = 0; q < quarterCount; q++) {
  const quarterStart = months[q * CYCLE_MONTHS];
  const deliverAt = addDays(quarterStart, -15);
  const batchTag = ym(quarterStart);
  const expiredDate = lastDayOfMonth(addMonths(quarterStart, 24));

  const ifkItems = [];
  const pkm1Items = [];
  const pkm2Items = [];
  const pustuItems = {
    'PUSTU-01': [],
    'PUSTU-02': [],
  };

  DRUGS.forEach((drug, index) => {
    const own1 = roundUp(quarterUsage('PKM-01', drug.key, q) * 1.06, drug.pack);
    const own2 = roundUp(quarterUsage('PKM-02', drug.key, q) * 1.06, drug.pack);
    const child1 = roundUp(quarterUsage('PUSTU-01', drug.key, q) * 1.06, drug.pack);
    const child2 = roundUp(quarterUsage('PUSTU-02', drug.key, q) * 1.06, drug.pack);

    const pkm1Total = own1 + child1 + child2;
    const pkm2Total = own2;
    const buffer = roundUp((pkm1Total + pkm2Total) * 0.05, drug.pack);

    const batchNo = `FAKE-${batchTag}-${pad(index + 1)}`;

    ifkItems.push({
      drug: drug.key,
      qty: pkm1Total + pkm2Total + buffer,
      unit_price: drug.price,
      batch_no: batchNo,
      expired_date: iso(expiredDate),
    });

    pkm1Items.push({ drug: drug.key, qty: pkm1Total });
    pkm2Items.push({ drug: drug.key, qty: pkm2Total });
    pustuItems['PUSTU-01'].push({ drug: drug.key, qty: child1 });
    pustuItems['PUSTU-02'].push({ drug: drug.key, qty: child2 });
  });

  const poKey = `PO-Q${q + 1}`;
  const receiptKey = `RC-Q${q + 1}`;

  push(addDays(deliverAt, -6), {
    type: 'po',
    key: poKey,
    facility: IFK,
    fund: FUND,
    supplier: SUPPLIER,
    items: ifkItems.map(({ drug, qty, unit_price }) => ({ drug, qty, unit_price })),
  });

  push(addDays(deliverAt, -4), {
    type: 'receipt',
    key: receiptKey,
    po_key: poKey,
    facility: IFK,
    supplier: SUPPLIER,
    invoice_no: `INV-DEMO-${batchTag}-${pad(q + 1)}`,
    items: ifkItems,
  });

  for (const [pkmCode, items] of [
    ['PKM-01', pkm1Items],
    ['PKM-02', pkm2Items],
  ]) {
    const requestKey = `REQ-${pkmCode}-Q${q + 1}`;

    push(addDays(deliverAt, -3), {
      type: 'stock_request',
      key: requestKey,
      facility: pkmCode,
      parent: IFK,
      fund: FUND,
      request_type: 'ROUTINE',
      period: iso(quarterStart),
      items,
    });

    push(addDays(deliverAt, -2), {
      type: 'distribution',
      key: `DIST-${pkmCode}-Q${q + 1}`,
      from: IFK,
      to: pkmCode,
      fund: FUND,
      request_key: requestKey,
      items,
    });

    push(addDays(deliverAt, -1), {
      type: 'bast',
      key: `BAST-${pkmCode}-Q${q + 1}`,
      distribution_key: `DIST-${pkmCode}-Q${q + 1}`,
      items: items.map((item) => ({ drug: item.drug, qty_received: item.qty })),
    });
  }

  for (const [pustuCode, items] of Object.entries(pustuItems)) {
    const parent = 'PKM-01';
    const requestKey = `REQ-${pustuCode}-Q${q + 1}`;

    push(addDays(deliverAt, -1), {
      type: 'stock_request',
      key: requestKey,
      facility: pustuCode,
      parent,
      fund: FUND,
      request_type: 'ROUTINE',
      period: iso(quarterStart),
      items,
    });

    push(deliverAt, {
      type: 'distribution',
      key: `DIST-${pustuCode}-Q${q + 1}`,
      from: parent,
      to: pustuCode,
      fund: FUND,
      request_key: requestKey,
      items,
    });

    // Satu BAST sengaja kurang kirim (q = 4) untuk demo mutasi SHORTAGE.
    const shortQuarter = q === 4;

    push(addDays(deliverAt, 1), {
      type: 'bast',
      key: `BAST-${pustuCode}-Q${q + 1}`,
      distribution_key: `DIST-${pustuCode}-Q${q + 1}`,
      items: items.map((item, index) => {
        if (!shortQuarter || index !== 0) {
          return { drug: item.drug, qty_received: item.qty };
        }

        const shortage = Math.max(1, Math.round(item.qty * 0.02));

        return {
          drug: item.drug,
          qty_received: Math.max(0, item.qty - shortage),
          discrepancy_reason: 'short_shipped',
          discrepancy_notes: 'Demo susut kirim',
        };
      }),
    });
  }
}

// ---------------------------------------------------------------------------
// Pemakaian bulanan (setelah stok tersedia di tiap fasilitas).
// ---------------------------------------------------------------------------
for (const facility of USAGE_FACILITIES) {
  for (const drug of DRUGS) {
    const series = usage.get(`${facility.code}|${drug.key}`);

    series.forEach((qty, m) => {
      const monthStart = months[m];
      const day = rng.int(3, 27);
      const activity = drug.activity === 'outreach' && rng.next() < 0.5 ? 'outreach' : drug.activity;

      push(addDays(monthStart, day - 1), {
        type: 'usage',
        facility: facility.code,
        drug: drug.key,
        qty,
        activity_type: activity,
        unit_label: drug.unitLabel,
        fund: FUND,
      });
    });
  }
}

// ---------------------------------------------------------------------------
// Edge case: lot kedaluwarsa (karantina + pemusnahan), near-ED, retur,
// penerimaan draft, opname, LPLPO, RKO.
// ---------------------------------------------------------------------------
const openingDate = addDays(months[0], 4);
const expiredBatch = 'FAKE-EXP-0001';
const nearEdBatch = 'FAKE-NEAR-0001';

push(openingDate, {
  type: 'opening_lot',
  facility: 'PKM-01',
  drug: EDGE_DRUGS.expired.key,
  batch_no: expiredBatch,
  expired_date: iso(addMonths(months[0], -2)),
  qty: EDGE_DRUGS.expired.qty,
  unit_cost: EDGE_DRUGS.expired.price,
  reason: 'Saldo awal demo (sudah kedaluwarsa)',
});

push(openingDate, {
  type: 'opening_lot',
  facility: 'PKM-01',
  drug: EDGE_DRUGS.nearEd.key,
  batch_no: nearEdBatch,
  expired_date: iso(addMonths(currentMonthStart, 4)),
  qty: EDGE_DRUGS.nearEd.qty,
  unit_cost: EDGE_DRUGS.nearEd.price,
  reason: 'Saldo awal demo (mendekati ED)',
});

push(addDays(months[22], 5), {
  type: 'quarantine',
  facility: 'PKM-01',
  batch_no: expiredBatch,
  reason: 'expired',
});

push(addDays(months[22], 8), {
  type: 'destruction',
  facility: 'PKM-01',
  batch_no: expiredBatch,
  qty: EDGE_DRUGS.expired.qty,
  method: 'incineration',
  witness_1: 'Saksi Satu (demo)',
  witness_2: 'Saksi Dua (demo)',
  witness_role: 'Petugas Kesehatan',
});

push(addDays(months[22], 10), {
  type: 'opname',
  facility: 'PKM-01',
  period: iso(months[22]),
  lines: [
    { drug: 'parasetamol|500|TABLET', delta: -7, reason: 'Selisih hitung fisik demo' },
    { drug: 'amoksisilin|500|TABLET', delta: -3, reason: 'Selisih hitung fisik demo' },
  ],
});

push(addDays(months[23], 5), {
  type: 'return',
  facility: 'PKM-01',
  drug: EDGE_DRUGS.return.key,
  qty: EDGE_DRUGS.return.qty,
  supplier: SUPPLIER_2,
  notes: 'Retur demo (kemasan rusak)',
});

push(addDays(months[23], 2), {
  type: 'draft_receipt',
  facility: IFK,
  supplier: SUPPLIER,
  invoice_no: `INV-DEMO-DRAFT-${ym(months[23])}`,
  items: [
    {
      drug: 'omeprazol|20|KAPSUL',
      batch_no: 'FAKE-DRAFT-0001',
      expired_date: iso(lastDayOfMonth(addMonths(months[23], 18))),
      qty: 500,
      unit_price: 400,
    },
  ],
});

// Penerimaan tanpa PO dengan satu item rusak: saat posting masuk karantina (BR-08).
push(addDays(months[23], 3), {
  type: 'receipt',
  key: 'RC-DAMAGED-01',
  facility: IFK,
  supplier: SUPPLIER,
  fund: FUND,
  invoice_no: `INV-DEMO-DAMAGED-${ym(months[23])}`,
  items: [
    {
      drug: 'omeprazol|20|KAPSUL',
      qty: 120,
      unit_price: 400,
      batch_no: 'FAKE-DAMAGED-0001',
      expired_date: iso(lastDayOfMonth(addMonths(months[23], 20))),
      condition: 'damaged',
    },
  ],
});

const lastPeriod = `${months[WINDOW_MONTHS - 1].getFullYear()}-${pad(months[WINDOW_MONTHS - 1].getMonth() + 1)}`;
const reportDate = addDays(months[WINDOW_MONTHS - 1], 27);

push(reportDate, { type: 'lplpo', facility: 'PKM-01', period: lastPeriod, status: 'approved' });
push(reportDate, { type: 'lplpo', facility: 'PKM-02', period: lastPeriod, status: 'draft' });
push(reportDate, { type: 'rko', facility: 'PKM-01', year: today.getFullYear(), status: 'sent' });
push(reportDate, { type: 'rko', facility: 'PKM-02', year: today.getFullYear(), status: 'draft' });

// ---------------------------------------------------------------------------
// Urutkan kronologis (tanggal, lalu urutan pembuatan event).
// ---------------------------------------------------------------------------
events.sort((a, b) => (a.date === b.date ? a.seq - b.seq : a.date < b.date ? -1 : 1));

const counts = events.reduce((acc, event) => {
  acc[event.type] = (acc[event.type] ?? 0) + 1;

  return acc;
}, {});

const payload = {
  generated_at: new Date().toISOString(),
  window: {
    start: iso(months[0]),
    end: iso(months[WINDOW_MONTHS - 1]),
    months: WINDOW_MONTHS,
  },
  counts,
  events: events.map(({ seq: _seq, ...event }) => event),
};

mkdirSync(dirname(outputPath), { recursive: true });
writeFileSync(outputPath, `${JSON.stringify(payload, null, 2)}\n`, 'utf8');

console.log(`Data demo ditulis ke ${outputPath}`);
console.log(`Window: ${payload.window.start} s/d ${payload.window.end} (${WINDOW_MONTHS} bulan)`);
console.log('Jumlah event:', counts, 'total =', events.length);
