import { TestBed } from '@angular/core/testing';
import { provideHttpClient, withInterceptors } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { authInterceptor, BackendService } from './backend.service';

describe('BackendService (PHP API client)', () => {
  let service: BackendService;
  let http: HttpTestingController;

  beforeEach(() => {
    localStorage.clear();
    TestBed.configureTestingModule({
      providers: [provideHttpClient(withInterceptors([authInterceptor])), provideHttpClientTesting()],
    });
    service = TestBed.inject(BackendService);
    http = TestBed.inject(HttpTestingController);
  });

  afterEach(() => http.verify());

  it('logs in, stores the token and exposes the user', () => {
    service.login('amna', 'Secret123!').subscribe();
    const req = http.expectOne('/api/auth/login');
    expect(req.request.method).toBe('POST');
    expect(req.request.body).toEqual({ username: 'amna', password: 'Secret123!' });
    req.flush({ token: 'abc123', user: { id: 1, username: 'amna', email: 'a@x.io', role: 'analyst', created_at: '' } });
    expect(localStorage.getItem('fraud_token')).toBe('abc123');
    expect(service.user()?.username).toBe('amna');
  });

  it('adds the bearer token to PHP API requests', () => {
    localStorage.setItem('fraud_token', 'tok42');
    service.records('FLAG_FRAUD').subscribe();
    const req = http.expectOne('/api/records?decision=FLAG_FRAUD');
    expect(req.request.headers.get('Authorization')).toBe('Bearer tok42');
    req.flush({ total: 0, records: [] });
  });

  it('clears the session on logout', () => {
    localStorage.setItem('fraud_token', 'tok42');
    service.logout();
    http.expectOne('/api/auth/logout').flush({ status: 'logged_out' });
    expect(localStorage.getItem('fraud_token')).toBeNull();
    expect(service.user()).toBeNull();
  });
});
