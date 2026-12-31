r"""Stage 1 analyses of the paper: baseline metrics with bootstrap intervals, feature
importances and the effect of the training sample size.

    python ml-service/experiments/baseline_analysis.py metrics
    python ml-service/experiments/baseline_analysis.py importance
    python ml-service/experiments/baseline_analysis.py sample-size --fraction 0.25 --runs 2
"""
import argparse
import sys
from pathlib import Path

import joblib
import numpy as np
import pandas as pd
from sklearn.base import clone
from sklearn.inspection import permutation_importance
from sklearn.metrics import average_precision_score, confusion_matrix, roc_auc_score

ROOT = Path(__file__).resolve().parents[2]
sys.path.insert(0, str(ROOT / "ml-service"))
from train_novelties import TARGET, find_data  # noqa: E402


def recall_at_fpr(pos, neg, fpr=0.05):
    return float((pos >= np.quantile(neg, 1 - fpr)).mean())


def metrics(test, pipes, features):
    y = test[TARGET].to_numpy()
    scores = {n: p.predict_proba(test[features])[:, 1] for n, p in pipes.items()}
    for name, s in scores.items():
        pred = s >= np.quantile(s[y == 0], 0.95)
        tn, fp, fn, tp = confusion_matrix(y, pred).ravel()
        print(f"{name}: AUC={roc_auc_score(y, s):.4f} AP={average_precision_score(y, s):.4f} "
              f"recall={tp / (tp + fn):.4f} precision={tp / (tp + fp):.4f} "
              f"TP={tp} FN={fn} FP={fp} TN={tn}")
        for m in (6, 7):
            k = (test.month == m).to_numpy()
            print(f"   month {m}: FPR={pred[k & (y == 0)].mean():.4f}")
    rng = np.random.default_rng(0)
    pos, neg, draws = np.where(y == 1)[0], np.where(y == 0)[0], []
    for _ in range(300):
        i, j, row = rng.choice(pos, len(pos)), rng.choice(neg, len(neg)), []
        for name in ("random_forest", "logistic_regression"):
            a, c = scores[name][i], np.sort(scores[name][j])
            wins = (np.searchsorted(c, a, "left") + np.searchsorted(c, a, "right")) / 2
            row += [wins.mean() / len(c), recall_at_fpr(a, c)]
        draws.append(row)
    d = np.array(draws)
    for label, v in (("RF AUC", d[:, 0]), ("RF recall", d[:, 1]), ("LR AUC", d[:, 2]),
                     ("LR recall", d[:, 3]), ("AUC difference", d[:, 0] - d[:, 2]),
                     ("recall difference", d[:, 1] - d[:, 3])):
        print(f"{label}: 95% CI {np.percentile(v, [2.5, 97.5]).round(4)}")


def importance(test, rf, features):
    mdi = dict.fromkeys(features, 0.0)
    for col, v in zip(rf[0].get_feature_names_out(), rf[-1].feature_importances_):
        name = col.split("__")[1]
        mdi[name if name in mdi else name.rsplit("_", 1)[0]] += v
    sample = pd.concat([test[test[TARGET] == 1],
                        test[test[TARGET] == 0].sample(30000, random_state=0)])
    perm = permutation_importance(rf, sample[features], sample[TARGET], scoring="roc_auc",
                                  n_repeats=3, random_state=0)
    table = pd.DataFrame({"mdi": mdi, "auc_loss": dict(zip(features, perm.importances_mean))})
    print(table.sort_values("mdi", ascending=False).round(4).to_string())


def sample_size(df, test, rf, features, fraction, runs):
    train, y = df[df.month <= 5], test[TARGET].to_numpy()
    for seed in range(runs):
        part = pd.concat([g.sample(frac=fraction, random_state=seed)
                          for _, g in train.groupby(["month", TARGET])])
        model = clone(rf).fit(part[features], part[TARGET])
        s = model.predict_proba(test[features])[:, 1]
        print(f"fraction={fraction} run={seed} rows={len(part)} frauds={part[TARGET].sum()} "
              f"AUC={roc_auc_score(y, s):.4f} recall={recall_at_fpr(s[y == 1], s[y == 0]):.4f}")


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("analysis", choices=("metrics", "importance", "sample-size"))
    ap.add_argument("--data")
    ap.add_argument("--fraction", type=float, default=0.25)
    ap.add_argument("--runs", type=int, default=1)
    args = ap.parse_args()
    base = joblib.load(ROOT / "ml-service/models/model_bundle.joblib")
    features, rf = base["features"], base["pipelines"]["random_forest"]
    rf[-1].set_params(verbose=0, n_jobs=4)
    df = pd.read_csv(find_data(args.data))
    test = df[df.month >= 6].reset_index(drop=True)
    if args.analysis == "metrics":
        metrics(test, base["pipelines"], features)
    elif args.analysis == "importance":
        importance(test, rf, features)
    else:
        sample_size(df, test, rf, features, args.fraction, args.runs)


if __name__ == "__main__":
    main()
