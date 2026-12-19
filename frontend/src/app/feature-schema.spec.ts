import { FEATURES, SAMPLE_FRAUD, SAMPLE_LEGIT } from './feature-schema';

describe('feature schema', () => {
  it('has the 31 BAF model inputs', () => {
    expect(FEATURES.length).toBe(31);
  });

  it('provides a value for every feature in the samples', () => {
    for (const f of FEATURES) {
      expect(SAMPLE_LEGIT[f.name]).toBeDefined();
      expect(SAMPLE_FRAUD[f.name]).toBeDefined();
    }
  });
});
