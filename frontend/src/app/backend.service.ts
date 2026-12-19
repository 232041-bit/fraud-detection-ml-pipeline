import { Injectable, inject, signal } from '@angular/core';
import { HttpClient, HttpInterceptorFn } from '@angular/common/http';
import { Observable, tap } from 'rxjs';

/** All calls go to the PHP backend at /api (nginx or the dev-server proxy forwards them). */
export const API = '/api';
const TOKEN_KEY = 'fraud_token';

export interface User { id: number; username: string; email: string; role: string; created_at: string; }
export interface AuthResult { user: User; token: string; }

export interface RecordSummary {
  id: number;
  applicant_ref: string;
  model: string;
  fair_mode: boolean;
  prediction: string;
  decision: string | null;
  fraud_probability: number | null;
  threshold: number | null;
  status: string;
  created_at: string;
}
export interface RecordDetail extends RecordSummary {
  input: Record<string, string | number>;
  result: Record<string, unknown>;
}

export interface CatalogModel {
  id: string;
  name: string;
  family: string;
  description: string;
  threshold: number | null;
  metrics: Record<string, number> | null;
}

export interface Health {
  status: string;
  service: string;
  version: string;
  php_version: string;
  database: string;
  ml_service: { status: string; [k: string]: unknown };
}

/** Adds the bearer token of the signed-in analyst to every PHP API request. */
export const authInterceptor: HttpInterceptorFn = (req, next) => {
  const token = localStorage.getItem(TOKEN_KEY);
  if (token && req.url.startsWith(API)) {
    req = req.clone({ setHeaders: { Authorization: `Bearer ${token}` } });
  }
  return next(req);
};

@Injectable({ providedIn: 'root' })
export class BackendService {
  private http = inject(HttpClient);
  readonly user = signal<User | null>(null);

  constructor() {
    if (localStorage.getItem(TOKEN_KEY)) {
      this.http.get<{ user: User }>(`${API}/auth/me`).subscribe({
        next: (r) => this.user.set(r.user),
        error: () => localStorage.removeItem(TOKEN_KEY),
      });
    }
  }

  health(): Observable<Health> {
    return this.http.get<Health>(`${API}/health`);
  }

  register(username: string, email: string, password: string): Observable<AuthResult> {
    return this.http.post<AuthResult>(`${API}/auth/register`, { username, email, password })
      .pipe(tap((r) => this.store(r)));
  }

  login(username: string, password: string): Observable<AuthResult> {
    return this.http.post<AuthResult>(`${API}/auth/login`, { username, password })
      .pipe(tap((r) => this.store(r)));
  }

  logout(): void {
    this.http.post(`${API}/auth/logout`, {}).subscribe({ error: () => {} });
    localStorage.removeItem(TOKEN_KEY);
    this.user.set(null);
  }

  models(): Observable<{ count: number; models: CatalogModel[] }> {
    return this.http.get<{ count: number; models: CatalogModel[] }>(`${API}/models`);
  }

  records(decision = ''): Observable<{ total: number; records: RecordSummary[] }> {
    const q = decision ? `?decision=${encodeURIComponent(decision)}` : '';
    return this.http.get<{ total: number; records: RecordSummary[] }>(`${API}/records${q}`);
  }

  record(id: number): Observable<{ record: RecordDetail }> {
    return this.http.get<{ record: RecordDetail }>(`${API}/records/${id}`);
  }

  setStatus(id: number, status: string): Observable<{ record: RecordDetail }> {
    return this.http.post<{ record: RecordDetail }>(`${API}/records/${id}/status`, { status });
  }

  deleteRecord(id: number): Observable<unknown> {
    return this.http.delete(`${API}/records/${id}`);
  }

  private store(r: AuthResult): void {
    localStorage.setItem(TOKEN_KEY, r.token);
    this.user.set(r.user);
  }
}
