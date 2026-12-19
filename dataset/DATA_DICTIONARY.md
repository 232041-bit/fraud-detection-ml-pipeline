# Dataset: Bank Account Fraud (BAF) base variant

Source: Jesus et al., *Turning the Tables: Biased, Imbalanced, Dynamic Tabular Datasets for ML Evaluation*, NeurIPS 2022 Datasets & Benchmarks (Feedzai). 1,000,000 synthetic bank-account opening applications, 8 months (0-7), fraud prevalence ≈ 1.1 %.

| File | Rows | Purpose |
|---|---|---|
| `FraudDetection_Dataset.csv` | 1,000,000 | Full base dataset (163 MB > GitHub's 100 MB limit, stored with **Git LFS**: `git lfs pull`) |
| `stream_demo.csv` | 12,000 | 1,500 labelled rows per month, served by `/api/drift/demo-batch` for the drift monitor |
| `sample_inputs.csv` | 1 | Legitimate example used by tests and the dashboard |
| `sample_fraud.csv` | 1 | Fraud example used by tests and the dashboard |

## Columns (31 model inputs + target)

| Column | Type | Range / values | Meaning |
|---|---|---|---|
| `fraud_bool` | target | 0/1 | 1 = fraudulent application |
| `income` | numeric | 0.1–0.9 | Annual income, quantile-binned |
| `name_email_similarity` | numeric | 0–1 | Similarity between e-mail and applicant name |
| `prev_address_months_count` | numeric | −1–383 | Months at previous address (−1 = missing) |
| `current_address_months_count` | numeric | −1–428 | Months at current address |
| `customer_age` | numeric | 10–90 | Age in decades (protected attribute for fairness) |
| `days_since_request` | numeric | 0–78 | Days since the application was made |
| `intended_balcon_amount` | numeric | −16–113 | Initial transferred amount (negative = missing) |
| `payment_type` | categorical | AA–AE | Credit payment plan |
| `zip_count_4w` | numeric | 1–6700 | Applications from the same ZIP in 4 weeks |
| `velocity_6h`, `velocity_24h`, `velocity_4w` | numeric | — | Average applications per hour in the last 6 h / 24 h / 4 weeks |
| `bank_branch_count_8w` | numeric | 0–2385 | Applications at the selected branch in 8 weeks |
| `date_of_birth_distinct_emails_4w` | numeric | 0–39 | E-mails for applicants with the same birth date in 4 weeks |
| `employment_status` | categorical | CA–CG | Employment status |
| `credit_risk_score` | numeric | −170–389 | Internal risk score |
| `email_is_free` | binary | 0/1 | Free e-mail domain |
| `housing_status` | categorical | BA–BG | Residential status |
| `phone_home_valid`, `phone_mobile_valid` | binary | 0/1 | Phone number validity |
| `bank_months_count` | numeric | −1–32 | Age of previous account in months |
| `has_other_cards` | binary | 0/1 | Has other cards from the bank |
| `proposed_credit_limit` | numeric | 190–2100 | Proposed credit limit |
| `foreign_request` | binary | 0/1 | Request from a foreign country |
| `source` | categorical | INTERNET, TELEAPP | Application channel |
| `session_length_in_minutes` | numeric | −1–86 | Session length on the banking site |
| `device_os` | categorical | linux, macintosh, other, windows, x11 | Operating system |
| `keep_alive_session` | binary | 0/1 | User kept the session alive |
| `device_distinct_emails_8w` | numeric | −1–2 | Distinct e-mails from the device in 8 weeks |
| `device_fraud_count` | numeric | 0 | Fraud applications from the device (constant in base) |
| `month` | numeric | 0–7 | Month of the application (time index) |

## Preprocessing (see `training/train_random_forest.py`, `training/train_logistic_regression.py`, `ml-service/train_novelties.py`)

1. **Chronological split**: months 0–5 train, months 6–7 test (no random shuffling, matching the baseline paper's temporal evaluation).
2. **Missing values**: negative sentinel values are kept as information; `SimpleImputer` (median for numeric, most frequent for categorical) handles NaN.
3. **Scaling / encoding**: `StandardScaler` on the 26 numeric columns, `OneHotEncoder(handle_unknown="ignore")` on the 5 categorical columns, inside one scikit-learn `Pipeline` so the same transform runs at inference time in `ml-service`.
4. **Class imbalance**: `class_weight="balanced"` and a decision threshold set for a 5 % false-positive rate (the BAF benchmark's business constraint) instead of 0.5.
5. **Validation in PHP**: `backend-php/config/feature_schema.json` is the same 31-feature schema; `FeatureValidator` rejects missing/unknown features and invalid categories before the model is called.
