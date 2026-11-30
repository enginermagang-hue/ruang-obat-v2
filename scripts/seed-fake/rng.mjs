/**
 * PRNG deterministik (mulberry32) agar data demo reproducible tanpa dependensi
 * tambahan. Seed yang sama → dataset yang sama.
 */
export function createRng(seed = 20261130) {
  let state = seed >>> 0;

  const next = () => {
    state = (state + 0x6d2b79f5) >>> 0;
    let t = state;
    t = Math.imul(t ^ (t >>> 15), t | 1);
    t ^= t + Math.imul(t ^ (t >>> 7), t | 61);
    return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
  };

  return {
    next,
    /** Bilangan bulat inklusif [min, max]. */
    int(min, max) {
      return min + Math.floor(next() * (max - min + 1));
    },
    /** Floating point [min, max). */
    float(min, max) {
      return min + next() * (max - min);
    },
    pick(items) {
      return items[Math.floor(next() * items.length)];
    },
  };
}
